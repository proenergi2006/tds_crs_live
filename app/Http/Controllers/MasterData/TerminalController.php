<?php

namespace App\Http\Controllers\MasterData;

use App\Actions\Terminal\DeleteTerminalAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreTerminalRequest as StoreRequest;
use App\Http\Requests\MasterData\UpdateTerminalRequest as UpdateRequest;
use App\Http\Resources\TerminalOptionResource;
use App\Http\Resources\TerminalResource;
use App\Http\Responses\ApiResponse;
use App\Models\Terminal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TerminalController extends Controller
{
    private const CABANG_RELATION = 'cabang:id_cabang,nama_cabang';

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'search'    => ['nullable', 'string', 'max:100'],
            'id_cabang' => ['nullable', 'integer'],
        ]);

        $asList = $request->boolean('as_list');

        $this->authorize($asList ? 'viewOptions' : 'viewAny', Terminal::class);

        if ($asList) {
            return ApiResponse::success(
                TerminalOptionResource::collection(
                    $this->applyFilters(Terminal::query(), $validated)
                        ->orderBy('nama_terminal')
                        ->orderBy('id_terminal')
                        ->get()
                ),
                'Daftar pilihan terminal berhasil dimuat.'
            );
        }

        $query = $this->applyFilters(
            Terminal::query()->with(self::CABANG_RELATION),
            $validated
        )->orderBy('nama_terminal')->orderBy('id_terminal');

        return ApiResponse::success(
            TerminalResource::collection($query->paginate($validated['per_page'] ?? 10)),
            'Daftar terminal berhasil dimuat.'
        );
    }

    public function store(StoreRequest $request): JsonResponse
    {
        $terminal = Terminal::create([
            ...$request->validated(),
            'created_time' => now(),
            'created_by'   => $request->user()->name,
        ]);

        return ApiResponse::success(
            new TerminalResource($terminal->load(self::CABANG_RELATION)),
            'Terminal berhasil dibuat.',
            201
        );
    }

    public function show(Terminal $terminal): JsonResponse
    {
        $this->authorize('view', $terminal);

        return ApiResponse::success(
            new TerminalResource($terminal->load(self::CABANG_RELATION)),
            'Detail terminal berhasil dimuat.'
        );
    }

    public function update(UpdateRequest $request, Terminal $terminal): JsonResponse
    {
        $terminal->update([
            ...$request->validated(),
            'lastupdate_time' => now(),
            'lastupdate_by'   => $request->user()->name,
        ]);

        return ApiResponse::success(
            new TerminalResource($terminal->load(self::CABANG_RELATION)),
            'Terminal berhasil diperbarui.'
        );
    }

    public function destroy(Terminal $terminal, DeleteTerminalAction $action): JsonResponse
    {
        $this->authorize('delete', $terminal);

        $action->execute($terminal);

        return ApiResponse::success(
            null,
            'Terminal berhasil dihapus.'
        );
    }

    private function applyFilters(Builder $query, array $validated): Builder
    {
        if (! empty($validated['search'])) {
            $term = $validated['search'];

            $query->where(function ($w) use ($term) {
                $w->where('nama_terminal', 'ilike', "%{$term}%")
                    ->orWhere('inisial', 'ilike', "%{$term}%");
            });
        }

        if (! empty($validated['id_cabang'])) {
            $query->where('id_cabang', $validated['id_cabang']);
        }

        return $query;
    }
}
