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

            // Modul
            [
                'name' => 'modul.read',
                'description' => 'Melihat daftar dan detail modul.',
            ],
            [
                'name' => 'modul.create',
                'description' => 'Menambahkan modul.',
            ],
            [
                'name' => 'modul.update',
                'description' => 'Mengubah data modul.',
            ],
            [
                'name' => 'modul.delete',
                'description' => 'Menghapus modul.',
            ],

            // Referensi
            [
                'name' => 'referensi.read',
                'description' => 'Melihat daftar dan detail referensi.',
            ],
            [
                'name' => 'referensi.create',
                'description' => 'Menambahkan referensi.',
            ],
            [
                'name' => 'referensi.update',
                'description' => 'Mengubah data referensi.',
            ],
            [
                'name' => 'referensi.delete',
                'description' => 'Menghapus referensi.',
            ],

            // Produk (mencakup Kategori Produk)
            [
                'name' => 'produk.read',
                'description' => 'Melihat daftar dan detail produk serta kategori produk.',
            ],
            [
                'name' => 'produk.create',
                'description' => 'Menambahkan produk dan kategori produk.',
            ],
            [
                'name' => 'produk.update',
                'description' => 'Mengubah produk, gambar, varian, dan kategori produk.',
            ],
            [
                'name' => 'produk.delete',
                'description' => 'Menghapus produk dan kategori produk.',
            ],
        ];

        // Simpan atau perbarui permission
        foreach ($permissions as $permission) {
            // Nama permission berformat "module.action".
            [$module, $action] = explode('.', $permission['name'], 2);

            Permission::updateOrCreate(
                ['name' => $permission['name']],
                [
                    'module' => $module,
                    'action' => $action,
                    'description' => $permission['description'],
                ]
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
                'modul.read',
                'modul.create',
                'modul.update',
                'modul.delete',
                'referensi.read',
                'referensi.create',
                'referensi.update',
                'referensi.delete',
                'produk.read',
                'produk.create',
                'produk.update',
                'produk.delete',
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
