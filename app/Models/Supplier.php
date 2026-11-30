<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Supplier extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    public const DOCUMENT_COLUMNS = [
        'npwp'                => 'npwp_file_path',
        'nib'                 => 'nib_file_path',
        'sppkp'               => 'sppkp_file_path',
        'bank_account_letter' => 'bank_account_letter_file_path',
        'company_profile'     => 'company_profile_file_path',
    ];

    public const DOCUMENT_DIRECTORIES = [
        'npwp'                => 'suppliers/npwp',
        'nib'                 => 'suppliers/nib',
        'sppkp'               => 'suppliers/sppkp',
        'bank_account_letter' => 'suppliers/bank_letter',
        'company_profile'     => 'suppliers/company_profile',
    ];

    private const USAGE_RELATIONS = ['purchaseOrders', 'stockMovements', 'stockAllocations'];

    public const DOCUMENT_DISK = 'local';

    public const LEGACY_DOCUMENT_DISK = 'public';

    protected $fillable = [
        'name',
        'code',
        'notes',
        'address',
        'is_active',
        'npwp_number',
        'npwp_file_path',
        'nib_number',
        'nib_file_path',
        'sppkp_number',
        'sppkp_file_path',
        'bank_account_letter_file_path',
        'company_profile_file_path',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PoSupplier::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockAllocations(): HasMany
    {
        return $this->hasMany(StockAllocation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeWithUsageFlag(Builder $query): Builder
    {
        $model    = $query->getModel();
        $bindings = [];

        $conditions = collect(self::USAGE_RELATIONS)->map(function (string $name) use ($model, &$bindings) {
            $relation = $model->{$name}();
            $exists   = $relation->getRelationExistenceQuery($relation->getRelated()->newQuery(), $model->newQuery());
            $bindings = array_merge($bindings, $exists->getBindings());

            return 'exists (' . $exists->toSql() . ')';
        })->implode(' or ');

        if ($query->getQuery()->columns === null) {
            $query->select($model->qualifyColumn('*'));
        }

        return $query->selectRaw("({$conditions}) as is_in_use", $bindings);
    }

    public function loadUsageFlag(): static
    {
        $this->setAttribute('is_in_use', $this->hasUsage());
        $this->syncOriginalAttribute('is_in_use');

        return $this;
    }

    public static function documentDisk(string $path): ?string
    {
        foreach ([self::DOCUMENT_DISK, self::LEGACY_DOCUMENT_DISK] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    public static function deleteStoredDocuments(array $paths): void
    {
        foreach ($paths as $path) {
            $disk = self::documentDisk($path);

            if ($disk !== null) {
                Storage::disk($disk)->delete($path);
            }
        }
    }

    public function isInUse(): bool
    {
        if (array_key_exists('is_in_use', $this->attributes)) {
            return (bool) $this->attributes['is_in_use'];
        }

        return $this->hasUsage();
    }

    public function hasUsage(): bool
    {
        return $this->purchaseOrders()->exists()
            || $this->stockMovements()->exists()
            || $this->stockAllocations()->exists();
    }

    public function activityLabel(): string
    {
        return $this->name ?: 'Supplier #' . $this->getKey();
    }

    protected function activityExcludedAttributes(): array
    {
        return ['is_in_use'];
    }
}
