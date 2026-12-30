<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Child;
use App\Models\Group;
use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    private function account($role = 'staffAdmin')
    {
        return User::create(['name' => $role, 'username' => $role, 'email' => $role.'@example.test',
            'password' => 'Testing@123', 'role' => $role]);
    }

    private function staffData($changes = [])
    {
        return array_merge(['name' => 'Demo Staff', 'username' => 'demoStaff', 'email' => 'demo@example.test',
            'password' => 'Testing@123', 'password_confirmation' => 'Testing@123', 'isActive' => '1'], $changes);
    }

    public function testHeadCanCreateEditDeactivateAndReactivateStaff()
    {
        $head = $this->account('headAdmin');
        $this->actingAs($head)->get('/staff')->assertOk();
        $this->get('/staff/create')->assertOk();
        $this->post('/staff', $this->staffData(['role' => 'headAdmin']))->assertRedirect('/staff');
        $staff = User::where('username', 'demoStaff')->firstOrFail();
        $this->assertSame('staffAdmin', $staff->role);
        $this->assertTrue(Hash::check('Testing@123', $staff->password));
        $this->get('/staff/'.$staff->id.'/edit')->assertOk();
        DB::table('sessions')->insert(['id' => 'staff-session', 'user_id' => $staff->id, 'payload' => '', 'last_activity' => time()]);
        $this->put('/staff/'.$staff->id, $this->staffData(['isActive' => '0', 'password' => '', 'password_confirmation' => '']))->assertRedirect('/staff');
        $this->assertFalse($staff->fresh()->isActive);
        $this->assertTrue(Hash::check('Testing@123', $staff->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'staff-session']);
        $this->put('/staff/'.$staff->id, $this->staffData(['username' => 'changedStaff', 'password' => 'Changed@123', 'password_confirmation' => 'Changed@123']))->assertRedirect('/staff');
        $this->assertTrue($staff->fresh()->isActive);
        $this->post('/logout');
        $this->post('/login', ['username' => 'changedStaff', 'password' => 'Changed@123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($staff);
    }

    public function testStaffValidationAndHeadAccountProtection()
    {
        $head = $this->account('headAdmin');
        $this->actingAs($head)->post('/staff', [])->assertSessionHasErrors(['name', 'username', 'email', 'password', 'isActive']);
        $this->post('/staff', $this->staffData(['username' => $head->username, 'email' => $head->email, 'password_confirmation' => 'wrong']))->assertSessionHasErrors(['username', 'email', 'password']);
        $this->post('/staff', $this->staffData(['username' => 'bad username', 'isActive' => 'invalid', 'password' => 'short']))->assertSessionHasErrors(['username', 'isActive', 'password']);
        $this->get('/staff/'.$head->id.'/edit')->assertNotFound();
        $this->put('/staff/'.$head->id, $this->staffData(['isActive' => '0']))->assertNotFound();
        $this->assertTrue($head->fresh()->isActive);
    }

    public function testStaffCannotAccessManagementRoutesOrMutateRecords()
    {
        $this->seed();
        $staff = $this->account();
        $this->actingAs($staff);
        foreach (['/staff', '/staff/create', '/staff/'.$staff->id.'/edit', '/groups', '/groups/create', '/holidays', '/children/create', '/children/1/edit'] as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach (['/staff', '/groups', '/children', '/holidays'] as $url) {
            $this->post($url, [])->assertForbidden();
        }
        foreach (['/staff/'.$staff->id, '/groups/1', '/children/1'] as $url) {
            $this->put($url, ['role' => 'headAdmin'])->assertForbidden();
        }
        foreach (['/children/1', '/groups/1', '/holidays/1'] as $url) {
            $this->delete($url)->assertForbidden();
        }
        $this->assertSame('staffAdmin', $staff->fresh()->role);
    }

    public function testStaffCanViewPagesAndSaveAttributedAttendance()
    {
        $this->travelTo(now()->setDate(2026, 10, 26));
        $staff = $this->account();
        $group = Group::create(['name' => 'Toddlers']);
        $child = Child::create(['name' => 'Demo Child', 'dateOfBirth' => '2023-01-01', 'guardianName' => 'Demo Guardian',
            'guardianPhone' => '9000000001', 'emergencyContactName' => 'Demo Contact', 'emergencyContactPhone' => '9000000002',
            'enrolmentDate' => '2026-10-01', 'group_id' => $group->id, 'status' => 'Active']);
        $this->actingAs($staff);
        foreach (['/', '/children', '/children/'.$child->id, '/children/export', '/attendance', '/attendance/history', '/reports', '/reports?format=csv', '/reports?print=1', '/change-password'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/')->assertDontSee('Manage Staff')->assertDontSee('Manage →');
        $this->get('/children')->assertDontSee('+ Add Child')->assertDontSee('>Delete<', false);
        $data = ['attendanceDate' => '2026-10-26', 'records' => [['child_id' => $child->id, 'status' => 'Present']], 'updatedBy' => 999];
        $this->post('/attendance', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendances', ['child_id' => $child->id, 'updatedBy' => $staff->id, 'status' => 'Present']);
        $head = $this->account('headAdmin');
        $data['records'][0]['status'] = 'Absent';
        $this->actingAs($head)->post('/attendance', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', ['updatedBy' => $head->id, 'status' => 'Absent']);
        $this->get('/attendance/history')->assertSee('Last updated by')->assertSee($head->name);
        $data['records'][0]['status'] = '';
        $this->actingAs($staff)->post('/attendance', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendances', 0);
    }

    public function testInactiveStaffCannotLoginOrContinueExistingSession()
    {
        $staff = $this->account();
        $staff->update(['isActive' => false]);
        $this->post('/login', ['username' => $staff->username, 'password' => 'Testing@123'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->actingAs($staff)->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function testGuestsCannotManageStaff()
    {
        $this->get('/staff')->assertRedirect('/login');
        $this->post('/staff', $this->staffData())->assertRedirect('/login');
    }
}
