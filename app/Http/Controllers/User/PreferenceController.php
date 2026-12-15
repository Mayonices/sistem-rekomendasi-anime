<?php
namespace App\Http\Controllers\User;
use App\Http\Controllers\Controller;
use App\Services\Recommendation\RecommendationRefreshQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PreferenceController extends Controller {
    public function update(Request $request,RecommendationRefreshQueue $refresh): RedirectResponse {
        abort_unless($request->user()->role==='user',403);
        $data=$request->validate(['genre_ids'=>'required|array|min:1|max:5','genre_ids.*'=>'required|integer|distinct|exists:genres,id']);
        DB::transaction(function()use($request,$data){
            DB::table('user_genre_preferences')->where('user_id',$request->user()->id)->delete();
            foreach($data['genre_ids'] as $id) DB::table('user_genre_preferences')->insert([
                'user_id'=>$request->user()->id,'genre_id'=>$id,'preference_weight'=>1,'created_at'=>now(),'updated_at'=>now(),
            ]);
        });
        $queued = $refresh->dispatch((int) $request->user()->id);
        return back()->with('success', $queued
            ? 'Genre favorit disimpan. Rekomendasi sedang dijadwalkan.'
            : 'Genre favorit disimpan. Refresh otomatis belum dapat dijadwalkan. Hubungi Admin.');
    }
}
