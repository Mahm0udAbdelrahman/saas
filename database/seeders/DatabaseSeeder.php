<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Group;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local demo data: `php artisan migrate:fresh --seed` gives you a center called
 * "demo". Log in with phone 01000000000 and password "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Tenant::find('demo')) {
            Tenant::find('demo')->delete();
        }

        $tenant = Tenant::create(['id' => 'demo', 'name' => 'سنتر التجربة']);

        $tenant->run(function () {
            User::create(['name' => 'أ. محمد', 'phone' => '01000000000', 'password' => 'password', 'role' => Role::Owner]);
            $teacher = User::create(['name' => 'أ. سارة', 'phone' => '01100000000', 'password' => 'password', 'role' => Role::Teacher]);
            User::create(['name' => 'كريم', 'phone' => '01200000000', 'password' => 'password', 'role' => Role::Assistant]);

            $groups = [
                Group::create(['name' => 'تالتة ثانوي - سبت وتلات', 'grade' => '3 ثانوي', 'monthly_fee' => 400, 'teacher_id' => $teacher->id,
                    'schedule' => [['day' => 'sat', 'time' => '16:00'], ['day' => 'tue', 'time' => '16:00']]]),
                Group::create(['name' => 'تانية ثانوي - أحد وأربع', 'grade' => '2 ثانوي', 'monthly_fee' => 350,
                    'schedule' => [['day' => 'sun', 'time' => '18:00'], ['day' => 'wed', 'time' => '18:00']]]),
            ];

            $names = ['أحمد علي', 'مريم حسن', 'يوسف محمود', 'نور الدين', 'سلمى إبراهيم', 'عمر خالد', 'فاطمة سيد', 'زياد عادل'];
            foreach ($names as $i => $name) {
                $student = Student::create([
                    'name' => $name,
                    'parent_phone' => '010'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT),
                    'grade' => $i % 2 ? '2 ثانوي' : '3 ثانوي',
                ]);
                $student->groups()->attach($groups[$i % 2]->id, ['joined_at' => now()->toDateString()]);
            }
        });
    }
}
