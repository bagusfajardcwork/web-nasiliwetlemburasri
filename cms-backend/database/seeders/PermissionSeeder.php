<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Daftar permission
        $permissions = [
            // Users
            [
                'name' => 'users.read',
                'description' => 'Melihat daftar dan detail pengguna.',
            ],
            [
                'name' => 'users.create',
                'description' => 'Membuat pengguna baru.',
            ],
            [
                'name' => 'users.update',
                'description' => 'Mengubah data pengguna.',
            ],
            [
                'name' => 'users.delete',
                'description' => 'Menghapus pengguna.',
            ],

            // Roles
            [
                'name' => 'roles.read',
                'description' => 'Melihat daftar dan detail role.',
            ],
            [
                'name' => 'roles.create',
                'description' => 'Menambahkan role.',
            ],
            [
                'name' => 'roles.update',
                'description' => 'Mengubah role.',
            ],
            [
                'name' => 'roles.delete',
                'description' => 'Menghapus role.',
            ],
            // Permissions
            [
                'name' => 'permissions.read',
                'description' => 'Melihat daftar dan detail permission.',
            ],
            [
                'name' => 'permissions.create',
                'description' => 'Menambahkan permission.',
            ],
            [
                'name' => 'permissions.update',
                'description' => 'Mengubah permission.',
            ],
            [
                'name' => 'permissions.delete',
                'description' => 'Menghapus permission.',
            ],
        ];

        // Simpan atau perbarui permission
        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission['name']],
                ['description' => $permission['description']]
            );
        }

        // Mapping permission berdasarkan role
        $rolePermissions = [
            'Administrator' => [
                'users.read',
                'users.create',
                'users.update',
                'users.delete',
                'roles.read',
                'roles.create',
                'roles.update',
                'roles.delete',
                'permissions.read',
                'permissions.create',
                'permissions.update',
                'permissions.delete',
            ],

            'Supervisor' => [
                'users.read',
                'users.create',
                'users.update',
            ],

            'Staff' => [
                'users.read',
            ],
        ];

        // Sinkronisasi permission ke masing-masing role
        foreach ($rolePermissions as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->firstOrFail();

            $permissionIds = Permission::whereIn(
                'name',
                $permissionNames
            )->pluck('id')->all();

            $role->permissions()->sync($permissionIds);
        }
    }
}
