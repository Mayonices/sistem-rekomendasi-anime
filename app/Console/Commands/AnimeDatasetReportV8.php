<?php

namespace App\Console\Commands;

use App\Models\Anime;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class AnimeDatasetReportV8 extends Command
{
    protected $signature = 'anime:dataset-report-v8';
    protected $description = 'Audit ringkas kelengkapan katalog serta kepadatan data rating tanpa mengubah database';

    public function handle(): int
    {
        $total = Anime::count();
        $public = Anime::publicVisible()->count();
        $drafts = Anime::where('is_published', false)->count();
        $archived = Anime::onlyTrashed()->count();
        $withoutGenre = Anime::doesntHave('genres')->count();
        $withoutSynopsis = Anime::where(function ($q) {
            $q->whereNull('synopsis')->orWhere('synopsis', '');
        })->count();
        $withoutScore = Anime::whereNull('external_score')->count();
        $activeUsers = DB::table('users')->where('role', 'user')->where('is_active', true)->count();
        $ratings = DB::table('user_ratings as r')
            ->join('anime as a', 'a.id', '=', 'r.anime_id')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->whereNull('a.deleted_at')->where('a.is_published', 1)
            ->where('a.is_adult', 0)->whereIn('a.audience_rating',['GENERAL','TEEN'])
            ->where('u.role','user')->where('u.is_active',1)->count();
        $possible = $public * $activeUsers;
        $density = $possible > 0 ? ($ratings / $possible) * 100 : 0;
        $this->info('NOCTURNE — Audit dataset (read-only)');
        $this->table(['Indikator', 'Nilai'], [
            ['Anime aktif', $total],
            ['Anime publik yang memenuhi filter', $public],
            ['Draft (is_published=false)', $drafts],
            ['Diarsipkan', $archived],
            ['Tanpa genre', $withoutGenre],
            ['Tanpa sinopsis', $withoutSynopsis],
            ['Tanpa skor eksternal', $withoutScore],
            ['User aktif (role=user)', $activeUsers],
            ['Rating valid pada katalog publik', $ratings],
            ['Total pasangan User × Anime publik', $possible],
            ['Kepadatan matriks rating', number_format($density, 2, '.', '').'%'],
            ['Sparsity matriks rating', number_format(max(0,100-$density), 2, '.', '').'%'],
        ]);
        $this->line('Catatan: matriks hanya mencakup User aktif dan anime publik yang layak; sparsity tinggi lazim untuk rekomendasi.');
        $this->line('Rating contoh dari akun demo tidak menggantikan data interaksi penelitian yang nyata.');
        return self::SUCCESS;
    }
}
