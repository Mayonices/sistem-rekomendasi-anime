<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
class UserManagementController extends Controller {
    public function index(Request $request): Response {
        $filters=$request->validate(['q'=>'nullable|string|max:100']);
        $query=User::where('role','user')->orderByDesc('created_at');
        if(!empty($filters['q'])){
            $term=$filters['q'];$query->where(fn($q)=>$q->where('name','like','%'.$term.'%')->orWhere('email','like','%'.$term.'%'));
        }
        return Inertia::render('admin/users', ['users'=>$query->paginate(20)->withQueryString(),'filters'=>$filters]);
    }
    public function toggle(Request $request,User $user): RedirectResponse {
        abort_unless($user->role==='user',403,'Akun admin tidak dapat diubah dari panel ini.');
        abort_if($request->user()->id===$user->id,403);
        $user->update(['is_active'=>!$user->is_active]);
        DB::table('admin_audit_logs')->insert(['admin_user_id'=>$request->user()->id,'action'=>'user.status',
            'entity_type'=>'users','entity_id'=>$user->id,
            'changes_json'=>json_encode(['is_active'=>$user->is_active]),'created_at'=>now()]);
        return back()->with('success','Status pengguna diperbarui.');
    }
}
