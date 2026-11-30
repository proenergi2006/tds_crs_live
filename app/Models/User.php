<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements ActivitySubject
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, RecordsCrudActivity;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'id_cabang',
        'primary_role_id',
        'face_image_path',
        'no_telepon',
        'face_descriptor',
        'liveness_passed',
    ];

    public function primaryRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'primary_role_id');
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'id_cabang');
    }

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'face_descriptor',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'face_descriptor'   => 'array',
        'liveness_passed'   => 'boolean',
    ];

    public function activityLabel(): string
    {
        return $this->name ?: 'Pengguna #' . $this->getKey();
    }
}
