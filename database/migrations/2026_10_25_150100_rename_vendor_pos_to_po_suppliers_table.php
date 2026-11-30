<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLE_OLD = 'vendor_pos';

    private const TABLE_NEW = 'po_suppliers';

    private const SEQUENCES = [
        'vendor_pos_id_po_seq' => 'po_suppliers_id_seq',
    ];

    private const COLUMNS = [
        'id_po' => 'id',
        'id_vendor' => 'supplier_id',
        'id_terminal' => 'terminal_id',
        'nomor_po' => 'number',
        'tanggal_inven' => 'po_date',
        'terms' => 'payment_term',
        'terms_day' => 'payment_term_days',
        'ppn11' => 'ppn_amount',
        'total_order' => 'total',
        'keterangan' => 'notes',
        'terms_condition' => 'terms_and_conditions',
        'created_time' => 'created_at',
        'lastupdate_time' => 'updated_at',
    ];

    private const CONSTRAINTS = [
        'vendor_pos_pkey' => 'po_suppliers_pkey',
        'vendor_pos_id_po_not_null' => 'po_suppliers_id_not_null',
        'vendor_pos_id_vendor_foreign' => 'po_suppliers_supplier_id_foreign',
        'vendor_pos_id_vendor_not_null' => 'po_suppliers_supplier_id_not_null',
        'vendor_pos_id_terminal_foreign' => 'po_suppliers_terminal_id_foreign',
        'vendor_pos_id_terminal_not_null' => 'po_suppliers_terminal_id_not_null',
        'vendor_pos_nomor_po_not_null' => 'po_suppliers_number_not_null',
        'vendor_pos_tanggal_inven_not_null' => 'po_suppliers_po_date_not_null',
        'vendor_pos_terms_not_null' => 'po_suppliers_payment_term_not_null',
        'vendor_pos_terms_day_not_null' => 'po_suppliers_payment_term_days_not_null',
        'vendor_pos_subtotal_not_null' => 'po_suppliers_subtotal_not_null',
        'vendor_pos_ppn11_not_null' => 'po_suppliers_ppn_amount_not_null',
        'vendor_pos_total_order_not_null' => 'po_suppliers_total_not_null',
        'vendor_pos_kd_tax_not_null' => 'po_suppliers_kd_tax_not_null',
        'vendor_pos_disposisi_po_not_null' => 'po_suppliers_disposisi_po_not_null',
        'vendor_pos_nomor_po_unique' => 'po_suppliers_number_unique',
    ];

    private const INDEXES = [
        'vendor_pos_nomor_po_unique' => 'po_suppliers_number_unique',
    ];

    private const DISPOSITION_STATUS = [
        2 => 'in_approval',
        4 => 'approved',
    ];

    private const APPROVABLE_TYPE = 'App\Models\PoSupplier';

    private const TEMPLATE_CODE = 'po_supplier';

    private const TEMPLATE_NAME = 'Persetujuan PO Supplier';

    private const STEP_NAME = 'CEO';

    private const CEO_ROLE_ID = 2;

    private const APPROVAL_COLUMNS = [
        'cfo_result' => 'smallint NULL',
        'cfo_summary' => 'text NULL',
        'cfo_tgl' => 'timestamp(0) NULL',
        'cfo_signature' => 'varchar(255) NULL',
        'ceo_result' => 'smallint NULL',
        'ceo_summary' => 'text NULL',
        'ceo_tgl' => 'timestamp(0) NULL',
        'ceo_signature' => 'varchar(255) NULL',
        'kd_tax' => 'varchar(255) NOT NULL DEFAULT \'-\'',
    ];

    private const VICA_NAME = 'vica krisdianatha';

    private const VICA_USER_ID = 22;

    public function up(): void
    {
        $this->assertUpPreconditions();

        DB::statement('ALTER TABLE vendor_pos RENAME TO po_suppliers');
        $this->renameColumns(self::COLUMNS);
        $this->renameSequences(self::SEQUENCES);
        $this->renameConstraints(self::CONSTRAINTS);
        $this->renameIndexes(self::INDEXES);

        $this->ensureForeignKey('supplier_id', 'suppliers', 'id');
        $this->ensureTerminalForeignKey();
        DB::statement('ALTER TABLE po_suppliers ALTER COLUMN terminal_id DROP NOT NULL');
        DB::statement('ALTER TABLE po_suppliers ALTER COLUMN number DROP NOT NULL');

        DB::statement('ALTER TABLE po_suppliers ADD COLUMN ppn_rate numeric(5,4) NOT NULL DEFAULT 0.1100');
        DB::statement('ALTER TABLE po_suppliers ALTER COLUMN ppn_rate DROP DEFAULT');

        $this->backfillStatusFromDisposition();
        DB::statement('ALTER TABLE po_suppliers DROP COLUMN disposisi_po');

        $this->convertAuditNamesToUserIds('po_suppliers', 'created_by', 'created_by');
        $this->convertAuditNamesToUserIds('po_suppliers', 'lastupdate_by', 'updated_by');

        if (! $this->constraintExists(self::TABLE_NEW, 'po_suppliers_number_unique')) {
            DB::statement('ALTER TABLE po_suppliers ADD CONSTRAINT po_suppliers_number_unique UNIQUE (number)');
        }

        $this->moveApprovalsToDocumentApprovals();
    }

    public function down(): void
    {
        $this->assertDownPreconditions();

        $this->restoreApprovalsFromDocumentApprovals();

        DB::statement('ALTER TABLE po_suppliers DROP CONSTRAINT IF EXISTS po_suppliers_number_unique');

        $this->restoreAuditNamesFromUserIds('po_suppliers', 'updated_by', 'lastupdate_by');
        $this->restoreAuditNamesFromUserIds('po_suppliers', 'created_by', 'created_by');

        DB::statement('ALTER TABLE po_suppliers ADD COLUMN disposisi_po integer NOT NULL DEFAULT 0');
        DB::statement("UPDATE po_suppliers SET disposisi_po = CASE status WHEN 'approved' THEN 4 WHEN 'in_approval' THEN 2 ELSE 0 END");
        DB::statement('ALTER TABLE po_suppliers DROP COLUMN status');

        DB::statement('ALTER TABLE po_suppliers DROP COLUMN ppn_rate');

        DB::statement('ALTER TABLE po_suppliers ALTER COLUMN terminal_id SET NOT NULL');
        DB::statement('ALTER TABLE po_suppliers ALTER COLUMN number SET NOT NULL');

        $this->renameIndexes(array_flip(self::INDEXES));
        $this->renameConstraints(array_flip(self::CONSTRAINTS));
        $this->renameSequences(array_flip(self::SEQUENCES));
        $this->renameColumns(array_flip(self::COLUMNS));
        DB::statement('ALTER TABLE po_suppliers RENAME TO vendor_pos');
    }

    private function assertUpPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE_OLD)) {
            throw new RuntimeException('Table vendor_pos does not exist.');
        }

        if ($this->tableExists(self::TABLE_NEW)) {
            throw new RuntimeException('Table po_suppliers already exists.');
        }

        foreach (['users', 'suppliers', 'terminals', 'document_approvals', 'document_approval_steps', 'approval_templates', 'approval_template_steps', 'roles'] as $table) {
            if (! $this->tableExists($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }

        foreach (array_merge(array_keys(self::COLUMNS), ['disposisi_po', 'created_by', 'lastupdate_by'], array_keys(self::APPROVAL_COLUMNS)) as $column) {
            if (! $this->columnExists(self::TABLE_OLD, $column)) {
                throw new RuntimeException("Column vendor_pos.{$column} does not exist.");
            }
        }

        $unmapped = DB::select(
            'SELECT id_po, disposisi_po FROM vendor_pos WHERE disposisi_po NOT IN (0, 2, 4) ORDER BY id_po'
        );

        if ($unmapped !== []) {
            $rows = implode(', ', array_map(fn ($row) => "{$row->id_po} ({$row->disposisi_po})", $unmapped));

            throw new RuntimeException("Cannot rename vendor_pos; unmapped disposisi_po on rows: {$rows}");
        }

        if (! $this->constraintExists(self::TABLE_OLD, 'vendor_pos_nomor_po_unique')) {
            $duplicates = DB::select(
                'SELECT nomor_po, COUNT(*) AS total FROM vendor_pos GROUP BY nomor_po HAVING COUNT(*) > 1'
            );

            if ($duplicates !== []) {
                $numbers = implode(', ', array_map(fn ($row) => "{$row->nomor_po} ({$row->total}x)", $duplicates));

                throw new RuntimeException("Cannot enforce unique number on vendor_pos; duplicates: {$numbers}");
            }
        }
    }

    private function assertDownPreconditions(): void
    {
        if (! $this->tableExists(self::TABLE_NEW)) {
            throw new RuntimeException('Table po_suppliers does not exist.');
        }

        if ($this->tableExists(self::TABLE_OLD)) {
            throw new RuntimeException('Table vendor_pos already exists.');
        }

        if ($this->columnExists(self::TABLE_NEW, 'ceo_result')) {
            throw new RuntimeException('Cannot revert supplier PO approvals; approval columns already exist.');
        }

        foreach (['document_approvals', 'document_approval_steps'] as $table) {
            if (! $this->tableExists($table)) {
                throw new RuntimeException("Table {$table} does not exist.");
            }
        }

        $withoutTerminal = DB::selectOne('SELECT COUNT(*) AS total FROM po_suppliers WHERE terminal_id IS NULL');

        if ($withoutTerminal->total > 0) {
            throw new RuntimeException("Cannot revert po_suppliers; {$withoutTerminal->total} rows have no terminal.");
        }

        $withoutNumber = DB::selectOne('SELECT COUNT(*) AS total FROM po_suppliers WHERE number IS NULL');

        if ($withoutNumber->total > 0) {
            throw new RuntimeException("Cannot revert po_suppliers; {$withoutNumber->total} rows have no number.");
        }

        $rejected = DB::selectOne("SELECT COUNT(*) AS total FROM po_suppliers WHERE status = 'rejected'");

        if ($rejected->total > 0) {
            throw new RuntimeException("Cannot revert po_suppliers; {$rejected->total} rows are rejected.");
        }

        $customRate = DB::selectOne('SELECT COUNT(*) AS total FROM po_suppliers WHERE ppn_rate <> 0.1100');

        if ($customRate->total > 0) {
            throw new RuntimeException("Cannot revert po_suppliers; {$customRate->total} rows have a ppn_rate other than 0.1100.");
        }
    }

    private function assertApprovalMovePreconditions(): void
    {
        $unsupported = DB::select(
            "SELECT id, status FROM po_suppliers WHERE status IN ('in_approval', 'rejected') ORDER BY id"
        );

        if ($unsupported !== []) {
            $rows = implode(', ', array_map(fn ($row) => "{$row->id} ({$row->status})", $unsupported));

            throw new RuntimeException("Cannot move supplier PO approvals; unsupported status on rows: {$rows}");
        }

        $missingDate = DB::select("SELECT id FROM po_suppliers WHERE status = 'approved' AND ceo_tgl IS NULL ORDER BY id");

        if ($missingDate !== []) {
            $ids = implode(', ', array_map(fn ($row) => $row->id, $missingDate));

            throw new RuntimeException("Cannot move supplier PO approvals; approved without ceo_tgl on rows: {$ids}");
        }

        $existing = DB::selectOne('SELECT COUNT(*) AS total FROM document_approvals WHERE approvable_type = ?', [self::APPROVABLE_TYPE]);

        if ($existing->total > 0) {
            throw new RuntimeException("Cannot move supplier PO approvals; {$existing->total} approval cycles already exist.");
        }
    }

    private function assertApprovalRevertPreconditions(): void
    {
        $foreign = DB::selectOne(
            'SELECT COUNT(*) AS total FROM document_approvals a WHERE a.approvable_type = ? AND NOT COALESCE(('
            . "a.status = 'approved' AND a.created_at = a.completed_at AND a.updated_at = a.completed_at "
            . 'AND (SELECT COUNT(*) FROM document_approval_steps s WHERE s.id_approval = a.id_approval) = 1 '
            . 'AND EXISTS (SELECT 1 FROM document_approval_steps s WHERE s.id_approval = a.id_approval AND s.step_order = 1 '
            . "AND s.status = \x27approved\x27 AND s.acted_at = a.completed_at AND s.created_at = a.completed_at)"
            . '), false)',
            [self::APPROVABLE_TYPE]
        );

        if ($foreign->total > 0) {
            throw new RuntimeException("Cannot revert supplier PO approvals; {$foreign->total} cycles were not created by the backfill. The approval template is kept.");
        }
    }

    private function moveApprovalsToDocumentApprovals(): void
    {
        $this->assertApprovalMovePreconditions();

        $templateId = $this->ensureTemplate();

        if ($templateId !== null) {
            $this->backfillApprovedCycles($templateId, $this->ensureTemplateStep($templateId));
        }

        DB::statement(
            'ALTER TABLE po_suppliers '
            . 'DROP COLUMN cfo_result, DROP COLUMN cfo_summary, DROP COLUMN cfo_tgl, DROP COLUMN cfo_signature, '
            . 'DROP COLUMN ceo_result, DROP COLUMN ceo_summary, DROP COLUMN ceo_tgl, DROP COLUMN ceo_signature, '
            . 'DROP COLUMN kd_tax'
        );
    }

    private function restoreApprovalsFromDocumentApprovals(): void
    {
        $this->assertApprovalRevertPreconditions();

        $columns = [];

        foreach (self::APPROVAL_COLUMNS as $column => $definition) {
            $columns[] = "ADD COLUMN {$column} {$definition}";
        }

        DB::statement('ALTER TABLE po_suppliers ' . implode(', ', $columns));
        DB::statement('ALTER TABLE po_suppliers ALTER COLUMN kd_tax DROP DEFAULT');
        DB::statement("COMMENT ON COLUMN po_suppliers.cfo_result IS '1=approve,2=reject'");
        DB::statement("COMMENT ON COLUMN po_suppliers.ceo_result IS '1=approve,2=reject'");

        DB::update(
            'UPDATE po_suppliers p SET ceo_result = 1, ceo_tgl = s.acted_at, ceo_summary = s.decision_note '
            . 'FROM document_approvals a JOIN document_approval_steps s ON s.id_approval = a.id_approval '
            . 'WHERE a.approvable_type = ? AND a.approvable_id = p.id',
            [self::APPROVABLE_TYPE]
        );

        DB::delete(
            'DELETE FROM document_approval_steps WHERE id_approval IN (SELECT id_approval FROM document_approvals WHERE approvable_type = ?)',
            [self::APPROVABLE_TYPE]
        );
        DB::delete('DELETE FROM document_approvals WHERE approvable_type = ?', [self::APPROVABLE_TYPE]);
    }

    private function ensureTemplate(): ?int
    {
        $hasRole = DB::table('roles')->where('id', self::CEO_ROLE_ID)->exists();
        $hasApproved = DB::table('po_suppliers')->where('status', 'approved')->exists();

        if (! $hasRole && ! $hasApproved) {
            return null;
        }

        if (! $hasRole) {
            throw new RuntimeException('Cannot move supplier PO approvals; role ' . self::CEO_ROLE_ID . ' does not exist.');
        }

        $existing = DB::table('approval_templates')->where('code', self::TEMPLATE_CODE)->value('id_template');

        if ($existing !== null) {
            return (int) $existing;
        }

        return (int) DB::table('approval_templates')->insertGetId([
            'code' => self::TEMPLATE_CODE,
            'name' => self::TEMPLATE_NAME,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_template');
    }

    private function ensureTemplateStep(int $templateId): int
    {
        $existing = DB::table('approval_template_steps')
            ->where('id_template', $templateId)
            ->where('step_order', 1)
            ->value('id_step');

        if ($existing !== null) {
            return (int) $existing;
        }

        return (int) DB::table('approval_template_steps')->insertGetId([
            'id_template' => $templateId,
            'step_order' => 1,
            'step_name' => self::STEP_NAME,
            'id_role' => self::CEO_ROLE_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_step');
    }

    private function backfillApprovedCycles(int $templateId, int $templateStepId): void
    {
        $orders = DB::select(
            "SELECT id, LEAST(po_date::timestamp, ceo_tgl) AS started_at, ceo_tgl, ceo_summary, "
            . "CASE WHEN updated_at = ceo_tgl THEN updated_by END AS actor_id "
            . "FROM po_suppliers WHERE status = 'approved' ORDER BY id"
        );

        foreach ($orders as $order) {
            $approvalId = DB::table('document_approvals')->insertGetId([
                'id_template' => $templateId,
                'approvable_type' => self::APPROVABLE_TYPE,
                'approvable_id' => $order->id,
                'status' => 'approved',
                'current_step_order' => 1,
                'started_at' => $order->started_at,
                'completed_at' => $order->ceo_tgl,
                'created_at' => $order->ceo_tgl,
                'updated_at' => $order->ceo_tgl,
            ], 'id_approval');

            DB::table('document_approval_steps')->insert([
                'id_approval' => $approvalId,
                'id_template_step' => $templateStepId,
                'step_order' => 1,
                'id_role' => self::CEO_ROLE_ID,
                'status' => 'approved',
                'actor_id' => $order->actor_id,
                'acted_at' => $order->ceo_tgl,
                'decision_note' => $order->ceo_summary,
                'created_at' => $order->ceo_tgl,
                'updated_at' => $order->ceo_tgl,
            ]);
        }
    }

    private function backfillStatusFromDisposition(): void
    {
        DB::statement('ALTER TABLE po_suppliers ADD COLUMN status varchar(255) NULL');

        foreach (self::DISPOSITION_STATUS as $disposition => $status) {
            DB::update('UPDATE po_suppliers SET status = ? WHERE disposisi_po = ?', [$status, $disposition]);
        }

        DB::statement(
            "UPDATE po_suppliers SET status = CASE WHEN ceo_result = 2 OR cfo_result = 2 THEN 'rejected' ELSE 'draft' END WHERE disposisi_po = 0"
        );

        DB::statement('ALTER TABLE po_suppliers ALTER COLUMN status SET NOT NULL');
    }

    private function ensureForeignKey(string $column, string $referencedTable, string $referencedColumn): void
    {
        $constraint = "po_suppliers_{$column}_foreign";

        if ($this->constraintExists(self::TABLE_NEW, $constraint)) {
            return;
        }

        $orphans = DB::selectOne(
            "SELECT COUNT(*) AS total FROM po_suppliers p WHERE NOT EXISTS (SELECT 1 FROM {$referencedTable} r WHERE r.{$referencedColumn} = p.{$column})"
        );

        if ($orphans->total > 0) {
            throw new RuntimeException("Cannot add {$constraint}; {$orphans->total} orphan rows.");
        }

        DB::statement(
            "ALTER TABLE po_suppliers ADD CONSTRAINT {$constraint} FOREIGN KEY ({$column}) REFERENCES {$referencedTable}({$referencedColumn}) ON DELETE RESTRICT"
        );
    }

    private function ensureTerminalForeignKey(): void
    {
        $constraintName = 'po_suppliers_terminal_id_foreign';

        $constraint = DB::selectOne(
            'SELECT confdeltype FROM pg_constraint WHERE conrelid = to_regclass(?) AND conname = ?',
            [self::TABLE_NEW, $constraintName]
        );

        if ($constraint !== null && $constraint->confdeltype === 'r') {
            return;
        }

        $orphans = DB::selectOne(
            'SELECT COUNT(*) AS total FROM po_suppliers p WHERE p.terminal_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM terminals t WHERE t.id_terminal = p.terminal_id)'
        );

        if ($orphans->total > 0) {
            throw new RuntimeException("Cannot add {$constraintName}; {$orphans->total} orphan rows.");
        }

        DB::statement("ALTER TABLE po_suppliers DROP CONSTRAINT IF EXISTS {$constraintName}");
        DB::statement(
            "ALTER TABLE po_suppliers ADD CONSTRAINT {$constraintName} FOREIGN KEY (terminal_id) REFERENCES terminals(id_terminal) ON DELETE RESTRICT"
        );
    }

    private function convertAuditNamesToUserIds(string $table, string $fromColumn, string $toColumn): void
    {
        $tmp = "{$toColumn}_tmp";

        $vicaRows = DB::selectOne(
            "SELECT COUNT(*) AS total FROM {$table} WHERE lower(trim({$fromColumn})) = ?",
            [self::VICA_NAME]
        );

        if ($vicaRows->total > 0 && DB::table('users')->where('id', self::VICA_USER_ID)->doesntExist()) {
            throw new RuntimeException('Cannot map audit names; user ' . self::VICA_USER_ID . ' does not exist.');
        }

        DB::statement("ALTER TABLE {$table} ADD COLUMN {$tmp} bigint NULL");

        DB::update(
            "UPDATE {$table} t SET {$tmp} = CASE "
            . "WHEN lower(trim(t.{$fromColumn})) = ? THEN ? "
            . "ELSE (SELECT CASE WHEN COUNT(*) = 1 THEN MIN(u.id) END FROM users u WHERE lower(trim(u.name)) = lower(trim(t.{$fromColumn}))) "
            . "END WHERE t.{$fromColumn} IS NOT NULL",
            [self::VICA_NAME, self::VICA_USER_ID]
        );

        DB::statement("ALTER TABLE {$table} DROP COLUMN {$fromColumn}");
        DB::statement("ALTER TABLE {$table} RENAME COLUMN {$tmp} TO {$toColumn}");
        DB::statement(
            "ALTER TABLE {$table} ADD CONSTRAINT {$table}_{$toColumn}_foreign FOREIGN KEY ({$toColumn}) REFERENCES users(id) ON DELETE SET NULL"
        );
    }

    private function restoreAuditNamesFromUserIds(string $table, string $fromColumn, string $toColumn): void
    {
        $tmp = "{$toColumn}_tmp";

        DB::statement("ALTER TABLE {$table} ADD COLUMN {$tmp} varchar(255) NULL");
        DB::statement("UPDATE {$table} t SET {$tmp} = u.name FROM users u WHERE u.id = t.{$fromColumn}");
        DB::statement("ALTER TABLE {$table} DROP COLUMN {$fromColumn}");
        DB::statement("ALTER TABLE {$table} RENAME COLUMN {$tmp} TO {$toColumn}");
    }

    private function renameColumns(array $map): void
    {
        $table = $this->currentTable();

        foreach ($map as $from => $to) {
            DB::statement("ALTER TABLE {$table} RENAME COLUMN {$from} TO {$to}");
        }
    }

    private function renameSequences(array $map): void
    {
        foreach ($map as $from => $to) {
            if ($this->sequenceExists($from)) {
                DB::statement("ALTER SEQUENCE {$from} RENAME TO {$to}");
            }
        }
    }

    private function renameConstraints(array $map): void
    {
        $table = $this->currentTable();

        foreach ($map as $from => $to) {
            if ($this->constraintExists($table, $from)) {
                DB::statement("ALTER TABLE {$table} RENAME CONSTRAINT {$from} TO {$to}");
            }
        }
    }

    private function renameIndexes(array $map): void
    {
        foreach ($map as $from => $to) {
            if ($this->indexExists($from)) {
                DB::statement("ALTER INDEX {$from} RENAME TO {$to}");
            }
        }
    }

    private function currentTable(): string
    {
        return $this->tableExists(self::TABLE_NEW) ? self::TABLE_NEW : self::TABLE_OLD;
    }

    private function tableExists(string $table): bool
    {
        return DB::selectOne(
            "SELECT 1 AS found FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE n.nspname = current_schema() AND c.relname = ? AND c.relkind = 'r'",
            [$table]
        ) !== null;
    }

    private function sequenceExists(string $sequence): bool
    {
        return DB::selectOne(
            "SELECT 1 AS found FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE n.nspname = current_schema() AND c.relname = ? AND c.relkind = 'S'",
            [$sequence]
        ) !== null;
    }

    private function columnExists(string $table, string $column): bool
    {
        return DB::selectOne(
            'SELECT 1 AS found FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?',
            [$table, $column]
        ) !== null;
    }

    private function constraintExists(string $table, string $constraint): bool
    {
        return DB::selectOne(
            'SELECT 1 AS found FROM pg_constraint WHERE conrelid = to_regclass(?) AND conname = ?',
            [$table, $constraint]
        ) !== null;
    }

    private function indexExists(string $index): bool
    {
        return DB::selectOne(
            'SELECT 1 AS found FROM pg_indexes WHERE schemaname = current_schema() AND indexname = ?',
            [$index]
        ) !== null;
    }
};
