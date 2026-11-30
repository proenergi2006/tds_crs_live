<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Ukuran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UkuranController extends Controller
{
    public function index(Request $request)
    {
        $q = Ukuran::with('satuan');

        if ($s = $request->query('search')) {
            $q->where('nama_ukuran', 'like', "%{$s}%");
        }

        if ($request->boolean('as_list')) {
            return response()->json($q->get());
        }

        $perPage = $request->query('per_page', 10);
        return response()->json($q->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Ukuran::class);

        $data = $request->validate([
            'nama_ukuran'      => 'required|string',
            'id_satuan'        => 'required|exists:satuans,id_satuan',
        ]);
        $data['created_time'] = now();
        $data['created_by']   = $request->user()->name;
        $ukuran = Ukuran::create($data);
    return response()->json(
        $ukuran->load('satuan'),
        201
    );
    }

    public function update(Request $request, Ukuran $ukuran): JsonResponse
    {
        $this->authorize('update', $ukuran);

        $data = $request->validate([
            'nama_ukuran'      => 'required|string',
            'id_satuan'        => 'required|exists:satuans,id_satuan',
        ]);
        $data['lastupdate_time'] = now();
        $data['lastupdate_by']   = $request->user()->name;
        $ukuran->update($data);
    return response()->json(
        $ukuran->fresh('satuan')
    );
    }

    // NOTE: kategori 6, Model::destroy idempotent, id yang sudah tidak ada tetap 204 (bukan 404)
    public function destroy($id): JsonResponse
    {
        $this->authorize('delete', Ukuran::class);

        Ukuran::destroy($id);
        return response()->json(null, 204);
    }
}
