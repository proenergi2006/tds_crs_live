<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    private array $permissions = [
        [
            'name'        => 'admin.users.manage',
            'module'      => 'admin',
            'description' => 'Kelola user dan role (Access Control)',
            'roles'       => [1],
        ],
        [
            'name'        => 'admin.monitoring.view',
            'module'      => 'admin',
            'description' => 'Lihat application logs (Monitoring)',
            'roles'       => [1],
        ],
        [
            'name'        => 'admin.users.impersonate',
            'module'      => 'admin',
            'description' => 'Impersonate user lain untuk keperluan debug (masuk sebagai user tsb)',
            'roles'       => [1],
        ],
        [
            'name'        => 'admin.activity-log.view',
            'module'      => 'admin',
            'description' => 'Lihat Activity Log (audit trail)',
            'roles'       => [1],
        ],
        [
            'name'        => 'admin.document-sequence.view',
            'module'      => 'admin',
            'description' => 'Lihat Penomoran Dokumen (Monitoring)',
            'roles'       => [1],
        ],

        [
            'name'        => 'master-data.view',
            'module'      => 'master-data',
            'description' => 'Lihat master data (Produk, Satuan, Ukuran, Jenis, Supplier, Terminal)',
            'roles'       => [2, 5],
        ],
        [
            'name'        => 'master-data.cabang.manage',
            'module'      => 'master-data',
            'description' => 'Kelola data cabang',
            'roles'       => [2],
        ],
        [
            'name'        => 'master-data.address.view',
            'module'      => 'master-data',
            'description' => 'Lihat halaman Master Address (province/regency/district/village BPS)',
            'roles'       => [1],
        ],
        [
            'name'        => 'master-data.manage',
            'module'      => 'master-data',
            'description' => 'Tambah, ubah, hapus master data (Satuan, Ukuran, Produk, Jenis Produk, Terminal, Supplier)',
            'roles'       => [2, 5],
        ],
        [
            'name'        => 'approval-template.manage',
            'module'      => 'approval-template',
            'description' => 'Kelola master data approval template/step',
            'roles'       => [1],
        ],
        [
            'name'        => 'master-data.customer-document-type.manage',
            'module'      => 'master-data',
            'description' => 'Kelola master jenis dokumen customer (NIB, NPWP, Sertifikat, dst)',
            'roles'       => [1],
        ],

        [
            'name'        => 'price-period.view',
            'module'      => 'price-period',
            'description' => 'Lihat periode & harga produk (sekaligus gate akses halaman)',
            'roles'       => [2, 5],
        ],
        [
            'name'        => 'price-period.consume',
            'module'      => 'price-period',
            'description' => 'Baca periode & harga jual aktif untuk form Penawaran (Marketing/KAE) — tanpa akses halaman periode harga & tanpa kolom biaya/margin',
            'roles'       => [4, 12, 13, 14],
        ],
        [
            'name'        => 'price-period.manage',
            'module'      => 'price-period',
            'description' => 'Tambah, ubah, hapus periode harga (Procurement)',
            'roles'       => [5],
        ],
        [
            'name'        => 'product-price.manage',
            'module'      => 'product-price',
            'description' => 'Tambah/hapus baris harga produk & isi kolom COGS ke dalam periode (Procurement)',
            'roles'       => [5],
        ],
        [
            'name'        => 'product-price.verify',
            'module'      => 'product-price',
            'description' => 'Isi margin, price list, dan harga tier/approval (BM/OM/CEO) sebagai verifikator harga (CEO)',
            'roles'       => [2],
        ],
        [
            'name'        => 'product-price.manage-transport-margin',
            'module'      => 'product-price',
            'description' => 'Lihat baris harga franco dan isi Margin Transport (Logistic HO)',
            'roles'       => [7],
        ],

        [
            'name'        => 'po-supplier.manage',
            'module'      => 'po-supplier',
            'description' => 'Buat, edit, lihat, dan terima PO Supplier',
            'roles'       => [5],
        ],
        [
            'name'        => 'po-supplier.approve',
            'module'      => 'po-supplier',
            'description' => 'Setujui/tolak PO Supplier (CEO)',
            'roles'       => [2],
        ],
        [
            'name'        => 'good-receipt.manage',
            'module'      => 'good-receipt',
            'description' => 'Kelola Good Receipt (penerimaan barang)',
            'roles'       => [5],
        ],
        [
            'name'        => 'inventory.view',
            'module'      => 'inventory',
            'description' => 'Lihat stock inventory',
            'roles'       => [2, 5],
        ],
        [
            'name'        => 'stock-allocation.manage',
            'module'      => 'stock-allocation',
            'description' => 'Kelola Stock Allocation (Procurement)',
            'roles'       => [5],
        ],
        [
            'name'        => 'stock-allocation.view',
            'module'      => 'stock-allocation',
            'description' => 'Lihat Stock Allocation (Procurement)',
            'roles'       => [5],
        ],

        [
            'name'        => 'customer.viewOwn',
            'module'      => 'customer',
            'description' => 'Lihat customer milik sendiri (Marketing/Key Account)',
            'roles'       => [4, 12, 13, 14],
        ],
        [
            'name'        => 'customer.viewAny',
            'module'      => 'customer',
            'description' => 'Lihat semua customer lintas-marketing (Administrator/Admin Finance/BM/OM, CEO merangkap OM)',
            'roles'       => [1, 9, 8, 10, 2],
        ],
        [
            'name'        => 'customer.manage',
            'module'      => 'customer',
            'description' => 'Tambah, edit, hapus customer',
            'roles'       => [4, 12, 13, 14],
        ],
        [
            'name'        => 'verification.customer',
            'module'      => 'verification',
            'description' => 'Akses modul verifikasi customer (BM & Admin Finance)',
            'roles'       => [8, 9],
        ],
        [
            'name'        => 'admin.customer-migration.manage',
            'module'      => 'admin',
            'description' => 'Migrasi kepemilikan customer antar-marketing',
            'roles'       => [1],
        ],

        [
            'name'        => 'quotation.viewOwn',
            'module'      => 'quotation',
            'description' => 'Lihat penawaran milik sendiri (Marketing/Key Account) — juga jadi gate akses menu/route Quotation, sehingga role dengan quotation.viewAny (mis. Admin Finance) turut ditambahkan di sini',
            'roles'       => [4, 12, 9],
        ],
        [
            'name'        => 'quotation.viewAny',
            'module'      => 'quotation',
            'description' => 'Lihat semua penawaran lintas-marketing (Administrator/Admin Finance/CEO)',
            'roles'       => [1, 9, 2],
        ],
        [
            'name'        => 'quotation.view-cost',
            'module'      => 'quotation',
            'description' => 'Lihat COGS dan margin penawaran (Administrator/CEO)',
            'roles'       => [1, 2],
        ],
        [
            'name'        => 'po-customer.viewAny',
            'module'      => 'po-customer',
            'description' => 'Lihat PO Customer lintas-marketing sebagai referensi (Administrator/Admin Finance/CEO/BM/OM)',
            'roles'       => [1, 2, 8, 9, 10, 17],
        ],
        [
            'name'        => 'po-customer.proenergi.viewAny',
            'module'      => 'po-customer',
            'description' => 'Lihat PO Customer Proenergi lintas-marketing sebagai referensi (Administrator/Admin Finance/CEO/BM/OM Proenergi)',
            'roles'       => [1, 2, 9, 15, 16],
        ],
        [
            'name'        => 'quotation.manage',
            'module'      => 'quotation',
            'description' => 'Tambah, edit, hapus penawaran',
            'roles'       => [4, 12],
        ],
        [
            'name'        => 'quotation.verify',
            'module'      => 'quotation',
            'description' => 'Verifikasi Quotation TDS (BM, BM Polimer, OM, CEO; tahap ditentukan role pada step)',
            'roles'       => [8, 10, 17, 2],
        ],

        [
            'name'        => 'quotation.proenergi.viewOwn',
            'module'      => 'quotation',
            'description' => 'Lihat penawaran Proenergi milik sendiri (Marketing/KAE Proenergi)',
            'roles'       => [13, 14],
        ],
        [
            'name'        => 'quotation.proenergi.viewAny',
            'module'      => 'quotation',
            'description' => 'Lihat semua penawaran Proenergi lintas-marketing (Administrator/Admin Finance/CEO)',
            'roles'       => [1, 9, 2],
        ],
        [
            'name'        => 'quotation.proenergi.manage',
            'module'      => 'quotation',
            'description' => 'Kelola Penawaran Proenergi',
            'roles'       => [13, 14],
        ],
        [
            'name'        => 'quotation.proenergi.verify',
            'module'      => 'quotation',
            'description' => 'Verifikasi Quotation Proenergi (BM, OM, CEO; tahap ditentukan role pada step)',
            'roles'       => [15, 16, 2],
        ],

        [
            'name'        => 'sales-confirmation.manage',
            'module'      => 'sales-confirmation',
            'description' => 'Kelola Sales Confirmation dan Review Data Customer (Admin Finance & Branch Manager)',
            'roles'       => [8, 9],
        ],
        [
            'name'        => 'ar-aging.manage',
            'module'      => 'sales-confirmation',
            'description' => 'Lihat dan perbarui AR Aging customer (Admin Finance)',
            'roles'       => [9],
        ],
        [
            'name'        => 'invoice.view',
            'module'      => 'invoice',
            'description' => 'Lihat invoice, kelompok invoice, dan pembayarannya (Admin Finance, CEO, BM)',
            'roles'       => [9, 2, 8],
        ],
        [
            'name'        => 'invoice.manage',
            'module'      => 'invoice',
            'description' => 'Terbitkan dan batalkan invoice, catat dan batalkan pembayaran invoice (Admin Finance)',
            'roles'       => [9],
        ],
        [
            'name'        => 'sales-confirmation.view',
            'module'      => 'sales-confirmation',
            'description' => 'Lihat daftar & detail Sales Confirmation tanpa aksi (CEO)',
            'roles'       => [2],
        ],
        [
            'name'        => 'sales-confirmation.approve',
            'module'      => 'sales-confirmation',
            'description' => 'Setujui/tolak Sales Confirmation sebagai Branch Manager sesuai brand/produk penawaran',
            'roles'       => [8, 15, 17],
        ],
        [
            'name'        => 'po-customer-closure.approve',
            'module'      => 'po-customer-closure',
            'description' => 'Setujui/tolak penutupan sisa PO Customer sebagai Branch Manager sesuai business unit',
            'roles'       => [8, 15, 17],
        ],

        [
            'name'        => 'logistik.lcr.verify',
            'module'      => 'logistik',
            'description' => 'Verifikasi LCR (Logistik cabang)',
            'roles'       => [6, 7],
        ],
        [
            'name'        => 'logistik.master.manage',
            'module'      => 'logistik',
            'description' => 'Kelola master logistik: Transportir, Personnel, Volume, Wilayah Angkut, Kapal, Truck, OA',
            'roles'       => [7],
        ],
        [
            'name'        => 'logistik.transport-tariff.view',
            'module'      => 'logistik',
            'description' => 'Lihat daftar Transport Tariff tanpa aksi (CEO)',
            'roles'       => [2],
        ],
        [
            'name'        => 'logistik.master.consume',
            'module'      => 'logistik',
            'description' => 'Baca master logistik untuk form Penawaran (Marketing/KAE): daftar Transporter, Transport Area, Volume & lookup tarif — tanpa CRUD & tanpa dokumen',
            'roles'       => [4, 6, 12, 13, 14],
        ],
        [
            'name'        => 'logistik.delivery-plan.view',
            'module'      => 'logistik',
            'description' => 'Lihat antrian dan detail Delivery Plan (Logistik HO)',
            'roles'       => [7],
        ],
        [
            'name'        => 'po-transporter.view',
            'module'      => 'po-transporter',
            'description' => 'Lihat PO Transporter (Logistic HO)',
            'roles'       => [7],
        ],
        [
            'name'        => 'po-transporter.manage',
            'module'      => 'po-transporter',
            'description' => 'Buat, ubah, dan terbitkan PO Transporter (Logistic HO)',
            'roles'       => [7],
        ],
        [
            'name'        => 'dispatch.manage',
            'module'      => 'dispatch',
            'description' => 'Kelola Dispatch trip: muat dan berangkatkan armada (Logistic HO)',
            'roles'       => [7],
        ],
        [
            'name'        => 'proof-of-delivery.manage',
            'module'      => 'proof-of-delivery',
            'description' => 'Input dan verifikasi BAST / Proof of Delivery (Logistic HO)',
            'roles'       => [7],
        ],

        [
            'name'        => 'dashboard.view-ceo',
            'module'      => 'dashboard',
            'description' => 'Akses dashboard ringkasan CEO',
            'roles'       => [2],
        ],
        [
            'name'        => 'dashboard.view-om',
            'module'      => 'dashboard',
            'description' => 'Akses dashboard ringkasan Operation Manager',
            'roles'       => [10],
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->renameLegacyPermissionNames();

            $keptIds = [];

            foreach ($this->permissions as $perm) {
                $permissionId = $this->upsertPermission($perm);
                $keptIds[] = $permissionId;

                $this->syncRoles($permissionId, $perm['roles']);
            }

            $this->deleteUnlistedPermissions($keptIds);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function upsertPermission(array $perm): int
    {
        $now = now();

        $permissionId = DB::table('permissions')
            ->where('name', $perm['name'])
            ->where('guard_name', 'web')
            ->value('id');

        if ($permissionId) {
            DB::table('permissions')->where('id', $permissionId)->update([
                'module'      => $perm['module'],
                'description' => $perm['description'],
                'updated_at'  => $now,
            ]);

            return (int) $permissionId;
        }

        return (int) DB::table('permissions')->insertGetId([
            'name'        => $perm['name'],
            'guard_name'  => 'web',
            'module'      => $perm['module'],
            'description' => $perm['description'],
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
    }

    private function syncRoles(int $permissionId, array $roleIds): void
    {
        DB::table('role_has_permissions')
            ->where('permission_id', $permissionId)
            ->whereNotIn('role_id', $roleIds)
            ->delete();

        foreach ($roleIds as $roleId) {
            DB::table('role_has_permissions')->updateOrInsert(
                ['permission_id' => $permissionId, 'role_id' => $roleId],
                []
            );
        }
    }

    private function deleteUnlistedPermissions(array $keptIds): void
    {
        $staleIds = DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereNotIn('id', $keptIds)
            ->pluck('id');

        if ($staleIds->isEmpty()) {
            return;
        }

        DB::table('role_has_permissions')->whereIn('permission_id', $staleIds)->delete();
        DB::table('permissions')->whereIn('id', $staleIds)->delete();
    }

    private function renameLegacyPermissionNames(): void
    {
        $renames = [
            'verification.quotation'        => 'quotation.verify',
            'harga-produk.view'             => 'price-period.view',
            'harga-produk.manage'           => 'product-price.manage',
            'harga-produk.set-cogs'         => 'product-price.set-cogs',
            'harga-produk.set-price-list'   => 'product-price.verify',
            'product-price.view'            => 'price-period.view',
            'product-price.set-price-list'  => 'product-price.verify',
            'delivery-request.manage'       => 'stock-allocation.manage',
            'delivery-request.view'         => 'stock-allocation.view',
            'transporter-po.view'           => 'po-transporter.view',
            'transporter-po.manage'         => 'po-transporter.manage',
        ];

        foreach ($renames as $from => $to) {
            DB::table('permissions')
                ->where('name', $from)
                ->where('guard_name', 'web')
                ->update(['name' => $to, 'updated_at' => now()]);
        }
    }
}
