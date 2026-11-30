<?php

namespace App\Http\Controllers;

use App\Actions\Activity\RecordAccessActivityAction;
use App\Actions\Admin\SetUserActiveAction;
use App\Enums\ActivityEvent;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $query = User::with('roles', 'primaryRole', 'cabang');

        if ($search) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
        }

        if ($request->boolean('as_list')) {
            return response()->json($query->get());
        }

        $perPage = $request->query('per_page', 10);
        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request, RecordAccessActivityAction $activity): JsonResponse
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'email'            => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'         => ['required', 'string', 'min:8'],
            'is_active'        => ['boolean'],
            'role_ids'         => ['nullable', 'array'],
            'role_ids.*'       => ['integer', 'exists:roles,id'],
            'primary_role_id'  => ['nullable', 'integer', 'exists:roles,id'],
            'id_cabang'        => ['nullable', 'exists:cabangs,id_cabang'],
            'no_telepon'       => ['nullable', 'string', 'max:30'],
        ]);

        $roleIds = $data['role_ids'] ?? [];
        unset($data['role_ids']);

        $primaryRoleId = $data['primary_role_id'] ?? null;
        if ($primaryRoleId !== null && ! in_array($primaryRoleId, $roleIds, true)) {
            return response()->json(['message' => 'primary_role_id harus salah satu dari role_ids yang dipilih.'], 422);
        }
        $data['primary_role_id'] = $this->resolvePrimaryRoleId($roleIds, $primaryRoleId);

        $data['password'] = Hash::make($data['password']);

        $data['created_by'] = $request->user()->name;
        $data['created_at'] = now();

        $user = DB::transaction(function () use ($data, $roleIds, $activity): User {
            $user = User::create($data);
            $user->syncRoles($roleIds);

            $activity->execute(
                ActivityEvent::AccessUserRolesChanged,
                $user,
                [],
                $user->roles()->pluck('name')->all()
            );

            return $user;
        });

        return response()->json($user, 201);
    }

    private function resolvePrimaryRoleId(array $roleIds, ?int $primaryRoleId): ?int
    {
        return $primaryRoleId ?? ($roleIds[0] ?? null);
    }

    public function show(User $user)
    {
        return response()->json($user);
    }

    public function update(
        Request $request,
        User $user,
        SetUserActiveAction $setUserActive,
        RecordAccessActivityAction $activity
    ): JsonResponse
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'email'            => ['required', 'email', 'max:255', "unique:users,email,{$user->id}"],
            'password'         => ['nullable', 'string', 'min:8'],
            'is_active'        => ['boolean'],
            'role_ids'         => ['nullable', 'array'],
            'role_ids.*'       => ['integer', 'exists:roles,id'],
            'primary_role_id'  => ['nullable', 'integer', 'exists:roles,id'],
            'id_cabang'        => ['nullable', 'exists:cabangs,id_cabang'],
            'no_telepon'       => ['nullable', 'string', 'max:30'],
        ]);

        $roleIds = $data['role_ids'] ?? [];
        unset($data['role_ids']);

        $primaryRoleId = $data['primary_role_id'] ?? null;
        if ($primaryRoleId !== null && ! in_array($primaryRoleId, $roleIds, true)) {
            return response()->json(['message' => 'primary_role_id harus salah satu dari role_ids yang dipilih.'], 422);
        }
        $data['primary_role_id'] = $this->resolvePrimaryRoleId($roleIds, $primaryRoleId);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $data['lastupdate_by'] = $request->user()->name;
        $data['updated_at']    = now();

        $deactivating = array_key_exists('is_active', $data) && ! $data['is_active'] && $user->is_active;

        DB::transaction(function () use ($request, $user, $data, $roleIds, $deactivating, $setUserActive, $activity): void {
            // sengaja bukan lockForUpdate, FOR UPDATE bentrok sama FOR KEY SHARE dari FK pas insert activity_log
            User::whereKey($user->getKey())->lock('for no key update')->firstOrFail();

            if ($deactivating) {
                $setUserActive->execute($request->user(), $user, false);
            }

            $user->update($data);

            $rolesBefore = $user->roles()->pluck('name')->all();
            $user->syncRoles($roleIds);

            $activity->execute(
                ActivityEvent::AccessUserRolesChanged,
                $user,
                $rolesBefore,
                $user->roles()->pluck('name')->all()
            );
        });

        return response()->json($user);
    }

    public function setActive(Request $request, User $user, SetUserActiveAction $setUserActive): JsonResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $user = $setUserActive->execute($request->user(), $user, (bool) $data['is_active']);

        return ApiResponse::success(
            ['id' => $user->id, 'is_active' => $user->is_active],
            $user->is_active ? 'User berhasil diaktifkan.' : 'User berhasil dinonaktifkan.'
        );
    }

    public function resetPassword(Request $request, User $id)
    {
        $validator = Validator::make($request->all(), [
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first()
            ], 422);
        }

        $user = $id;
        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json([
            'message' => 'Password berhasil direset'
        ]);
    }


}
