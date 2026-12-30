<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Child;
use App\Models\Group;
use App\Models\Holiday;
use App\Models\User;
use App\Support\AttendanceCalendar;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChildcareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-15 12:00:00', 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin()
    {
        $admin = User::firstOrCreate(['email' => 'admin@example.test'], ['name' => 'Admin', 'username' => 'admin', 'password' => 'Testing@123', 'role' => 'headAdmin']);
        $this->actingAs($admin);
        return $admin;
    }

    private function childData($changes = [])
    {
        $group = Group::firstOrCreate(['name' => 'Toddlers']);
        return array_merge([
            'name' => 'Demo Child', 'dateOfBirth' => '2023-01-01',
            'guardianName' => 'Demo Guardian', 'guardianPhone' => '9000000001',
            'guardianEmail' => 'guardian@example.test', 'enrolmentDate' => '2026-10-01',
            'group_id' => $group->id, 'emergencyContactName' => 'Demo Contact',
            'emergencyContactPhone' => '9000000002', 'emergencyRelationship' => 'Uncle',
            'status' => 'Active', 'lastAttendanceDate' => null, 'address' => 'Fictional address',
        ], $changes);
    }

    private function attendanceData($child, $date = '2026-10-15', $status = 'Present')
    {
        return ['attendanceDate' => $date, 'records' => [
            ['child_id' => $child->id, 'status' => $status, 'remarks' => null],
        ]];
    }

    public function testGuestCannotAccessPagesOrChangeRecords()
    {
        foreach (['/', '/children', '/children/create', '/children/export', '/groups', '/groups/create',
            '/attendance', '/attendance/history', '/holidays', '/reports', '/reports?format=csv'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        foreach (['/children', '/groups', '/attendance', '/holidays'] as $url) {
            $this->post($url, [])->assertRedirect('/login');
        }
        $this->put('/children/1', [])->assertRedirect('/login');
        $this->delete('/children/1')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
    }

    public function testLoginLogoutAndWrongPassword()
    {
        User::create(['name' => 'Admin', 'username' => 'admin', 'email' => 'admin@example.test', 'password' => 'Testing@123', 'role' => 'headAdmin']);
        $this->get('/login')->assertOk()->assertSee('Welcome back');
        $this->post('/login', ['username' => 'admin', 'password' => 'wrong'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->post('/login', ['username' => 'admin', 'password' => 'Testing@123', 'role' => 'headAdmin'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->get('/login')->assertRedirect('/');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function testLoginAttemptsAreLimited()
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['username' => 'limit', 'password' => 'wrong']);
        }
        $response = $this->post('/login', ['username' => 'limit', 'password' => 'wrong']);
        $response->assertSessionHasErrors(['username' => 'Too many attempts. Please try again in one minute.']);
    }

    public function testAllPagesRenderWithData()
    {
        $this->admin();
        $child = Child::create($this->childData());
        foreach (['/', '/children', '/children/create', '/children/'.$child->id, '/children/'.$child->id.'/edit',
            '/groups', '/groups/create', '/groups/'.$child->group_id.'/edit', '/attendance', '/attendance/history',
            '/holidays', '/reports'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function testEmptyPagesRender()
    {
        $this->admin();
        foreach (['/', '/children', '/groups', '/attendance', '/attendance/history', '/holidays', '/reports'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/children/create')->assertSee('Create a group before enrolling a child.');
    }

    public function testGroupCreateUpdateDuplicateAndDelete()
    {
        $this->admin();
        $this->post('/groups', ['name' => 'Infants', 'description' => 'Demo'])->assertRedirect('/groups');
        $group = Group::first();
        $this->post('/groups', ['name' => 'Infants'])->assertSessionHasErrors('name');
        $this->put('/groups/'.$group->id, ['name' => 'Preschool', 'description' => 'Updated'])->assertRedirect('/groups');
        $this->assertDatabaseHas('groups', ['name' => 'Preschool']);
        $this->delete('/groups/'.$group->id)->assertRedirect('/groups');
        $this->assertDatabaseCount('groups', 0);
    }

    public function testAssignedGroupCannotBeDeleted()
    {
        $this->admin();
        $child = Child::create($this->childData());
        $this->delete('/groups/'.$child->group_id)->assertSessionHas('error');
        $this->assertDatabaseHas('groups', ['id' => $child->group_id]);
    }

    public function testChildCreateReadUpdateDeleteAndAttendanceCascade()
    {
        $this->admin();
        $data = $this->childData();
        $this->post('/children', $data)->assertSessionHasNoErrors();
        $child = Child::firstOrFail();
        $this->get('/children/'.$child->id)->assertSee('Demo Guardian');
        $this->put('/children/'.$child->id, array_merge($data, ['name' => 'Updated Child']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('children', ['name' => 'Updated Child']);
        $this->post('/attendance', $this->attendanceData($child))->assertSessionHasNoErrors();
        $this->delete('/children/'.$child->id)->assertRedirect('/children');
        $this->assertDatabaseCount('children', 0);
        $this->assertDatabaseCount('attendances', 0);
        $this->get('/children/'.$child->id)->assertNotFound();
    }

    public function testRequiredChildFieldsAndInvalidInput()
    {
        $this->admin();
        $this->post('/children', [])->assertSessionHasErrors(['name', 'dateOfBirth', 'guardianName',
            'guardianPhone', 'enrolmentDate', 'group_id', 'emergencyContactName', 'emergencyContactPhone', 'status']);
        foreach ([['dateOfBirth' => '2027-01-01'], ['dateOfBirth' => '2026-02-30'],
            ['enrolmentDate' => '2022-01-01'], ['enrolmentDate' => '2027-01-01'],
            ['guardianPhone' => '1234567890'], ['emergencyContactPhone' => '9000'],
            ['guardianEmail' => 'wrong'], ['group_id' => 9999], ['status' => 'Unknown'],
            ['name' => str_repeat('x', 101)]] as $change) {
            $this->post('/children', $this->childData($change))->assertSessionHasErrors(array_key_first($change));
        }
        $this->assertDatabaseCount('children', 0);
    }

    public function testInactiveChildNeedsEndDateAndHistoryIsPreserved()
    {
        $this->admin();
        $child = Child::create($this->childData());
        $this->post('/attendance', $this->attendanceData($child, '2026-10-14'));
        $this->put('/children/'.$child->id, $this->childData(['status' => 'Withdrawn']))->assertSessionHasErrors('lastAttendanceDate');
        $this->put('/children/'.$child->id, $this->childData(['status' => 'Withdrawn', 'lastAttendanceDate' => '2026-10-13']))->assertSessionHasErrors('lastAttendanceDate');
        $this->put('/children/'.$child->id, $this->childData(['status' => 'Withdrawn', 'lastAttendanceDate' => '2026-10-14']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendances', 1);
        $this->post('/attendance', $this->attendanceData($child))->assertSessionHasErrors('records');
        $this->put('/children/'.$child->id, $this->childData(['enrolmentDate' => '2026-10-15']))->assertSessionHasErrors('enrolmentDate');
    }

    public function testSearchGroupStatusCombinedFiltersAndPagination()
    {
        $this->admin();
        $child = Child::create($this->childData(['name' => 'Aarav Demo']));
        $otherGroup = Group::create(['name' => 'Other Group']);
        Child::create($this->childData(['name' => 'Hidden Demo', 'group_id' => $otherGroup->id]));
        $this->get('/children?search=Aarav&group_id='.$child->group_id.'&status=Active')
            ->assertSee('Aarav Demo')->assertDontSee('Hidden Demo');
        $this->get('/children?search=NoSuchChild')->assertSee('No records found.');
        for ($index = 0; $index < 11; $index++) {
            Child::create($this->childData(['name' => 'Sample '.$index]));
        }
        $this->get('/children?page=2&status=Active')->assertOk()->assertSee('page=1', false);
    }

    public function testChildrenExportUsesFiltersAndEscapesSpreadsheetFormulas()
    {
        $this->admin();
        Child::create($this->childData(['name' => '=SUM(1,2)']));
        Child::create($this->childData(['name' => 'Other Child']));
        $response = $this->get('/children/export?search=SUM');
        $response->assertDownload('children.csv');
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(1,2)", $csv);
        $this->assertStringNotContainsString('Other Child', $csv);
    }

    public function testAttendanceCreateUpdateUnmarkWithoutDuplicates()
    {
        $this->admin();
        $child = Child::create($this->childData());
        $data = $this->attendanceData($child);
        $this->post('/attendance', $data)->assertSessionHasNoErrors();
        $this->post('/attendance', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendances', 1);
        $this->post('/attendance', $this->attendanceData($child, '2026-10-15', 'Absent'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendances', ['child_id' => $child->id, 'status' => 'Absent']);
        $this->get('/attendance?date=2026-10-15')->assertOk()->assertSee('Absent');
        $this->post('/attendance', $this->attendanceData($child, '2026-10-15', ''))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendances', 0);
    }

    public function testAttendanceRejectsClosedFutureAndPreEnrolmentDates()
    {
        $this->admin();
        $child = Child::create($this->childData());
        Holiday::create(['name' => 'Demo Holiday', 'holidayDate' => '2026-10-12']);
        foreach (['2026-10-10', '2026-10-12', '2026-10-16', '2026-02-30'] as $date) {
            $this->post('/attendance', $this->attendanceData($child, $date))->assertSessionHasErrors('attendanceDate');
        }
        $this->post('/attendance', $this->attendanceData($child, '2026-09-30'))->assertSessionHasErrors('records');
        $this->get('/attendance?date=2026-10-10')->assertSee('closed on Saturdays and Sundays');
        $this->get('/attendance?date=2026-10-12')->assertSee('Demo Holiday');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function testAttendanceRejectsTamperedGroupDuplicateIdsAndInvalidStatus()
    {
        $this->admin();
        $child = Child::create($this->childData());
        $group = Group::create(['name' => 'Other']);
        $data = $this->attendanceData($child);
        $this->post('/attendance', array_merge($data, ['group_id' => $group->id]))->assertSessionHasErrors('records');
        $data['records'][] = $data['records'][0];
        $this->post('/attendance', $data)->assertSessionHasErrors('records.0.child_id');
        $this->post('/attendance', $this->attendanceData($child, '2026-10-15', 'Maybe'))->assertSessionHasErrors('records.0.status');
        $data = $this->attendanceData($child, '2026-10-15', '');
        $data['records'][0]['remarks'] = 'No status';
        $this->post('/attendance', $data)->assertSessionHasErrors('records');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function testDatabaseRejectsDuplicateAttendance()
    {
        $child = Child::create($this->childData());
        $record = ['child_id' => $child->id, 'attendanceDate' => '2026-10-15', 'status' => 'Present'];
        Attendance::create($record);
        $this->expectException(QueryException::class);
        Attendance::create($record);
    }

    public function testAttendanceHistoryFiltersAndDateValidation()
    {
        $this->admin();
        $child = Child::create($this->childData());
        $other = Child::create($this->childData(['name' => 'Another Child']));
        $this->post('/attendance', $this->attendanceData($child, '2026-10-14'));
        $this->post('/attendance', $this->attendanceData($other));
        $response = $this->get('/attendance/history?child_id='.$child->id.'&fromDate=2026-10-14&toDate=2026-10-14');
        $response->assertOk()->assertViewHas('attendances', fn ($rows) => $rows->total() === 1);
        $this->get('/attendance/history?fromDate=2026-10-15&toDate=2026-10-01')->assertSessionHasErrors('toDate');
        $this->get('/attendance/history?toDate=2026-10-14')->assertSessionHasNoErrors()->assertOk();
    }

    public function testHolidayCreateDuplicateWeekendConflictAndRemove()
    {
        $this->admin();
        $this->post('/holidays', ['name' => 'Festival', 'holidayDate' => '2026-10-16'])->assertSessionHasNoErrors();
        $this->post('/holidays', ['name' => 'Duplicate', 'holidayDate' => '2026-10-16'])->assertSessionHasErrors('holidayDate');
        $this->post('/holidays', ['name' => 'Weekend', 'holidayDate' => '2026-10-17'])->assertSessionHasErrors('holidayDate');
        $child = Child::create($this->childData());
        $this->post('/attendance', $this->attendanceData($child));
        $this->post('/holidays', ['name' => 'Conflict', 'holidayDate' => '2026-10-15'])->assertSessionHasErrors('holidayDate');
        $holiday = Holiday::first();
        $this->delete('/holidays/'.$holiday->id)->assertRedirect('/holidays');
        $this->assertDatabaseCount('holidays', 0);
    }

    public function testMonthlyReportCountsWorkingDaysHolidaysAndUnmarked()
    {
        $this->admin();
        $child = Child::create($this->childData());
        Holiday::create(['name' => 'Holiday', 'holidayDate' => '2026-10-02']);
        $this->post('/attendance', $this->attendanceData($child, '2026-10-01'));
        $this->post('/attendance', $this->attendanceData($child, '2026-10-05', 'Absent'));
        $this->get('/reports?month=2026-10')->assertOk()->assertViewHas('rows', function ($rows) {
            return count($rows) === 1 && $rows[0]['workingDays'] === 10 && $rows[0]['present'] === 1
                && $rows[0]['absent'] === 1 && $rows[0]['recorded'] === 2 && $rows[0]['unmarked'] === 8;
        });
        $response = $this->get('/reports?month=2026-10&format=csv');
        $response->assertDownload('attendance-2026-10.csv');
        $this->assertStringContainsString('10,1,1,2,8', $response->streamedContent());
        $this->get('/reports?month=2027-01')->assertSessionHasErrors('month');
        $this->get('/reports?month=2026-99')->assertSessionHasErrors('month');
    }

    public function testReportsRespectEnrolmentEndDateAndSelectedChild()
    {
        $this->admin();
        $child = Child::create($this->childData(['enrolmentDate' => '2026-10-05', 'status' => 'Withdrawn', 'lastAttendanceDate' => '2026-10-07']));
        Child::create($this->childData(['name' => 'Other Child']));
        $this->get('/reports?month=2026-10&child_id='.$child->id)->assertViewHas('rows', function ($rows) {
            return count($rows) === 1 && $rows[0]['workingDays'] === 3 && $rows[0]['unmarked'] === 3;
        });
    }

    public function testDashboardCountsAndClosedDay()
    {
        $this->admin();
        $first = Child::create($this->childData());
        $second = Child::create($this->childData(['name' => 'Second']));
        Child::create($this->childData(['name' => 'Third']));
        $this->post('/attendance', $this->attendanceData($first));
        $this->post('/attendance', $this->attendanceData($second, '2026-10-15', 'Absent'));
        $this->get('/')->assertViewHas('totalChildren', 3)->assertViewHas('activeChildren', 3)
            ->assertViewHas('present', 1)->assertViewHas('absent', 1)->assertViewHas('unmarked', 1);
        Carbon::setTestNow(Carbon::parse('2026-10-17 12:00:00', 'Asia/Kolkata'));
        $this->get('/')->assertViewHas('unmarked', 0)->assertViewHas('present', 0)->assertViewHas('absent', 0);
    }

    public function testCalendarExcludesWeekendsAndHolidays()
    {
        Holiday::create(['name' => 'Monday holiday', 'holidayDate' => '2026-10-12']);
        $this->assertSame(['2026-10-09', '2026-10-13'], AttendanceCalendar::workingDates('2026-10-09', '2026-10-13'));
    }

    public function testEmptyOptionalDateFiltersUseDefaults()
    {
        $this->admin();
        $this->get('/attendance?date=')->assertOk()->assertViewHas('attendanceDate', '2026-10-15');
        $this->get('/reports?month=')->assertOk()->assertViewHas('month', '2026-10');
    }

    public function testUserContentIsEscaped()
    {
        $this->admin();
        $child = Child::create($this->childData(['name' => '<script>alert(1)</script>']));
        $this->get('/children/'.$child->id)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function testSeederCanRunTwiceWithoutDuplicateData()
    {
        $this->seed();
        $count = Attendance::count();
        $this->seed();
        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('children', 15);
        $this->assertDatabaseCount('groups', 3);
        $this->assertDatabaseCount('attendances', $count);
    }
}
