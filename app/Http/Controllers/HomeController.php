<?php
namespace App\Http\Controllers;
use App\Models\Anime;
use Inertia\Inertia;
use Inertia\Response;
class HomeController extends Controller {
    public function index(): Response {
        return Inertia::render('home', [
            'featured'=>Anime::publicVisible()->with('genres')->orderByDesc('community_rating_count')->orderByDesc('external_score')->limit(6)->get(),
            'newest'=>Anime::publicVisible()->with('genres')->orderByDesc('created_at')->limit(8)->get(),
            'stats'=>['anime'=>Anime::publicVisible()->count()],
        ]);
    }
}
