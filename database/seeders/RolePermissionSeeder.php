<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'view course',
            'create course',
            'edit course',
            'delete course'
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web']
            );
        }

        $teacherRole = Role::firstOrCreate(
            ['name' => 'teacher', 'guard_name' => 'web']
        );

        $teacherRole->givePermissionTo($permissions);

        $studentRole = Role::firstOrCreate(
            ['name' => 'student', 'guard_name' => 'web']
        );

        $studentRole->givePermissionTo(['view course']);

        $user = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('password')
            ]
        );

        $user->assignRole($teacherRole);
    }
}
