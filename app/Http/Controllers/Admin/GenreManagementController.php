<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GenreManagementController extends Controller
{
    /**
     * Menambahkan genre melalui popup di halaman Kelola Anime.
     * Middleware admin ditentukan di routes/web.php.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
        ], [
            'name.required' => 'Nama genre wajib diisi.',
            'name.min' => 'Nama genre minimal 2 karakter.',
            'name.max' => 'Nama genre maksimal 100 karakter.',
        ]);

        $name = Str::squish($data['name']);
        if (mb_strlen($name) < 2) {
            throw ValidationException::withMessages(['name' => 'Nama genre minimal 2 karakter.']);
        }

        $slug = Str::slug($name);
        if ($slug === '') {
            throw ValidationException::withMessages(['name' => 'Nama genre tidak dapat diproses. Gunakan nama yang dapat dijadikan slug.']);
        }

        // Nama dan slug unik, termasuk genre nonaktif. Jangan membuat genre ganda.
        if (Genre::where('name', $name)->exists() || Genre::where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['name' => 'Genre ini sudah terdaftar. Pilih genre yang sudah ada.']);
        }

        try {
            DB::transaction(function () use ($name, $slug, $request): void {
                $genre = Genre::create([
                    'name' => $name,
                    'slug' => $slug,
                    'is_active' => true,
                ]);

                DB::table('admin_audit_logs')->insert([
                    'admin_user_id' => $request->user()->id,
                    'action' => 'genre.create',
                    'entity_type' => 'genre',
                    'entity_id' => $genre->id,
                    'created_at' => now(),
                ]);
            });
        } catch (QueryException $exception) {
            // Tangani benturan UNIQUE akibat dua permintaan bersamaan.
            if (in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                throw ValidationException::withMessages(['name' => 'Genre ini sudah terdaftar. Pilih genre yang sudah ada.']);
            }
            throw $exception;
        }

        return back()->with('success', 'Genre "'.$name.'" berhasil ditambahkan.');
    }
}
