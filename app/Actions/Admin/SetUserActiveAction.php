<?php

namespace App\Actions\Admin;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Support\ImpersonationToken;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class SetUserActiveAction
{
    public function execute(User $actor, User $target, bool $active): User
    {
        if (! $active && $actor->is($target)) {
            throw new BusinessRuleException('Tidak bisa menonaktifkan akun sendiri.');
        }

        DB::transaction(function () use ($actor, $target, $active) {
            $target->forceFill(['is_active' => $active])->save();

            if (! $active) {
                $target->tokens()->delete();
                PersonalAccessToken::where('name', ImpersonationToken::encode($target->id))->delete();
            }
        });

        return $target;
    }
}
