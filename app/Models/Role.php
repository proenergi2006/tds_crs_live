<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;

class Role extends \Spatie\Permission\Models\Role implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $fillable = [
        'name',
        'guard_name',
        'role_desc',
        'is_active',
    ];

    public function activityLabel(): string
    {
        return $this->name ?: 'Role #' . $this->getKey();
    }
}
