<?php

namespace App\Services\Research;

use InvalidArgumentException;

/**
 * Validator katalog CSV. Tidak memerlukan database dan tidak pernah menulis file.
 * Digunakan sebelum perintah import-catalog-v8 (yang tetap memiliki validasi sendiri).
 */
final class CatalogQualityAuditor
{
    public const COLUMNS = [
        'source_id', 'title_romaji', 'title_english', 'genres', 'format',
        'season_year', 'episodes', 'external_score', 'external_popularity',
        'synopsis', 'cover_url', 'audience_rating', 'is_adult', 'is_published',
    ];

    public const FORMATS = ['TV', 'MOVIE', 'OVA', 'ONA', 'SPECIAL', 'MUSIC', 'UNKNOWN'];
    public const AUDIENCE = ['GENERAL', 'TEEN', 'MATURE', 'UNKNOWN'];

    /**
     * $existing: rows with title_romaji, source, external_id, deleted_at (optional).
     * All reported rows represent CSV records, not users or personal ratings.
     *
     * @return array<string,mixed>
     */
    public function inspect(string $file, string $namespace, array $existing = []): array
    {
        if (!preg_match('/^[A-Za-z0-9_]{1,16}$/D', $namespace)) {
            throw new InvalidArgumentException('Namespace harus 1-16 huruf, angka, atau underscore.');
        }
        if (!is_file($file) || !is_readable($file)) {
            throw new InvalidArgumentException('File CSV tidak ditemukan atau tidak dapat dibaca.');
        }
        $size = filesize($file);
        if ($size === false || $size > 10 * 1024 * 1024) {
            throw new InvalidArgumentException('Batas CSV adalah 10 MB.');
        }
        $stream = fopen($file, 'rb');
        if ($stream === false) {
            throw new InvalidArgumentException('CSV tidak dapat dibuka.');
        }

        $result = [
            'namespace' => $namespace,
            'sha256' => hash_file('sha256', $file),
            'bytes' => $size,
            'rows' => 0,
            'ready' => 0,
            'needs_review' => 0,
            'blocked' => 0,
            'updates' => 0,
            'duplicates_existing' => 0,
            'missing_genres' => 0,
            'missing_synopsis' => 0,
            'missing_score' => 0,
            'missing_cover' => 0,
            'warnings' => [],
            'errors' => [],
        ];

        $existingByKey = [];
        $existingByTitle = [];
        foreach ($existing as $item) {
            $id = (string) ($item['external_id'] ?? '');
            $source = (string) ($item['source'] ?? '');
            if ($source === 'csv' && $id !== '') {
                $existingByKey[$id] = $item;
            }
            $key = $this->titleKey((string) ($item['title_romaji'] ?? ''));
            if ($key !== '') $existingByTitle[$key][] = $item;
        }

        try {
            $header = fgetcsv($stream, 0, ',', '"', '');
            if (!is_array($header)) throw new InvalidArgumentException('CSV kosong.');
            $header = array_map(static function ($value) {
                return strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $value)));
            }, $header);
            if (count(array_unique($header)) !== count($header)
                || array_diff(['source_id', 'title_romaji'], $header)
                || array_diff($header, self::COLUMNS)) {
                throw new InvalidArgumentException('Header tidak cocok dengan template v8A, atau ada nama kolom duplikat.');
            }

            $usedIds = [];
            $usedTitles = [];
            $line = 1;
            while (($cells = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                $line++;
                if (count($cells) === 1 && trim((string) $cells[0]) === '') continue;
                $result['rows']++;
                if ($result['rows'] > 5000) {
                    throw new InvalidArgumentException('Maksimum 5000 baris CSV per proses.');
                }
                if (count($cells) !== count($header)) {
                    $this->issue($result, 'errors', $line, 'Jumlah kolom tidak sesuai header.');
                    $result['blocked']++;
                    continue;
                }
                /** @var array<string,string> $row */
                $row = array_combine($header, $cells);
                $errors = [];
                $warns = [];
                $id = trim((string) ($row['source_id'] ?? ''));
                $title = trim((string) ($row['title_romaji'] ?? ''));
                $key = 'v8:'.$namespace.':'.$id;
                $titleKey = $this->titleKey($title);
                if (!preg_match('/^[A-Za-z0-9._:-]{1,55}$/D', $id)) $errors[] = 'source_id invalid.';
                if ($title === '' || mb_strlen($title) > 255) $errors[] = 'Judul kosong/terlalu panjang.';
                if (isset($usedIds[$key])) $errors[] = 'source_id berulang di CSV.';
                if ($titleKey !== '' && isset($usedTitles[$titleKey])) $errors[] = 'Judul berulang di CSV.';
                $usedIds[$key] = true;
                if ($titleKey !== '') $usedTitles[$titleKey] = true;

                $format = strtoupper(trim((string) ($row['format'] ?? 'UNKNOWN'))) ?: 'UNKNOWN';
                $audience = strtoupper(trim((string) ($row['audience_rating'] ?? 'UNKNOWN'))) ?: 'UNKNOWN';
                if (!in_array($format, self::FORMATS, true)) $errors[] = 'Format tidak didukung.';
                if (!in_array($audience, self::AUDIENCE, true)) $errors[] = 'audience_rating tidak valid.';
                if ($audience === 'MATURE') $errors[] = 'Konten MATURE tidak diimpor melalui alur ini.';
                if ($audience === 'UNKNOWN') $warns[] = 'Klasifikasi usia belum diverifikasi; simpan sebagai Draft.';
                $adult = $this->parseBool((string) ($row['is_adult'] ?? '0'));
                if ($adult === null) $errors[] = 'is_adult harus 0/1 atau true/false.';
                if ($adult === true) $errors[] = 'Konten dewasa tidak boleh masuk ke alur ini.';
                $published = $this->parseBool((string) ($row['is_published'] ?? '0'));
                if ($published === null) $errors[] = 'is_published harus 0/1 atau true/false.';
                if ($published === true && !in_array($audience, ['GENERAL','TEEN'], true)) {
                    $warns[] = 'Tanda publikasi tidak sesuai klasifikasi usia; importer v8A akan menahan publikasi.';
                }
                if ($format === 'UNKNOWN') $warns[] = 'Format anime belum diketahui.';
                $this->intField($row, 'season_year', 1950, 2100, $errors);
                $this->intField($row, 'episodes', 1, 9999, $errors);
                $this->intField($row, 'external_popularity', 0, 2147483647, $errors);
                $score = trim((string) ($row['external_score'] ?? ''));
                if ($score === '') $result['missing_score']++;
                elseif (!is_numeric($score) || !is_finite((float)$score) || (float)$score < 0 || (float)$score > 10) {
                    $errors[] = 'external_score harus 0-10 atau kosong.';
                }
                if (mb_strlen(trim((string)($row['title_english'] ?? ''))) > 255) $errors[] = 'title_english terlalu panjang.';
                $synopsis = trim(strip_tags((string)($row['synopsis'] ?? '')));
                if ($synopsis === '') { $result['missing_synopsis']++; $warns[] = 'Sinopsis belum diisi.'; }
                elseif (mb_strlen($synopsis) > 10000) $errors[] = 'Sinopsis terlalu panjang.';
                $genres = array_values(array_filter(array_map('trim', explode('|', (string)($row['genres'] ?? '')))));
                if (!$genres) { $result['missing_genres']++; $warns[] = 'Genre belum diisi.'; }
                if (count($genres) > 12) $warns[] = 'Importer v8A hanya memakai 12 genre pertama.';
                foreach (array_slice($genres, 0, 12) as $genre) {
                    if (mb_strlen($genre) > 100 || !preg_match('/[\p{L}\p{N}]/u', $genre)) {
                        $errors[] = 'Nama genre tidak valid.'; break;
                    }
                }
                $cover = trim((string)($row['cover_url'] ?? ''));
                if ($cover === '') $result['missing_cover']++;
                elseif (!filter_var($cover, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($cover), 'https://') || mb_strlen($cover) > 1024) {
                    $errors[] = 'cover_url harus HTTPS valid.';
                }

                if (isset($existingByKey[$key])) {
                    $result['updates']++;
                    if (!empty($existingByKey[$key]['deleted_at'])) $warns[] = 'ID terdapat di arsip, importer akan melewati.';
                } elseif ($titleKey !== '' && isset($existingByTitle[$titleKey])) {
                    $result['duplicates_existing']++;
                    $warns[] = 'Judul sudah ada di database (review duplikat / versi anime).';
                }

                if ($errors) {
                    $result['blocked']++;
                    foreach ($errors as $message) $this->issue($result, 'errors', $line, $message);
                } elseif ($warns) {
                    $result['needs_review']++;
                } else {
                    $result['ready']++;
                }
                foreach ($warns as $message) $this->issue($result, 'warnings', $line, $message);
            }
        } finally {
            fclose($stream);
        }
        $result['status'] = $result['blocked'] > 0 ? 'BLOCKED' : ($result['needs_review'] > 0 ? 'REVIEW' : 'READY');
        return $result;
    }

    private function issue(array &$result, string $type, int $line, string $message): void
    {
        // Max 30 issues of each type; report still counts every affected row.
        if (count($result[$type]) < 30) $result[$type][] = ['line' => $line, 'message' => $message];
    }

    private function titleKey(string $title): string
    {
        $title = mb_strtolower(trim($title));
        return preg_replace('/\s+/u', ' ', $title) ?? $title;
    }

    private function parseBool(string $value): ?bool
    {
        $value = strtolower(trim($value));
        if (in_array($value, ['1','true','yes'], true)) return true;
        if (in_array($value, ['', '0', 'false','no'], true)) return false;
        return null;
    }

    private function intField(array $row, string $field, int $min, int $max, array &$errors): void
    {
        $value = trim((string)($row[$field] ?? ''));
        if ($value === '') return;
        if (!preg_match('/^\d+$/D', $value) || (float)$value < $min || (float)$value > $max) {
            $errors[] = $field.' di luar rentang atau bukan integer.';
        }
    }
}
