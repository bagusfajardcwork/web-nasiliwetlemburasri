<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    /**
     * Mengambil seluruh permission.
     * Digunakan juga oleh halaman Roles.
     */
    public function index(): JsonResponse
    {
        $permissions = Permission::query()
            ->select('id', 'name', 'module', 'action', 'description')
            ->orderBy('module')
            ->orderBy('action')
            ->get();

        return response()->json([
            'message' => 'Data permission berhasil diambil.',
            'data' => $permissions,
        ]);
    }

    /**
     * Mengambil permission dengan pagination dan pencarian.
     */
    public function permissions_paging(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $perPage = $validated['perPage'] ?? 10;

        $permissions = Permission::query()
            ->select('id', 'name', 'module', 'action', 'description')
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('module', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('module')
            ->orderBy('action')
            ->paginate($perPage);

        return response()->json([
            'message' => 'Data permission berhasil diambil.',
            'data' => $permissions->items(),
            'pagination' => [
                'currentPage' => $permissions->currentPage(),
                'perPage' => $permissions->perPage(),
                'total' => $permissions->total(),
                'totalPages' => $permissions->lastPage(),
            ],
        ]);
    }

    /**
     * Mengambil detail permission.
     */
    public function show(int $id): JsonResponse
    {
        $permission = Permission::query()
            ->select('id', 'name', 'module', 'action', 'description')
            ->findOrFail($id);

        return response()->json([
            'message' => 'Detail permission berhasil diambil.',
            'data' => $permission,
        ]);
    }

    /**
     * Menambahkan permission.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'module' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z][a-z0-9_-]*$/',
            ],
            'action' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z][a-z0-9_-]*$/',
            ],
            'description' => ['nullable', 'string'],
        ]);

        // Nama permission dibentuk otomatis dari module dan action.
        $name = $validated['module'] . '.' . $validated['action'];

        $request->validate([
            'module' => [
                Rule::unique('permissions', 'module')
                    ->where('action', $validated['action']),
            ],
        ], [
            'module.unique' => 'Permission dengan module dan action tersebut sudah tersedia.',
        ]);

        $permission = Permission::create([
            'name' => $name,
            'module' => $validated['module'],
            'action' => $validated['action'],
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json([
            'message' => 'Permission berhasil ditambahkan.',
            'data' => $permission,
        ], 201);
    }

    /**
     * Mengubah permission.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $permission = Permission::findOrFail($id);

        $validated = $request->validate([
            'module' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z][a-z0-9_-]*$/',
            ],
            'action' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z][a-z0-9_-]*$/',
            ],
            'description' => ['nullable', 'string'],
        ]);

        $name = $validated['module'] . '.' . $validated['action'];

        if (
            $permission->roles()->exists() &&
            $name !== $permission->name
        ) {
            return response()->json([
                'message' => 'Nama permission tidak dapat diubah karena masih digunakan oleh Role.',
            ], 409);
        }

        $request->validate([
            'module' => [
                Rule::unique('permissions', 'module')
                    ->where('action', $validated['action'])
                    ->ignore($permission->id),
            ],
        ], [
            'module.unique' => 'Permission dengan module dan action tersebut sudah tersedia.',
        ]);

        $permission->update([
            'name' => $name,
            'module' => $validated['module'],
            'action' => $validated['action'],
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json([
            'message' => 'Permission berhasil diperbarui.',
            'data' => $permission->fresh(),
        ]);
    }

    /**
     * Menghapus permission jika belum digunakan oleh Role.
     */
    public function destroy(int $id): JsonResponse
    {
        $permission = Permission::findOrFail($id);

        if ($permission->roles()->exists()) {
            return response()->json([
                'message' => 'Permission tidak dapat dihapus karena masih digunakan oleh Role.',
            ], 409);
        }

        $permission->delete();

        return response()->json([
            'message' => 'Permission berhasil dihapus.',
        ]);
    }
}