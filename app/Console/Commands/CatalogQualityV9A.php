<?php

namespace App\Console\Commands;

use App\Models\Anime;
use App\Services\Research\CatalogQualityAuditor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Throwable;

/** Quality gate READ ONLY untuk database; --export menulis laporan JSON privat. */
final class CatalogQualityV9A extends Command
{
    protected $signature = 'anime:catalog-quality-v9a
        {file : CSV metadata anime sesuai template v8A}
        {--namespace=research : Namespace identitas stabil, harus sama dengan saat impor v8A}
        {--source-name= : Nama sumber dataset untuk provenance}
        {--source-url= : Halaman sumber HTTPS (jika tersedia)}
        {--usage-note= : Dasar penggunaan data/izin yang telah diverifikasi}
        {--export : Simpan laporan audit + provenance JSON privat; tidak mengubah database}';

    protected $description = 'Audit kualitas katalog real, duplikat, dan provenance sebelum import-catalog-v8';

    public function handle(CatalogQualityAuditor $auditor): int
    {
        try {
            $file = (string) $this->argument('file');
            $namespace = (string) $this->option('namespace');
            $sourceName = trim((string) $this->option('source-name'));
            $sourceUrl = trim((string) $this->option('source-url'));
            $usageNote = trim((string) $this->option('usage-note'));
            if (mb_strlen($sourceName) > 180 || mb_strlen($usageNote) > 1000) {
                throw new InvalidArgumentException('source-name atau usage-note terlalu panjang.');
            }
            if ($sourceUrl !== '' && (!filter_var($sourceUrl, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($sourceUrl),'https://'))) {
                throw new InvalidArgumentException('source-url harus HTTPS yang valid.');
            }
            if ($this->option('export') && ($sourceName === '' || $usageNote === '')) {
                throw new InvalidArgumentException('--export membutuhkan --source-name dan --usage-note yang telah diverifikasi.');
            }

            $existing = Anime::withTrashed()->get(['title_romaji', 'source', 'external_id', 'deleted_at'])
                ->map(static fn ($anime) => $anime->toArray())->all();
            $data = $auditor->inspect($file, $namespace, $existing);
            $this->info('NOCTURNE v9A - AUDIT KUALITAS CSV (DATABASE READ ONLY)');
            $this->table(['Indikator','Nilai'], [
                ['Jumlah baris', $data['rows']],
                ['Siap teknis', $data['ready']],
                ['Perlu tinjauan', $data['needs_review']],
                ['Terblokir', $data['blocked']],
                ['ID pembaruan', $data['updates']],
                ['Judul mirip/sama di DB', $data['duplicates_existing']],
                ['Tanpa genre', $data['missing_genres']],
                ['Tanpa sinopsis', $data['missing_synopsis']],
                ['Tanpa skor eksternal', $data['missing_score']],
                ['Tanpa poster', $data['missing_cover']],
                ['Status audit', $data['status']],
            ]);
            foreach ($data['errors'] as $issue) $this->error('Baris '.$issue['line'].': '.$issue['message']);
            foreach (array_slice($data['warnings'], 0, 15) as $issue) $this->warn('Baris '.$issue['line'].': '.$issue['message']);
            if (count($data['warnings']) > 15) $this->warn('Laporan lengkap dapat diekspor dengan --export.');
            $this->line('Fingerprint CSV SHA256: '.$data['sha256']);

            if ($this->option('export')) {
                $report = [
                    'schema' => 'nocturne.catalog.quality.v9a',
                    'generated_at' => now()->toIso8601String(),
                    'source' => [
                        'name' => $sourceName,
                        'url' => $sourceUrl ?: null,
                        'usage_note' => $usageNote,
                        'verified_by' => 'review_required',
                    ],
                    'audit' => $data,
                    'import_performed' => false,
                    'database_modified' => false,
                ];
                $folder = storage_path('app/research/v9a');
                File::ensureDirectoryExists($folder);
                $name = 'catalog_quality_'.now()->format('Ymd_His').'_'.substr($data['sha256'],0,8).'.json';
                $path = $folder.DIRECTORY_SEPARATOR.$name;
                if (File::exists($path)) throw new InvalidArgumentException('Laporan dengan nama sama sudah ada, jalankan ulang nanti.');
                File::put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                $this->info('Laporan privat: '.$path);
            }
            $this->line('Audit tidak mengimpor anime dan tidak mengubah rating/rekomendasi.');
            if ($data['blocked'] > 0) {
                $this->error('Masih ada baris invalid. Perbaiki dahulu sebelum impor.');
                return self::FAILURE;
            }
            if ($data['needs_review'] > 0) $this->warn('Tinjau temuan sebelum impor; pastikan hak penggunaan metadata/poster.');
            if ($data['rows'] === 0) {
                $this->warn('CSV belum memiliki baris data.');
                return self::FAILURE;
            }
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Audit gagal: '.$e->getMessage());
            return self::FAILURE;
        }
    }
}
