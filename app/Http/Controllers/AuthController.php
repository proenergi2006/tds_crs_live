<?php
namespace App\Http\Controllers;

use App\Actions\Activity\RecordAuthActivityAction;
use App\Enums\ActivityEvent;
use App\Http\Resources\UserAuthResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

class AuthController extends Controller
{
    private const INACTIVE_MESSAGE = 'Akun Anda nonaktif. Hubungi administrator.';

    public function login(Request $request, RecordAuthActivityAction $activity)
    {
        $creds = $request->validate([
            'email'    => ['required','email'],
            'password' => ['required','string'],
            'remember' => ['sometimes','boolean'],
        ]);

        if (! Auth::attempt(['email' => $creds['email'], 'password' => $creds['password']])) {
            $activity->execute(
                ActivityEvent::AuthLoginFailed,
                null,
                ['identifier' => mb_substr($creds['email'], 0, 255)]
            );

            return response()->json(['message'=>'Invalid credentials'], 401);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::guard('web')->logout();

            return ApiResponse::error(
                self::INACTIVE_MESSAGE,
                403
            );
        }

        if ($user->two_factor_secret) {
            return response()->json([
                'two_factor_required' => true,
                'user_id'             => $user->id,
            ]);
        }

        $expiresAt = now()->addMinutes(
            $request->boolean('remember')
                ? config('sanctum.expiration')
                : config('sanctum.unremembered_expiration')
        );
        $token = DB::transaction(function () use ($user, $expiresAt, $activity) {
            $plainTextToken = $user->createToken('api_token', ['*'], $expiresAt)->plainTextToken;

            $activity->execute(
                ActivityEvent::AuthLogin,
                $user
            );

            return $plainTextToken;
        });

        return response()->json([
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => new UserAuthResource($user),
        ]);
    }

    public function twoFactor(Request $request, RecordAuthActivityAction $activity)
    {
        $request->validate([
            'user_id' => ['required','integer'],
            'code'    => ['required','digits:6'],
        ]);

        $user = \App\Models\User::find($request->user_id);
        if (! $user || ! $user->two_factor_secret) {
            return response()->json(['message'=>'2FA not enabled'], 422);
        }

        if (! $user->is_active) {
            return ApiResponse::error(
                self::INACTIVE_MESSAGE,
                403
            );
        }

        $google2fa = new Google2FA();
        if (! $google2fa->verifyKey($user->two_factor_secret, $request->code)) {
            $activity->execute(
                ActivityEvent::AuthLoginFailed,
                $user,
                [
                    'identifier' => $user->email,
                    'reason'     => 'two_factor',
                ]
            );

            return response()->json(['message'=>'Invalid 2FA code'], 422);
        }

        $token = DB::transaction(function () use ($user, $activity) {
            $plainTextToken = $user->createToken('api_token')->plainTextToken;

            $activity->execute(
                ActivityEvent::AuthTwoFactorVerified,
                $user
            );

            return $plainTextToken;
        });

        return response()->json([
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => new UserAuthResource($user),
        ]);
    }

    public function logout(Request $request, RecordAuthActivityAction $activity)
    {
        DB::transaction(function () use ($request, $activity): void {
            $activity->execute(
                ActivityEvent::AuthLogout,
                null
            );

            $request->user()->currentAccessToken()->delete();
        });

        return response()->json(['message'=>'Logged out']);
    }
}
