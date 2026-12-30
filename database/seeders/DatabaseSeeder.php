<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Group;
use App\Models\Child;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Support\AttendanceCalendar;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        User::firstOrCreate(['email' => 'admin@brightbeginnings.test'], [
            'name' => 'Admin', 'username' => 'admin', 'password' => 'Bright@12345', 'role' => 'headAdmin', 'isActive' => true,
        ]);

        $this->call(StaffSeeder::class);

        $groupNames = ['Infants', 'Toddlers', 'Preschool'];
        $groups = [];
        foreach ($groupNames as $name) {
            $groups[] = Group::firstOrCreate(['name' => $name], ['description' => 'A caring space for our '.strtolower($name).' group.']);
        }

        $holidayDate = today()->addDays(10);
        while ($holidayDate->isWeekend()) {
            $holidayDate->addDay();
        }
        Holiday::firstOrCreate(['holidayDate' => $holidayDate->toDateString()], ['name' => 'Centre planning day']);

        $names = ['Aarav Shah', 'Diya Patel', 'Kabir Mehta', 'Anaya Desai', 'Vihaan Joshi',
            'Myra Shah', 'Ishaan Patel', 'Sana Mehta', 'Reyansh Desai', 'Kiara Joshi',
            'Arjun Shah', 'Tara Patel', 'Neel Mehta', 'Riya Desai', 'Dev Joshi'];

        foreach ($names as $index => $name) {
            $enrolmentDate = today()->startOfMonth()->subMonth()->addDays($index % 5);
            $child = Child::firstOrCreate(['name' => $name], [
                'dateOfBirth' => today()->subYears(2 + $index % 3)->subDays($index * 10)->toDateString(),
                'guardianName' => 'Demo Guardian '.($index + 1),
                'guardianPhone' => '900000'.str_pad($index + 1, 4, '0', STR_PAD_LEFT),
                'guardianEmail' => 'guardian'.($index + 1).'@example.test',
                'enrolmentDate' => $enrolmentDate->toDateString(),
                'group_id' => $groups[$index % 3]->id,
                'emergencyContactName' => 'Demo Contact '.($index + 1),
                'emergencyContactPhone' => '900001'.str_pad($index + 1, 4, '0', STR_PAD_LEFT),
                'emergencyRelationship' => 'Family member',
                'status' => $index === 14 ? 'Withdrawn' : 'Active',
                'lastAttendanceDate' => $index === 14 ? today()->startOfMonth()->subDay()->toDateString() : null,
                'address' => 'Fictional address '.($index + 1).', Sample City',
            ]);

            foreach (AttendanceCalendar::workingDates($enrolmentDate->toDateString(), today()->toDateString()) as $dayIndex => $date) {
                if ($child->lastAttendanceDate && $date > $child->lastAttendanceDate->toDateString()) {
                    continue;
                }
                if ($date === today()->toDateString() && $index > 8) {
                    continue;
                }
                Attendance::firstOrCreate(['child_id' => $child->id, 'attendanceDate' => $date], [
                    'status' => ($index + $dayIndex) % 7 === 0 ? 'Absent' : 'Present',
                ]);
            }
        }
    }
}
