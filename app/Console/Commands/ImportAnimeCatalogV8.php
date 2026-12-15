<?php

namespace App\Console\Commands;

use App\Models\Anime;
use App\Models\Genre;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Import metadata anime CSV secara konservatif.
 * Tanpa --apply: validasi dan preview saja, TIDAK ADA query INSERT/UPDATE.
 * Satu identitas stabil per sumber: csv + external_id "v8:<namespace>:<source_id>".
 */
final class ImportAnimeCatalogV8 extends Command
{
    protected $signature = 'anime:import-catalog-v8
        {file : Jalur file CSV yang sudah diverifikasi sumber dan izin pemakaiannya}
        {--namespace=research : Nama set data (maksimum 16 huruf/angka/underscore)}
        {--apply : Simpan perubahan ke database (tanpa opsi ini hanya pratinjau)}
        {--publish : Izinkan publikasi hanya pada baris is_published=1, GENERAL/TEEN, is_adult=0}';

    protected $description = 'Pratinjau/import katalog anime berbasis ID sumber yang stabil; tidak menimpa rating, demo, atau arsip';

    private const COLUMNS = [
        'source_id', 'title_romaji', 'title_english', 'genres', 'format',
        'season_year', 'episodes', 'external_score', 'external_popularity',
        'synopsis', 'cover_url', 'audience_rating', 'is_adult', 'is_published',
    ];

    private const FORMATS = ['TV', 'MOVIE', 'OVA', 'ONA', 'SPECIAL', 'MUSIC', 'UNKNOWN'];
    private const AUDIENCE = ['GENERAL', 'TEEN', 'MATURE', 'UNKNOWN'];

    public function handle(): int
    {
        $file = (string) $this->argument('file');
        $ns = (string) $this->option('namespace');
        $apply = (bool) $this->option('apply');
        $publishAllowed = (bool) $this->option('publish');
        if (!preg_match('/^[a-zA-Z0-9_]{1,16}$/D', $ns)) {
            $this->error('Namespace wajib 1–16 huruf/angka/underscore.');
            return self::FAILURE;
        }
        if (!is_file($file) || !is_readable($file)) {
            $this->error("CSV tidak ditemukan / tidak dapat dibaca: {$file}");
            return self::FAILURE;
        }
        if (filesize($file) > 10 * 1024 * 1024) {
            $this->error('Batas ukuran 10 MB. Pecah CSV menjadi beberapa file.');
            return self::FAILURE;
        }
        $handle = fopen($file, 'rb');
        if ($handle === false) {
            $this->error('Gagal membuka file CSV.');
            return self::FAILURE;
        }

        $header = fgetcsv($handle, 0, ',', '"', '');
        if (!is_array($header)) {
            fclose($handle);
            $this->error('File CSV kosong.');
            return self::FAILURE;
        }
        $header = array_map(static function ($col) {
            $col = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col);
            return mb_strtolower(trim($col));
        }, $header);
        if (count($header) !== count(array_unique($header)) ||
            count(array_diff(['source_id', 'title_romaji'], $header)) > 0 ||
            count(array_diff($header, self::COLUMNS)) > 0) {
            fclose($handle);
            $this->error('Header tidak valid/duplikat. Gunakan template; wajib: source_id,title_romaji.');
            return self::FAILURE;
        }
        $this->line($apply ? '<fg=yellow>MODE SIMPAN (--apply)</>' : '<fg=cyan>MODE PRATINJAU: DATABASE TIDAK DIUBAH</>');
        if ($publishAllowed) $this->warn('Publikasi hanya untuk baris eksplisit is_published=1 yang sudah ditinjau Admin.');

        $n = 0;
        $summary = ['new'=>0, 'update'=>0, 'rejected'=>0, 'archived'=>0, 'duplicate'=>0];
        $seenIds = [];
        $seenTitles = [];
        $errors = [];
        try {
            while (($cells = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                // Baris kosong tidak dihitung.
                if (count($cells) === 1 && trim((string) $cells[0]) === '') continue;
                $n++;
                if ($n > 5000) {
                    $errors[] = 'Maksimum 5.000 baris per file.';
                    $summary['rejected']++;
                    break;
                }
                if (count($cells) !== count($header)) {
                    $summary['rejected']++;
                    $errors[] = "Baris CSV ".($n+1).": jumlah kolom tidak cocok.";
                    continue;
                }
                $raw = array_combine($header, $cells);
                try {
                    $item = $this->normalize($raw, $ns);
                    if (isset($seenIds[$item['external_id']])) {
                        $summary['duplicate']++;
                        $errors[] = "Baris ".($n+1).": source_id ganda dalam file.";
                        continue;
                    }
                    $seenIds[$item['external_id']] = true;
                    $existing = Anime::withTrashed()
                        ->where('source', 'csv')->where('external_id', $item['external_id'])->first();
                    if ($existing && $existing->trashed()) {
                        $summary['archived']++;
                        $errors[] = "Baris ".($n+1).": anime ada di arsip; pulihkan melalui Admin, tidak mengubahnya.";
                        continue;
                    }
                    if (!$existing) {
                        // Jangan mengimpor duplikat judul yang sudah ada (manual/impor lama).
                        $titleKey = mb_strtolower($item['title_romaji']);
                        if (isset($seenTitles[$titleKey]) || Anime::withTrashed()->where('title_romaji', $item['title_romaji'])->exists()) {
                            $summary['duplicate']++;
                            $errors[] = "Baris ".($n+1).": judul sudah ada; tinjau kemungkinan duplikat sebelum impor.";
                            continue;
                        }
                        $seenTitles[$titleKey] = true;
                    }
                    if ($apply) {
                        DB::transaction(function () use ($item, $raw, $existing, $publishAllowed) {
                            $genres = $item['genres'];
                            unset($item['genres']);
                            if ($existing) {
                                unset($item['slug']);
                                // Pembaruan metadata biasa tidak mencabut status tayang secara mendadak.
                                // Namun data dengan rating usia tidak sesuai tetap harus disembunyikan.
                                $eligible = in_array($item['audience_rating'], ['GENERAL', 'TEEN'], true)
                                    && !$item['is_adult'];
                                $item['is_published'] = $publishAllowed
                                    ? $this->isEligibleForPublish($item, $raw)
                                    : ((bool) $existing->is_published && $eligible);
                                $item['published_at'] = $item['is_published'] ? ($existing->published_at ?? now()) : null;
                                $existing->update($item);
                                $anime = $existing;
                            } else {
                                $item['is_published'] = $publishAllowed && $this->isEligibleForPublish($item, $raw);
                                $item['published_at'] = $item['is_published'] ? now() : null;
                                $anime = Anime::create($item);
                            }
                            $genreIds = [];
                            foreach ($genres as $name) {
                                $slug = Str::slug($name);
                                if ($slug === '') continue;
                                $genre = Genre::firstOrCreate(['slug'=>$slug], ['name'=>$name, 'is_active'=>true]);
                                $genreIds[] = $genre->id;
                            }
                            $anime->genres()->sync(array_unique($genreIds));
                        });
                    }
                    $summary[$existing ? 'update' : 'new']++;
                } catch (Throwable $e) {
                    $summary['rejected']++;
                    if (count($errors) < 30) $errors[] = "Baris ".($n+1).": ".$e->getMessage();
                }
            }
        } finally {
            fclose($handle);
        }
        $this->table(['Kategori','Jumlah'], [
            ['Dibaca', $n],
            [$apply ? 'Baru tersimpan' : 'Calon anime baru', $summary['new']],
            [$apply ? 'Diperbarui' : 'Calon diperbarui', $summary['update']],
            ['Ditolak', $summary['rejected']],
            ['Diarsipkan (dilewati)', $summary['archived']],
            ['Duplikat (dilewati)', $summary['duplicate']],
        ]);
        foreach (array_slice($errors, 0, 15) as $err) $this->warn($err);
        if (count($errors) > 15) $this->warn('Masih ada '.(count($errors)-15).' catatan lain.');
        if (!$apply) $this->info('Pratinjau saja. Jalankan ulang dengan --apply jika data dan izin penggunaan sudah diverifikasi.');
        else $this->info('Impor selesai. Tinjau Draft di Admin lalu jalankan php artisan anime:queue-rebuild jika perlu.');
        return $summary['rejected'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function normalize(array $row, string $namespace): array
    {
        $sourceId = trim((string) ($row['source_id'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9._:-]{1,55}$/D', $sourceId)) {
            throw new \InvalidArgumentException('source_id harus 1–55 karakter ASCII: huruf, angka, . _ : -');
        }
        $title = trim((string) ($row['title_romaji'] ?? ''));
        if ($title === '' || mb_strlen($title) > 255) {
            throw new \InvalidArgumentException('title_romaji kosong atau >255 karakter.');
        }
        $key = 'v8:'.$namespace.':'.$sourceId;
        $format = strtoupper(trim((string) ($row['format'] ?? 'UNKNOWN'))) ?: 'UNKNOWN';
        $audience = strtoupper(trim((string) ($row['audience_rating'] ?? 'UNKNOWN'))) ?: 'UNKNOWN';
        if (!in_array($format, self::FORMATS, true) || !in_array($audience, self::AUDIENCE, true)) {
            throw new \InvalidArgumentException('format atau audience_rating tidak valid.');
        }
        $adult = $this->parseBool($row['is_adult'] ?? '0');
        if ($adult) throw new \InvalidArgumentException('Konten dewasa tidak diimpor melalui paket katalog ini.');
        $this->parseBool($row['is_published'] ?? '0');
        $year = $this->integerOrNull($row['season_year'] ?? '', 1950, 2100, 'season_year');
        $episodes = $this->integerOrNull($row['episodes'] ?? '', 1, 9999, 'episodes');
        $popularity = $this->integerOrNull($row['external_popularity'] ?? '', 0, 2147483647, 'external_popularity');
        $score = $this->decimalOrNull($row['external_score'] ?? '', 0, 10, 'external_score');
        $cover = trim((string) ($row['cover_url'] ?? ''));
        if ($cover !== '' && (!filter_var($cover, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($cover), 'https://') || mb_strlen($cover) > 1024)) {
            throw new \InvalidArgumentException('cover_url harus URL https valid maksimal 1024 karakter.');
        }
        $english = trim((string) ($row['title_english'] ?? ''));
        if (mb_strlen($english) > 255) throw new \InvalidArgumentException('title_english terlalu panjang.');
        $synopsis = trim(strip_tags((string) ($row['synopsis'] ?? '')));
        if (mb_strlen($synopsis) > 10000) throw new \InvalidArgumentException('sinopsis terlalu panjang.');
        $names = array_filter(array_map('trim', explode('|', (string) ($row['genres'] ?? ''))));
        $genres = [];
        foreach (array_slice($names, 0, 12) as $name) {
            if (mb_strlen($name) > 100 || Str::slug($name) === '') throw new \InvalidArgumentException('Genre tidak valid.');
            $genres[Str::slug($name)] = $name;
        }
        $slugBase = Str::slug($title) ?: 'anime';
        $slug = substr($slugBase, 0, 185).'-v8-'.substr(sha1($key), 0, 12);
        return [
            'source'=>'csv', 'external_id'=>$key, 'slug'=>$slug,
            'title_romaji'=>$title, 'title_english'=>$english !== '' ? $english : null,
            'synopsis'=>$synopsis !== '' ? $synopsis : null,
            'format'=>$format, 'season_year'=>$year, 'episodes'=>$episodes,
            'external_score'=>$score, 'external_popularity'=>$popularity,
            'cover_url'=>$cover !== '' ? $cover : null,
            'audience_rating'=>$audience, 'is_adult'=>false,
            'genres'=>array_values($genres),
        ];
    }

    private function isEligibleForPublish(array $item, array $row): bool
    {
        return in_array($item['audience_rating'], ['GENERAL','TEEN'], true)
            && !$item['is_adult']
            && $this->parseBool($row['is_published'] ?? '0');
    }

    private function parseBool($value): bool
    {
        $value = mb_strtolower(trim((string) $value));
        if (in_array($value, ['1','true','yes'], true)) return true;
        if (in_array($value, ['', '0', 'false','no'], true)) return false;
        throw new \InvalidArgumentException('Nilai boolean harus 0/1, true/false, yes/no.');
    }

    private function integerOrNull($value, int $min, int $max, string $name): ?int
    {
        if (trim((string) $value) === '') return null;
        if (!preg_match('/^\d+$/D', trim((string) $value))) throw new \InvalidArgumentException("{$name} harus bilangan bulat.");
        $int = (int) $value;
        if ($int < $min || $int > $max) throw new \InvalidArgumentException("{$name} di luar rentang.");
        return $int;
    }

    private function decimalOrNull($value, float $min, float $max, string $name): ?float
    {
        if (trim((string) $value) === '') return null;
        if (!is_numeric($value)) throw new \InvalidArgumentException("{$name} harus angka.");
        $float = (float) $value;
        if (!is_finite($float) || $float < $min || $float > $max) throw new \InvalidArgumentException("{$name} di luar rentang.");
        return round($float, 2);
    }
}
