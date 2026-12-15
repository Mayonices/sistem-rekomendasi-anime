<?php

namespace App\Console\Commands;

use App\Models\Anime;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Statistik read-only, tidak mencampur data katalog dengan data eksperimen. */
final class CatalogReadinessV9A extends Command
{
    protected $signature = 'anime:catalog-readiness-v9a';
    protected $description = 'Cek kesiapan katalog dan keragaman sumber untuk penelitian (read only)';

    public function handle(): int
    {
        $published = Anime::publicVisible();
        $publicCount = (clone $published)->count();
        $withGenres = (clone $published)->has('genres')->count();
        $withSynopsis = (clone $published)->whereNotNull('synopsis')->where('synopsis', '<>', '')->count();
        $withExternalScore = (clone $published)->whereNotNull('external_score')->count();
        $withCover = (clone $published)->whereNotNull('cover_url')->where('cover_url','<>','')->count();
        $users = DB::table('users')->where('role','user')->where('is_active',1)->count();
        $ratings = DB::table('user_ratings as r')
            ->join('anime as a','a.id','=','r.anime_id')
            ->join('users as u','u.id','=','r.user_id')
            ->whereNull('a.deleted_at')->where('a.is_published',1)
            ->where('a.is_adult',0)->whereIn('a.audience_rating',['GENERAL','TEEN'])
            ->where('u.role','user')->where('u.is_active',1)->count();
        $sources = Anime::selectRaw('COALESCE(source, ? ) as source_name, COUNT(*) as total', ['unknown'])
            ->groupBy('source')->orderBy('source')->get();
        $this->info('NOCTURNE v9A - READINESS DATASET (READ ONLY)');
        $this->table(['Indikator','Nilai'], [
            ['Katalog publik', $publicCount],
            ['Anime dengan genre', $withGenres],
            ['Anime dengan sinopsis', $withSynopsis],
            ['Anime dengan skor dataset', $withExternalScore],
            ['Anime dengan poster', $withCover],
            ['Draft', Anime::where('is_published',0)->count()],
            ['Arsip', Anime::onlyTrashed()->count()],
            ['User aktif', $users],
            ['Rating valid', $ratings],
            ['Kepadatan rating', $publicCount * $users > 0 ? number_format(100*$ratings/($publicCount*$users),2). '%' : 'N/A'],
        ]);
        $this->table(['Source anime aktif','Jumlah'], $sources->map(static fn ($item) => [$item->source_name, $item->total])->all());
        $this->warn('Sumber manual/demo tidak otomatis menjadi data penelitian. Verifikasi provenance dan izin per dataset.');
        $this->line('Tidak ada perubahan database.');
        return self::SUCCESS;
    }
}
