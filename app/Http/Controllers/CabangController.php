<?php

namespace App\Http\Controllers;

use App\Actions\Cabang\UpdateCabangAction;
use App\Http\Resources\CabangResource;
use App\Http\Responses\ApiResponse;
use App\Models\Cabang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CabangController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Cabang::class);

        $validated = $request->validate([
            'per_page'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'search'    => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', Rule::in(['0', '1', 'true', 'false'])],
            'include_inactive' => ['nullable', 'boolean'],
        ]);

        $query = Cabang::query();

        if ($request->boolean('as_list')) {
            if (! $request->boolean('include_inactive')) {
                $query->where('is_active', true);
            }

            return ApiResponse::success(
                $query->select('id_cabang', 'nama_cabang', 'inisial_cabang', 'is_active')
                    ->orderBy('nama_cabang')
                    ->get(),
                'Daftar pilihan cabang berhasil dimuat.'
            );
        }

        if (! empty($validated['search'])) {
            $term = $validated['search'];

            $query->where(function ($w) use ($term) {
                $w->where('nama_cabang', 'ilike', "%{$term}%")
                    ->orWhere('inisial_cabang', 'ilike', "%{$term}%")
                    ->orWhere('inisial_segel', 'ilike', "%{$term}%");
            });
        }

        if (isset($validated['is_active'])) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $paginator = $query->orderBy('nama_cabang')->paginate($validated['per_page'] ?? 25);

        return ApiResponse::success(
            CabangResource::collection($paginator),
            'Daftar cabang berhasil dimuat.'
        );
    }

    public function suggest(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Cabang::class);

        $validated = $request->validate([
            'q'     => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $query = Cabang::query()
            ->select('id_cabang', 'nama_cabang', 'inisial_cabang', 'inisial_segel', 'is_active');

        if (! empty($validated['q'])) {
            $term = $validated['q'];

            $query->where(function ($w) use ($term) {
                $w->where('nama_cabang', 'ilike', "%{$term}%")
                    ->orWhere('inisial_cabang', 'ilike', "%{$term}%")
                    ->orWhere('inisial_segel', 'ilike', "%{$term}%");
            });
        }

        return ApiResponse::success(
            $query->orderBy('nama_cabang')->limit($validated['limit'] ?? 8)->get(),
            'Saran cabang berhasil dimuat.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Cabang::class);

        $data = $request->validate([
            'nama_cabang'    => ['required', 'string', 'max:150', 'unique:cabangs,nama_cabang'],
            'inisial_cabang' => ['required', 'string', 'max:10', 'unique:cabangs,inisial_cabang'],
            'inisial_segel'  => ['nullable', 'string', 'max:10'],
            'catatan_cabang' => ['nullable', 'string', 'max:500'],
        ]);

        $cabang = Cabang::create([
            ...$data,
            'is_active'    => true,
            'created_time' => now(),
            'created_by'   => $request->user()->name,
        ]);

        return ApiResponse::success(
            new CabangResource($cabang),
            'Cabang berhasil dibuat.',
            201
        );
    }

    public function show(Cabang $cabang): JsonResponse
    {
        $this->authorize('view', $cabang);

        return ApiResponse::success(
            new CabangResource($cabang),
            'Detail cabang berhasil dimuat.'
        );
    }

    public function update(Request $request, Cabang $cabang, UpdateCabangAction $action): JsonResponse
    {
        $this->authorize('update', $cabang);

        $data = $request->validate([
            'nama_cabang'    => ['required', 'string', 'max:150', "unique:cabangs,nama_cabang,{$cabang->id_cabang},id_cabang"],
            'inisial_cabang' => ['required', 'string', 'max:10', "unique:cabangs,inisial_cabang,{$cabang->id_cabang},id_cabang"],
            'inisial_segel'  => ['nullable', 'string', 'max:10'],
            'catatan_cabang' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $action->execute(
            $cabang,
            $data,
            $request->user()
        );

        return ApiResponse::success(
            new CabangResource($updated),
            'Cabang berhasil diperbarui.'
        );
    }

    public function setActive(Request $request, Cabang $cabang): JsonResponse
    {
        $this->authorize('update', $cabang);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $cabang->forceFill([
            'is_active'       => (bool) $validated['is_active'],
            'lastupdate_time' => now(),
            'lastupdate_by'   => $request->user()->name,
        ])->save();

        return ApiResponse::success(
            new CabangResource($cabang),
            $cabang->is_active ? 'Cabang berhasil diaktifkan.' : 'Cabang berhasil dinonaktifkan.'
        );
    }
}
