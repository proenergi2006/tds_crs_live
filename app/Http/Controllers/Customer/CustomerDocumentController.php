<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\Traits\GuardsCustomerEditLock;
use App\Http\Requests\Customer\StoreCustomerDocumentRequest;
use App\Http\Requests\Customer\UpdateCustomerDocumentRequest;
use App\Models\Customer;
use App\Models\CustomerDocument;
use App\Models\CustomerDocumentType;
use App\Services\CustomerFileNamingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CustomerDocumentController extends Controller
{
    use GuardsCustomerEditLock;

    public function index(Request $request, Customer $customer)
    {
        $user = $request->user();

        $allowed = $user->can('customer.viewAny')
            || ($user->can('customer.viewOwn') && $customer->id_user === $user->id);

        if (!$allowed) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $query = $customer->documents()->with(['documentType', 'uploadedBy']);

        if ($request->filled('id_lcr')) {
            $query->where('id_lcr', $request->integer('id_lcr'));
        }

        $documents = $query->orderByDesc('uploaded_at')->get();

        return response()->json(
            $documents->map(fn (CustomerDocument $document) => $this->formatDocument($document))->values()
        );
    }

    public function store(StoreCustomerDocumentRequest $request, Customer $customer)
    {
        $user = $request->user();

        $allowed = $user->can('customer.manage')
            && ($customer->id_user === $user->id || $user->can('customer.viewAny'));

        if (!$allowed) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($response = $this->blockIfCustomerEditLocked($customer)) {
            return $response;
        }

        $data = $request->validated();
        $file = $request->file('file');

        if (!empty($data['id_document_type'])) {
            $documentType = CustomerDocumentType::findOrFail($data['id_document_type']);

            [$folder, $fileName] = CustomerFileNamingService::build(
                $customer,
                $documentType,
                $data['notes'] ?? null,
                $file->getClientOriginalExtension(),
            );
            $path = Storage::disk('public')->putFile($folder, $file);

            $document = CustomerDocument::create([
                'id_customer'      => $customer->id_customer,
                'id_document_type' => $data['id_document_type'],
                'document_number'  => $data['document_number'] ?? null,
                'id_lcr'           => $data['id_lcr'] ?? null,
                'notes'            => $data['notes'] ?? null,
                'file_path'        => $path,
                'file_name'        => $fileName,
                'uploaded_at'      => now(),
                'uploaded_by'      => $user->id,
            ]);
        } else {
            [$folder, $fileName] = CustomerFileNamingService::buildFreeForm(
                $customer,
                $data['document_name'],
                $file->getClientOriginalExtension(),
            );
            $path = Storage::disk('public')->putFile($folder, $file);

            $document = CustomerDocument::create([
                'id_customer'      => $customer->id_customer,
                'id_document_type' => null,
                'document_name'    => $data['document_name'],
                'notes'            => $data['notes'] ?? null,
                'file_path'        => $path,
                'file_name'        => $fileName,
                'uploaded_at'      => now(),
                'uploaded_by'      => $user->id,
            ]);
        }

        $document->load(['documentType', 'uploadedBy']);

        return response()->json($this->formatDocument($document), 201);
    }

    public function update(UpdateCustomerDocumentRequest $request, Customer $customer, CustomerDocument $document)
    {
        $user = $request->user();

        $allowed = $user->can('customer.manage')
            && ($customer->id_user === $user->id || $user->can('customer.viewAny'));

        if (!$allowed) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($document->id_customer !== $customer->id_customer) {
            return response()->json(['message' => 'Dokumen tidak ditemukan untuk customer ini.'], 404);
        }

        if ($response = $this->blockIfCustomerEditLocked($customer)) {
            return $response;
        }

        $data = $request->validated();
        $document->update($data);

        return response()->json($this->formatDocument($document->fresh(['documentType', 'uploadedBy'])));
    }

    public function destroy(Request $request, Customer $customer, CustomerDocument $document)
    {
        $user = $request->user();

        $allowed = $user->can('customer.manage')
            && ($customer->id_user === $user->id || $user->can('customer.viewAny'));

        if (!$allowed) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($document->id_customer !== $customer->id_customer) {
            return response()->json(['message' => 'Dokumen tidak ditemukan untuk customer ini.'], 404);
        }

        if ($response = $this->blockIfCustomerEditLocked($customer)) {
            return $response;
        }

        $document->deleteFileIfUnreferenced();
        $document->delete();

        return response()->json(null, 204);
    }

    private function formatDocument(CustomerDocument $document): array
    {
        return [
            'id'               => $document->id_document,
            'id_customer'      => $document->id_customer,
            'id_document_type' => $document->id_document_type,
            'document_type'    => $document->documentType ? [
                'id'   => $document->documentType->id_document_type,
                'code' => $document->documentType->code,
                'name' => $document->documentType->name,
            ] : null,
            'document_name'    => $document->document_name,
            'document_number'  => $document->document_number,
            'id_lcr'           => $document->id_lcr,
            'notes'            => $document->notes,
            'file_name'        => $document->file_name,
            'file_path'        => $document->file_path,
            'url'              => $document->file_path ? Storage::disk('public')->url($document->file_path) : null,
            'file_exists'      => $document->fileExists(),
            'uploaded_at'      => optional($document->uploaded_at)->toISOString(),
            'uploaded_by'      => $document->uploadedBy ? [
                'id'   => $document->uploadedBy->id,
                'name' => $document->uploadedBy->name,
            ] : null,
        ];
    }
}
