<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Genre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AnimeManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::in(['all', 'public', 'draft'])],
        ]);

        $status = $data['status'] ?? 'all';
        $query = Anime::query()->with('genres')->orderByDesc('created_at')->orderByDesc('id');

        if ($status === 'public') {
            $query->publicVisible();
        } elseif ($status === 'draft') {
            $query->where('is_published', false);
        }

        if (!empty($data['q'])) {
            $term = $data['q'];
            $query->where(function ($q) use ($term) {
                $q->where('title_romaji', 'like', '%'.$term.'%')
                    ->orWhere('title_english', 'like', '%'.$term.'%');
            });
        }

        return Inertia::render('admin/anime/index', [
            'anime' => $query->paginate(15)->withQueryString(),
            'filters' => (object) ['q' => $data['q'] ?? '', 'status' => $status],
            'flashSuccess' => session('success'),
            'counts' => [
                'active' => Anime::count(),
                'public' => Anime::publicVisible()->count(),
                'draft' => Anime::where('is_published', false)->count(),
                'archived' => Anime::onlyTrashed()->count(),
            ],
        ]);
    }

    public function archived(Request $request): Response
    {
        $data = $request->validate(['q' => 'nullable|string|max:100']);
        $query = Anime::onlyTrashed()->with('genres')->orderByDesc('deleted_at')->orderByDesc('id');
        if (!empty($data['q'])) {
            $term = $data['q'];
            $query->where(function ($q) use ($term) {
                $q->where('title_romaji', 'like', '%'.$term.'%')
                    ->orWhere('title_english', 'like', '%'.$term.'%');
            });
        }

        return Inertia::render('admin/anime/archived', [
            'anime' => $query->paginate(15)->withQueryString(),
            'filters' => (object) ['q' => $data['q'] ?? ''],
            'counts' => [
                'active' => Anime::count(),
                'archived' => Anime::onlyTrashed()->count(),
            ],
        ]);
    }

    public function create(): Response { return $this->form(null); }

    public function edit(Anime $anime): Response { return $this->form($anime); }

    private function form(?Anime $anime): Response
    {
        if ($anime) $anime->load('genres');
        return Inertia::render('admin/anime/form', [
            'anime' => $anime,
            'genres' => Genre::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $writtenFiles = [];
        try {
            $data = $this->applyUploadedImages($data, $writtenFiles);
            $anime = DB::transaction(function () use ($request, $data) {
                $genres = $data['genre_ids'] ?? [];
                unset($data['genre_ids']);
                $data['slug'] = Str::slug($data['title_romaji']).'-'.Str::lower(Str::random(5));
                $data['source'] = 'manual';
                $data['is_adult'] = $data['is_adult'] ?? false;
                $data['is_published'] = $data['is_published'] ?? false;
                $item = Anime::create($data);
                $item->genres()->sync($genres);
                $this->audit($request, 'anime.create', $item->id);
                return $item;
            });
        } catch (\Throwable $exception) {
            foreach ($writtenFiles as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('admin.anime.index')
            ->with('success', 'Anime berhasil ditambahkan ke katalog.');
    }

    public function update(Request $request, Anime $anime): RedirectResponse
    {
        $data = $this->validated($request);
        $writtenFiles = [];
        try {
            $data = $this->applyUploadedImages($data, $writtenFiles);
            DB::transaction(function () use ($request, $data, $anime) {
                $genres = $data['genre_ids'] ?? [];
                unset($data['genre_ids']);
                $data['is_published'] = $data['is_published'] ?? false;
                $data['is_adult'] = $data['is_adult'] ?? false;
                $anime->update($data);
                $anime->genres()->sync($genres);
                $this->audit($request, 'anime.update', $anime->id);
            });
        } catch (\Throwable $exception) {
            foreach ($writtenFiles as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('admin.anime.index')->with('success', 'Anime berhasil diperbarui. Jalankan rebuild jika katalog atau genre berubah.');
    }

    /**
     * Simpan file dengan nama acak, bukan nama asli yang dikirim browser.
     * URL yang tersimpan kompatibel dengan field cover_url/banner_url lama.
     * File lama TIDAK dihapus ketika gambar diganti, agar rollback tetap aman.
     *
     * @param array<int, string> $writtenFiles
     */
    private function applyUploadedImages(array $data, array &$writtenFiles): array
    {
        foreach (['cover_file' => ['cover_url', 'anime/covers'],
                   'banner_file' => ['banner_url', 'anime/banners']] as $input => [$urlColumn, $folder]) {
            $file = $data[$input] ?? null;
            unset($data[$input]);
            if (!$file instanceof UploadedFile) {
                continue;
            }

            $path = $file->store($folder, 'public');
            if ($path === false) {
                throw new \RuntimeException('Gagal menyimpan gambar ke storage publik.');
            }
            $writtenFiles[] = $path;
            // URL relatif bekerja di localhost maupun jaringan LAN tanpa bergantung APP_URL.
            $data[$urlColumn] = '/storage/'.$path;
        }
        return $data;
    }

    /** Arsip menggunakan SoftDeletes, tidak menghapus rating/watchlist/favorit. */
    public function destroy(Request $request, Anime $anime): RedirectResponse
    {
        DB::transaction(function () use ($request, $anime) {
            $anime->delete();
            // Hasil lama untuk anime tidak lagi relevan setelah arsip.
            DB::table('recommendations')->where('anime_id', $anime->id)->delete();
            $this->audit($request, 'anime.archive', $anime->id);
        });

        return redirect()->route('admin.anime.index')
            ->with('success', 'Anime dipindahkan ke Arsip. Rating dan koleksi tetap tersimpan.');
    }

    /** Pemulihan hanya untuk anime yang benar-benar berada di arsip. */
    public function restore(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $anime = Anime::onlyTrashed()->lockForUpdate()->findOrFail($id);
            $anime->restore();
            $this->audit($request, 'anime.restore', $anime->id);
        });

        return redirect()->route('admin.anime.archived')
            ->with('success', 'Anime berhasil dipulihkan. Status publikasi sebelumnya dipertahankan. Jalankan rebuild agar rekomendasi ikut diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title_romaji' => 'required|string|max:255',
            'title_english' => 'nullable|string|max:255',
            'synopsis' => 'nullable|string|max:10000',
            'cover_url' => ['nullable', 'string', 'max:1024', function ($attribute, $value, $fail) {
                $local = preg_match('~^/storage/anime/covers/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~i', $value) === 1;
                $https = filter_var($value, FILTER_VALIDATE_URL) && parse_url($value, PHP_URL_SCHEME) === 'https';
                if (!$local && !$https) $fail('Cover harus berupa URL HTTPS atau gambar lokal NOCTURNE.');
            }],
            'banner_url' => ['nullable', 'string', 'max:1024', function ($attribute, $value, $fail) {
                $local = preg_match('~^/storage/anime/banners/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~i', $value) === 1;
                $https = filter_var($value, FILTER_VALIDATE_URL) && parse_url($value, PHP_URL_SCHEME) === 'https';
                if (!$local && !$https) $fail('Banner harus berupa URL HTTPS atau gambar lokal NOCTURNE.');
            }],
            'cover_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'banner_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'format' => ['required', Rule::in(['TV', 'MOVIE', 'OVA', 'ONA', 'SPECIAL', 'MUSIC', 'UNKNOWN'])],
            'season_year' => 'nullable|integer|between:1950,2100',
            'episodes' => 'nullable|integer|between:1,9999',
            'audience_rating' => ['required', Rule::in(['GENERAL', 'TEEN', 'MATURE', 'UNKNOWN'])],
            'is_adult' => 'boolean',
            'is_published' => 'boolean',
            'genre_ids' => 'array|max:12',
            'genre_ids.*' => 'integer|distinct|exists:genres,id',
        ]);
    }

    private function audit(Request $request, string $action, int $id): void
    {
        DB::table('admin_audit_logs')->insert([
            'admin_user_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => 'anime',
            'entity_id' => $id,
            'created_at' => now(),
        ]);
    }
}
