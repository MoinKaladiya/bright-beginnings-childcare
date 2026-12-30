<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    private function admin()
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin',
            'email' => 'admin@example.test', 'password' => 'Bright@12345']);
        $this->actingAs($admin);
        return $admin;
    }

    public function testPasswordPageRequiresLogin()
    {
        $this->get('/change-password')->assertRedirect('/login');
        $this->put('/change-password', [])->assertRedirect('/login');
    }

    public function testPasswordChangesAreHashedAndOldPasswordStopsWorking()
    {
        $admin = $this->admin();
        DB::table('sessions')->insert(['id' => 'other-session', 'user_id' => $admin->id,
            'payload' => '', 'last_activity' => time()]);
        $this->get('/change-password')->assertOk()->assertSee('Current password');
        $this->put('/change-password', ['currentPassword' => 'Bright@12345',
            'newPassword' => 'Updated@12345', 'confirmPassword' => 'Updated@12345'])
            ->assertRedirect('/login')->assertSessionHas('success');
        $this->assertGuest();
        $this->assertTrue(Hash::check('Updated@12345', $admin->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'other-session']);
        $this->post('/login', ['username' => 'admin', 'password' => 'Bright@12345'])->assertSessionHasErrors('username');
        $this->post('/login', ['username' => 'admin', 'password' => 'Updated@12345'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function testWrongCurrentPasswordAndConfirmationAreRejectedWithoutFlashingSecrets()
    {
        $admin = $this->admin();
        $this->from('/change-password')->put('/change-password', ['currentPassword' => 'wrong',
            'newPassword' => 'Updated@12345', 'confirmPassword' => 'Mismatch@12345'])
            ->assertSessionHasErrors(['currentPassword', 'confirmPassword'])
            ->assertSessionMissing('_old_input.currentPassword')
            ->assertSessionMissing('_old_input.newPassword')
            ->assertSessionMissing('_old_input.confirmPassword');
        $this->assertTrue(Hash::check('Bright@12345', $admin->fresh()->password));
    }

    public function testShortUnchangedAndMissingPasswordsAreRejected()
    {
        $this->admin();
        $this->put('/change-password', [])->assertSessionHasErrors(['currentPassword', 'newPassword', 'confirmPassword']);
        foreach (['short', 'Bright@12345', str_repeat('x', 73)] as $password) {
            $this->put('/change-password', ['currentPassword' => 'Bright@12345',
                'newPassword' => $password, 'confirmPassword' => $password])->assertSessionHasErrors('newPassword');
        }
    }

    public function testSeedingDoesNotResetChosenPassword()
    {
        $this->seed();
        $admin = User::where('username', 'admin')->firstOrFail();
        $admin->update(['password' => 'Chosen@12345']);
        $this->seed();
        $this->assertDatabaseCount('users', 4);
        $this->assertTrue(Hash::check('Chosen@12345', $admin->fresh()->password));
    }
}
