<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;

class PermissionController extends Controller
{
    public function index(): JsonResponse
    {
        $permissions = Permission::query()
            ->select('id', 'name', 'description')
            ->orderBy('name')
            ->get();

        return response()->json([
            'message' => 'Data permission berhasil diambil.',
            'data' => $permissions,
        ]);
    }
}
