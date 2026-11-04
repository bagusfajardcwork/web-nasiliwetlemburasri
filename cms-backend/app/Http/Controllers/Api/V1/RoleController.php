<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    /**
     * Menampilkan daftar Role.
     */
    public function index(): JsonResponse
    {
        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->orderBy('id')
            ->get();

        return response()->json([
            'message' => 'Data role berhasil diambil.',
            'data' => $roles,
        ]);
    }

    /**
     * Menampilkan daftar Role dengan paging.
     */
    public function roles_paging(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Role::query()
            ->withCount(['users', 'permissions']);

        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $perPage = $validated['perPage'] ?? 10;

        $roles = $query
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        $data = $roles->getCollection()->map(function ($role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'users_count' => $role->users_count,
                'permissions_count' => $role->permissions_count,
                'created_at' => $role->created_at,
                'updated_at' => $role->updated_at,
            ];
        });

        return response()->json([
            'data' => $data,
            'pagination' => [
                'currentPage' => $roles->currentPage(),
                'perPage' => $roles->perPage(),
                'total' => $roles->total(),
                'totalPages' => $roles->lastPage(),
            ],
        ]);
    }

    /**
     * Menampilkan detail Role beserta Permission.
     */
    public function show(int $id): JsonResponse
    {
        $role = Role::with([
            'permissions:id,name,description',
        ])->findOrFail($id);

        return response()->json([
            'message' => 'Detail role berhasil diambil.',
            'data' => $role,
        ]);
    }

    /**
     * Membuat Role baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'unique:roles,name',
            ],
            'description' => [
                'nullable',
                'string',
                'max:255',
            ],
            'permission_ids' => [
                'required',
                'array',
            ],
            'permission_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:permissions,id',
            ],
        ]);

        $role = DB::transaction(function () use ($validated) {
            $role = Role::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);

            $role->permissions()->sync(
                $validated['permission_ids']
            );

            return $role;
        });

        return response()->json([
            'message' => 'Role berhasil ditambahkan.',
            'data' => $role->load('permissions:id,name,description'),
        ], 201);
    }

    /**
     * Memperbarui Role.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')->ignore($role->id),
            ],
            'description' => [
                'nullable',
                'string',
                'max:255',
            ],
            'permission_ids' => [
                'required',
                'array',
            ],
            'permission_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:permissions,id',
            ],
        ]);

        DB::transaction(function () use ($role, $validated) {
            $role->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);

            // Sinkronisasi Permission.
            // Permission yang tidak dipilih akan dilepas.
            $role->permissions()->sync(
                $validated['permission_ids']
            );
        });

        return response()->json([
            'message' => 'Role berhasil diperbarui.',
            'data' => $role->load('permissions:id,name,description'),
        ]);
    }

    /**
     * Menghapus Role.
     */
    public function destroy(int $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        // Role Administrator merupakan role sistem.
        if ($role->name === 'Administrator') {
            return response()->json([
                'message' => 'Role Administrator tidak dapat dihapus.',
            ], 422);
        }

        // Role yang masih digunakan pengguna tidak boleh dihapus.
        if ($role->users()->exists()) {
            return response()->json([
                'message' => 'Role masih digunakan oleh pengguna.',
            ], 422);
        }

        $role->delete();

        return response()->json([
            'message' => 'Role berhasil dihapus.',
        ]);
    }
}
