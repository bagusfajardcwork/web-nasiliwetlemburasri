<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = User::query()
            ->with('roles:id,name');

        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $perPage = $validated['perPage'] ?? 10;

        $users = $query
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        $data = $users->getCollection()->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'roles' => $user->roles->map(fn ($role) => [
                    'id' => $role->id,
                    'name' => $role->name,
                ])->values(),
            ];
        });

        return response()->json([
            'data' => $data,
            'pagination' => [
                'currentPage' => $users->currentPage(),
                'perPage' => $users->perPage(),
                'total' => $users->total(),
                'totalPages' => $users->lastPage(),
            ],
        ]);
    }

    public function indexManual(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = DB::table('users');

        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $perPage = $validated['perPage'] ?? 10;
        $page = $validated['page'] ?? 1;

        // Hitung total data untuk pagination manual
        $total = $query->count();
        $totalPages = (int) ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;

        // Ambil data users dengan limit dan offset
        $users = $query->orderBy('id', 'desc')
            ->offset($offset)
            ->limit($perPage)
            ->get();

        // Ambil ID users untuk relasi roles secara efisien (mengurangi query berulang / N+1)
        $userIds = $users->pluck('id')->toArray();
        
        $rolesMap = [];
        if (!empty($userIds)) {
            $userRoles = DB::table('user_roles')
                ->join('roles', 'user_roles.role_id', '=', 'roles.id')
                ->whereIn('user_roles.user_id', $userIds)
                ->select('user_roles.user_id', 'roles.id', 'roles.name')
                ->get();

            foreach ($userRoles as $ur) {
                $rolesMap[$ur->user_id][] = [
                    'id' => $ur->id,
                    'name' => $ur->name,
                ];
            }
        }

        $data = $users->map(function ($user) use ($rolesMap) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => (bool) $user->is_active,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'roles' => $rolesMap[$user->id] ?? [],
            ];
        });

        return response()->json([
            'data' => $data,
            'pagination' => [
                'currentPage' => (int) $page,
                'perPage' => (int) $perPage,
                'total' => $total,
                'totalPages' => $totalPages,
            ],
        ]);
    }

    public function show(int $id)
    {
        $user = User::with('roles:id,name')
            ->findOrFail($id);

        return response()->json([
            'message' => 'Detail pengguna berhasil diambil.',
            'data' => $user,
        ]);
    }

    public function showManual(int $id)
    {
        $user = DB::table('users')->where('id', $id)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        $roles = DB::table('user_roles')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $id)
            ->select('roles.id', 'roles.name')
            ->get();

        return response()->json([
            'message' => 'Detail pengguna berhasil diambil.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => (bool) $user->is_active,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'roles' => $roles,
            ],
        ]);
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:150',
                'unique:users,email',
            ],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'role_ids' => ['sometimes', 'array'],
            'role_ids.*' => ['integer', 'distinct', 'exists:roles,id'],
        ]);

        $user = DB::transaction(function () use ($validated) {

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'is_active' => $validated['is_active'] ?? true,
            ]);

            if (array_key_exists('role_ids', $validated)) {
                $user->roles()->sync($validated['role_ids']);
            }

            return $user;
        });

        $user->load('roles:id,name');

        return response()->json([
            'message' => 'Pengguna berhasil ditambahkan.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'roles' => $user->roles->map(fn ($role) => [
                    'id' => $role->id,
                    'name' => $role->name,
                ])->values(),
            ],
        ], 201);
    }

    public function storeManual(Request $request)
    {
        // 1. Validasi tetap disarankan agar aman dari SQL Injection & data invalid
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'role_ids' => ['sometimes', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        // 2. Gunakan Transaction manual untuk menjaga konsistensi data
        $resultId = DB::transaction(function () use ($validated) {
            
            // A. Insert manual ke tabel 'users'
            // Menggunakan DB::table()->insertGetId() untuk mendapatkan ID user yang baru saja dibuat
            $isActive = $validated['is_active'] ?? true;
            
            $userId = DB::table('users')->insertGetId([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']), // Hash manual karena tidak pakai Eloquent cast
                'is_active' => $isActive,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // B. Insert manual ke tabel perantara 'user_roles' (jika ada role_ids yang dikirim)
            if (!empty($validated['role_ids'])) {
                $pivotData = [];
                foreach ($validated['role_ids'] as $roleId) {
                    $pivotData[] = [
                        'user_id' => $userId,
                        'role_id' => $roleId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                
                // Masukkan banyak baris sekaligus (Bulk Insert) ke tabel pivot
                DB::table('user_roles')->insert($pivotData);
            }

            return $userId;
        });

        // 3. Ambil kembali data yang baru disimpan jika ingin ditampilkan ke respons
        // (Bisa menggunakan query builder manual juga)
        $user = DB::table('users')->where('id', $resultId)->first();
        
        // Ambil rolenya secara manual
        $roles = DB::table('user_roles')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $resultId)
            ->select('roles.id', 'roles.name')
            ->get();

        return response()->json([
            'message' => 'Pengguna berhasil ditambahkan.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => (bool) $user->is_active,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'roles' => $roles,
            ],
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'role_ids' => ['sometimes', 'array'],
            'role_ids.*' => ['integer', 'distinct', 'exists:roles,id'],
        ]);

        DB::transaction(function () use ($user, $validated) {
            $userData = collect($validated)->only([
                'name',
                'email',
                'is_active',
            ])->all();

            // Password hanya diperbarui jika dikirim dan tidak kosong.
            if (!empty($validated['password'])) {
                $userData['password'] = $validated['password'];
            }

            if (!empty($userData)) {
                $user->update($userData);
            }

            // Jika role_ids tidak dikirim, role lama tetap dipertahankan.
            if (array_key_exists('role_ids', $validated)) {
                $user->roles()->sync($validated['role_ids']);
            }
        });

        $user->load('roles:id,name');

        return response()->json([
            'message' => 'Pengguna berhasil diperbarui.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'roles' => $user->roles->map(fn ($role) => [
                    'id' => $role->id,
                    'name' => $role->name,
                ])->values(),
            ],
        ]);
    }

    public function updateManual(Request $request, int $id)
    {
        $user = DB::table('users')->where('id', $id)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($id),
            ],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'role_ids' => ['sometimes', 'array'],
            'role_ids.*' => ['integer', 'distinct', 'exists:roles,id'],
        ]);

        DB::transaction(function () use ($id, $validated) {
            $updateData = [];

            if (array_key_exists('name', $validated)) {
                $updateData['name'] = $validated['name'];
            }
            if (array_key_exists('email', $validated)) {
                $updateData['email'] = $validated['email'];
            }
            if (array_key_exists('is_active', $validated)) {
                $updateData['is_active'] = $validated['is_active'];
            }
            if (!empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }

            if (!empty($updateData)) {
                $updateData['updated_at'] = now();
                DB::table('users')->where('id', $id)->update($updateData);
            }

            // Sync role manual (hapus yang lama, masukkan yang baru jika role_ids dikirim)
            if (array_key_exists('role_ids', $validated)) {
                DB::table('user_roles')->where('user_id', $id)->delete();

                if (!empty($validated['role_ids'])) {
                    $pivotData = [];
                    foreach ($validated['role_ids'] as $roleId) {
                        $pivotData[] = [
                            'user_id' => $id,
                            'role_id' => $roleId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                    DB::table('user_roles')->insert($pivotData);
                }
            }
        });

        // Ambil data terbaru setelah pembaruan
        $updatedUser = DB::table('users')->where('id', $id)->first();
        $roles = DB::table('user_roles')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $id)
            ->select('roles.id', 'roles.name')
            ->get();

        return response()->json([
            'message' => 'Pengguna berhasil diperbarui.',
            'data' => [
                'id' => $updatedUser->id,
                'name' => $updatedUser->name,
                'email' => $updatedUser->email,
                'is_active' => (bool) $updatedUser->is_active,
                'created_at' => $updatedUser->created_at,
                'updated_at' => $updatedUser->updated_at,
                'roles' => $roles,
            ],
        ]);
    }

    public function destroy(int $id)
    {
        $user = User::findOrFail($id);

        // Cegah penghapusan akun yang sedang digunakan.
        if ($user->id === auth()->id()) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun sendiri.',
            ], 422);
        }

        $user->delete();

        return response()->json([
            'message' => 'Pengguna berhasil dihapus.',
        ]);
    }

    public function destroyManual(int $id)
    {
        $user = DB::table('users')->where('id', $id)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        // Cegah penghapusan akun yang sedang digunakan (berdasarkan auth session/token aktif)
        if ($user->id === auth()->id()) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun sendiri.',
            ], 422);
        }

        DB::transaction(function () use ($id) {
            // Hapus relasi di tabel pivot terlebih dahulu agar tidak terjadi orphan/foreign key violation
            DB::table('user_roles')->where('user_id', $id)->delete();

            // Hapus data user di tabel users
            DB::table('users')->where('id', $id)->delete();
        });

        return response()->json([
            'message' => 'Pengguna berhasil dihapus.',
        ]);
    }

}

