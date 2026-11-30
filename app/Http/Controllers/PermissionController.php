<?php

namespace App\Http\Controllers;

use App\Actions\Activity\RecordAccessActivityAction;
use App\Enums\ActivityEvent;
use App\Http\Requests\Permission\StorePermissionRequest;
use App\Http\Requests\Permission\UpdatePermissionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = DB::table('permissions')
            ->leftJoin('role_has_permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
            ->select(
                'permissions.id',
                'permissions.name',
                'permissions.guard_name',
                'permissions.module',
                'permissions.description',
                DB::raw('COUNT(role_has_permissions.role_id) as roles_count')
            )
            ->groupBy(
                'permissions.id',
                'permissions.name',
                'permissions.guard_name',
                'permissions.module',
                'permissions.description'
            )
            ->orderBy('permissions.module')
            ->orderBy('permissions.name')
            ->get();

        $grouped = $permissions
            ->groupBy('module')
            ->map(fn($items, $module) => [
                'module'      => $module,
                'permissions' => $items->map(fn($item) => [
                    'id'          => $item->id,
                    'name'        => $item->name,
                    'guard_name'  => $item->guard_name,
                    'module'      => $item->module,
                    'description' => $item->description,
                    'roles_count' => (int) $item->roles_count,
                ])->values(),
            ])
            ->values();

        return response()->json(['data' => $grouped]);
    }

    public function store(StorePermissionRequest $request, RecordAccessActivityAction $activity): JsonResponse
    {
        $validated = $request->validated();

        $created = DB::transaction(function () use ($validated, $activity): object {
            $id = DB::table('permissions')->insertGetId([
                'name'        => $validated['name'],
                'guard_name'  => 'web',
                'module'      => $validated['module'],
                'description' => $validated['description'] ?? null,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            $created = DB::table('permissions')
                ->select('id', 'name', 'guard_name', 'module', 'description')
                ->where('id', $id)
                ->first();

            $activity->execute(
                ActivityEvent::AccessPermissionCreated,
                null,
                [],
                (array) $created
            );

            return $created;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json([
            'data' => [
                'id'          => $created->id,
                'name'        => $created->name,
                'guard_name'  => $created->guard_name,
                'module'      => $created->module,
                'description' => $created->description,
                'roles_count' => 0,
            ],
        ], 201);
    }

    public function update(UpdatePermissionRequest $request, $id, RecordAccessActivityAction $activity): JsonResponse
    {
        $validated = $request->validated();

        $updated = DB::transaction(function () use ($id, $validated, $activity): ?object {
            $permission = DB::table('permissions')->where('id', $id)->lockForUpdate()->first();

            if (! $permission) {
                return null;
            }

            DB::table('permissions')->where('id', $id)->update($validated);

            $updated = DB::table('permissions')
                ->select('id', 'name', 'guard_name', 'module', 'description')
                ->where('id', $id)
                ->first();

            $activity->execute(
                ActivityEvent::AccessPermissionUpdated,
                null,
                (array) $permission,
                (array) $updated
            );

            return $updated;
        });

        if (! $updated) {
            return response()->json(['message' => 'Permission tidak ditemukan'], 404);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['data' => $updated]);
    }

    public function destroy($id, RecordAccessActivityAction $activity): JsonResponse
    {
        $found = DB::transaction(function () use ($id, $activity): bool {
            $permission = DB::table('permissions')->where('id', $id)->lockForUpdate()->first();

            if (! $permission) {
                return false;
            }

            $deletedCount = DB::table('permissions')->where('id', $id)->delete();

            if ($deletedCount === 1) {
                $activity->execute(
                    ActivityEvent::AccessPermissionDeleted,
                    null,
                    (array) $permission,
                    []
                );
            }

            return true;
        });

        if (! $found) {
            return response()->json(['message' => 'Permission tidak ditemukan'], 404);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(null, 204);
    }
}
