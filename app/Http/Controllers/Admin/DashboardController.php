<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
class DashboardController extends Controller {
    public function index(): Response {
        return Inertia::render('admin/dashboard',[
            'stats'=>['anime'=>Anime::count(),'published'=>Anime::publicVisible()->count(),
                'users'=>User::where('role','user')->count(),'ratings'=>DB::table('user_ratings')->count(),
                'recommendations'=>DB::table('recommendations')->count()],
            'recentRuns'=>DB::table('model_runs')->orderByDesc('created_at')->limit(5)->get(),
        ]);
    }
}
