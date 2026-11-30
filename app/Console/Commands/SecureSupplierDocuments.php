<?php

namespace App\Console\Commands;

use App\Models\Supplier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SecureSupplierDocuments extends Command
{
    private const ORPHAN_DIRECTORIES = ['vendors', 'suppliers'];

    protected $signature = 'suppliers:secure-documents
        {--dry-run : Hanya laporkan, tanpa memindahkan berkas}
        {--purge-orphans : Hapus berkas di disk public yang tidak dirujuk supplier mana pun}';

    protected $description = 'Memindahkan dokumen supplier dari disk public ke disk privat';

    private array $totals = [];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->totals = array_fill_keys(['dipindah', 'dilewati', 'berubah', 'gagal', 'hilang', 'yatim'], 0);

        Supplier::query()->orderBy('id')->each(fn (Supplier $supplier) => $this->secure($supplier, $dryRun));

        $this->reportOrphans($dryRun);

        $this->info(sprintf(
            '%s: dipindah %d, dilewati %d, berubah %d, gagal %d, hilang %d, yatim %d.',
            $dryRun ? 'Dry-run' : 'Selesai',
            ...array_values($this->totals)
        ));

        return $this->totals['hilang'] > 0 || $this->totals['gagal'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function secure(Supplier $supplier, bool $dryRun): void
    {
        $copies = [];

        foreach (Supplier::DOCUMENT_COLUMNS as $type => $column) {
            $path = $supplier->{$column};

            if ($path === null || $path === '') {
                continue;
            }

            $status = $this->statusOf($path);

            if ($status === 'local') {
                $this->totals['dilewati']++;
                $this->report('lewati', $supplier, $type, $path);

                continue;
            }

            if ($status === 'hilang') {
                $this->totals['hilang']++;
                $this->report('HILANG', $supplier, $type, $path);

                continue;
            }

            if ($dryRun) {
                $this->totals['dipindah']++;
                $this->report('akan dipindah', $supplier, $type, $path);

                continue;
            }

            $copy = $this->copyToPrivateDisk($type, $path);

            if ($copy === null) {
                $this->totals['gagal']++;
                $this->report('gagal', $supplier, $type, $path);

                continue;
            }

            $copies[$column] = ['type' => $type, 'old' => $path, 'new' => $copy];
        }

        if ($copies !== []) {
            $this->commitCopies($supplier, $copies);
        }
    }

    private function commitCopies(Supplier $supplier, array $copies): void
    {
        $private = Storage::disk(Supplier::DOCUMENT_DISK);

        try {
            $applied = DB::transaction(function () use ($supplier, $copies, $private) {
                $locked  = Supplier::whereKey($supplier->getKey())->lockForUpdate()->firstOrFail();
                $updates = [];

                foreach ($copies as $column => $copy) {
                    if ($locked->{$column} !== $copy['old']) {
                        $private->delete($copy['new']);
                        $this->totals['berubah']++;
                        $this->report('berubah', $supplier, $copy['type'], $copy['old']);

                        continue;
                    }

                    $updates[$column] = $copy['new'];
                }

                if ($updates !== []) {
                    $locked->update($updates);
                }

                return array_keys($updates);
            });
        } catch (Throwable $e) {
            $this->deleteUnreferencedCopies($supplier, $copies);
            $this->totals['gagal'] += count($copies);
            $this->error("Supplier #{$supplier->id}: {$e->getMessage()}");

            return;
        }

        foreach ($applied as $column) {
            $this->totals['dipindah']++;
            $this->report('pindah', $supplier, $copies[$column]['type'], $copies[$column]['old']);
        }

        Storage::disk(Supplier::LEGACY_DOCUMENT_DISK)->delete(
            array_map(fn (string $column) => $copies[$column]['old'], $applied)
        );
    }

    private function deleteUnreferencedCopies(Supplier $supplier, array $copies): void
    {
        $current    = Supplier::query()->find($supplier->getKey());
        $referenced = $current === null ? [] : $this->referencedPaths($current);

        $unreferenced = array_filter(
            array_column($copies, 'new'),
            fn (string $path) => ! in_array($this->normalize($path), $referenced, true)
        );

        Storage::disk(Supplier::DOCUMENT_DISK)->delete(array_values($unreferenced));
    }

    private function referencedPaths(Supplier $supplier): array
    {
        return collect(Supplier::DOCUMENT_COLUMNS)
            ->map(fn (string $column) => $supplier->{$column})
            ->filter()
            ->map(fn (string $path) => $this->normalize($path))
            ->values()
            ->all();
    }

    private function normalize(string $path): string
    {
        return ltrim(str_replace('\\', '/', $path), '/');
    }

    private function statusOf(string $path): string
    {
        if (Storage::disk(Supplier::DOCUMENT_DISK)->exists($path)) {
            return 'local';
        }

        return Storage::disk(Supplier::LEGACY_DOCUMENT_DISK)->exists($path) ? 'public' : 'hilang';
    }

    private function copyToPrivateDisk(string $type, string $path): ?string
    {
        $private = Storage::disk(Supplier::DOCUMENT_DISK);
        $legacy  = Storage::disk(Supplier::LEGACY_DOCUMENT_DISK);
        $target  = Supplier::DOCUMENT_DIRECTORIES[$type] . '/' . basename($path);

        if ($private->exists($target)) {
            $info   = pathinfo($target);
            $target = $info['dirname'] . '/' . $info['filename'] . '-' . Str::random(8)
                . (isset($info['extension']) ? '.' . $info['extension'] : '');
        }

        try {
            $private->put($target, $legacy->get($path));

            if ($private->exists($target) && $private->size($target) === $legacy->size($path)) {
                return $target;
            }
        } catch (Throwable $e) {
            $this->error("Salinan {$path} gagal: {$e->getMessage()}");
        }

        $private->delete($target);

        return null;
    }

    private function reportOrphans(bool $dryRun): void
    {
        $referenced = Supplier::query()->get()
            ->flatMap(fn (Supplier $supplier) => $this->referencedPaths($supplier))
            ->all();

        $legacy  = Storage::disk(Supplier::LEGACY_DOCUMENT_DISK);
        $orphans = collect(self::ORPHAN_DIRECTORIES)
            ->flatMap(fn (string $directory) => $legacy->allFiles($directory))
            ->reject(fn (string $file) => in_array($this->normalize($file), $referenced, true))
            ->values();

        $purge = $this->option('purge-orphans') && ! $dryRun;

        foreach ($orphans as $file) {
            $this->line(sprintf('[yatim] %s%s', $file, $purge ? ' (dihapus)' : ''));
        }

        $this->totals['yatim'] = $orphans->count();

        if ($purge) {
            $legacy->delete($orphans->all());
        }
    }

    private function report(string $label, Supplier $supplier, string $type, string $path): void
    {
        $this->line(sprintf('[%s] supplier #%d %s: %s', $label, $supplier->id, $type, $path));
    }
}
