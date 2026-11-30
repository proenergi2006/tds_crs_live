<?php

namespace Database\Seeders;

use App\Models\ApprovalTemplate;
use App\Models\ApprovalTemplateStep;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ApprovalTemplatePoSupplierSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $template = ApprovalTemplate::updateOrCreate(
                ['code' => 'po_supplier'],
                [
                    'name' => 'Persetujuan PO Supplier',
                    'is_active' => true,
                ]
            );

            ApprovalTemplateStep::updateOrCreate(
                [
                    'id_template' => $template->id_template,
                    'step_order' => 1,
                ],
                [
                    'step_name' => 'CEO',
                    'id_role' => 2,
                ]
            );
        });
    }
}
