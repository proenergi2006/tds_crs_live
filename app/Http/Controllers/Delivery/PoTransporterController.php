<?php

namespace App\Http\Controllers\Delivery;

use App\Actions\Delivery\CancelPoTransporterAction;
use App\Actions\Delivery\DeletePoTransporterAction;
use App\Actions\Delivery\GeneratePoTransporterPdfAction;
use App\Actions\Delivery\IssuePoTransporterAction;
use App\Actions\Delivery\UpdatePoTransporterAction;
use App\Actions\Delivery\UpdatePoTransporterDeliveryOrderScheduleAction;
use App\Enums\PoTransporterStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\CancelPoTransporterRequest as CancelRequest;
use App\Http\Requests\Delivery\IssuePoTransporterRequest as IssueRequest;
use App\Http\Requests\Delivery\UpdatePoTransporterDeliveryOrderScheduleRequest as UpdateDeliveryOrderScheduleRequest;
use App\Http\Requests\Delivery\UpdatePoTransporterRequest as UpdateRequest;
use App\Http\Resources\PoTransporterResource;
use App\Http\Resources\PoTransporterWorklistRowResource;
use App\Http\Responses\ApiResponse;
use App\Models\PoTransporter;
use App\Queries\PoTransporterDetailQuery;
use App\Queries\PoTransporterWorklistQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class PoTransporterController extends Controller
{
    public function index(Request $request, PoTransporterWorklistQuery $query): JsonResponse
    {
        $this->authorize('viewAny', PoTransporter::class);

        $validated = $request->validate([
            'tab'            => ['nullable', Rule::in(PoTransporterWorklistQuery::TABS)],
            'status'         => ['nullable', Rule::enum(PoTransporterStatus::class)],
            'transporter_id' => ['nullable', 'integer'],
            'search'         => ['nullable', 'string', 'max:150'],
            'date_from'      => ['nullable', 'date'],
            'date_to'        => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'           => ['nullable', 'integer', 'min:1'],
        ]);

        $includeCandidates = $request->user()->can('manageQueue', PoTransporter::class);

        return ApiResponse::success(
            PoTransporterWorklistRowResource::collection($query->paginate($validated, $includeCandidates)),
            'Daftar PO Transporter berhasil dimuat.',
            meta: ['needs_action_count' => $query->needsActionCount($includeCandidates)]
        );
    }

    public function show(PoTransporter $poTransporter, PoTransporterDetailQuery $query): JsonResponse
    {
        $this->authorize('view', $poTransporter);

        return ApiResponse::success(
            new PoTransporterResource($query->load($poTransporter)),
            'Detail PO Transporter berhasil dimuat.'
        );
    }

    public function pdf(
        Request $request,
        PoTransporter $poTransporter,
        GeneratePoTransporterPdfAction $action
    ): Response {
        $this->authorize('view', $poTransporter);

        $request->validate([
            'with_ppn' => ['nullable', 'boolean'],
        ]);

        return $action->execute($poTransporter, $request->boolean('with_ppn', true));
    }

    public function update(
        UpdateRequest $request,
        PoTransporter $poTransporter,
        UpdatePoTransporterAction $action,
        PoTransporterDetailQuery $query
    ): JsonResponse {
        $updated = $action->execute(
            $poTransporter,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new PoTransporterResource($query->load($updated)),
            'PO Transporter berhasil disimpan.'
        );
    }

    public function updateDeliveryOrderSchedule(
        UpdateDeliveryOrderScheduleRequest $request,
        PoTransporter $poTransporter,
        UpdatePoTransporterDeliveryOrderScheduleAction $action,
        PoTransporterDetailQuery $query
    ): JsonResponse {
        $validated = $request->validated();
        $updated = $action->execute(
            $poTransporter,
            $validated,
            $request->user()
        );
        $count = count($validated['delivery_order_ids']);

        return ApiResponse::success(
            new PoTransporterResource($query->load($updated)),
            "Jadwal {$count} Delivery Order berhasil disimpan."
        );
    }

    public function destroy(
        Request $request,
        PoTransporter $poTransporter,
        DeletePoTransporterAction $action
    ): JsonResponse {
        $this->authorize('delete', $poTransporter);

        $action->execute(
            $poTransporter,
            $request->user()
        );

        return ApiResponse::success(
            null,
            'PO Transporter draft berhasil dihapus.'
        );
    }

    public function issue(
        IssueRequest $request,
        PoTransporter $poTransporter,
        IssuePoTransporterAction $action,
        PoTransporterDetailQuery $query
    ): JsonResponse {
        $issued = $action->execute($poTransporter, $request->user());

        return ApiResponse::success(
            new PoTransporterResource($query->load($issued)),
            'PO Transporter berhasil diterbitkan.'
        );
    }

    public function cancel(
        CancelRequest $request,
        PoTransporter $poTransporter,
        CancelPoTransporterAction $action,
        PoTransporterDetailQuery $query
    ): JsonResponse {
        $cancelled = $action->execute(
            $poTransporter,
            $request->validated('reason'),
            $request->user()
        );

        return ApiResponse::success(
            new PoTransporterResource($query->load($cancelled)),
            'PO Transporter berhasil dibatalkan.'
        );
    }
}
