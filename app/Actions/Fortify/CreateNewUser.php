<?php
namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    public function create(array $input): User
    {
        Validator::make($input, [
            'name'=>['required','string','max:150'],
            'email'=>['required','string','email','max:255','unique:users,email'],
            'password'=>['required',Password::defaults(),'confirmed'],
        ])->validate();
        // Username otomatis: URL profile tidak mengungkap alamat email lengkap.
        $base = Str::limit(Str::slug(Str::before($input['email'], '@')), 35, '') ?: 'otaku';
        do { $username = $base.'_'.Str::lower(Str::random(7)); } while (User::where('username', $username)->exists());
        return User::create([
            'name'=>$input['name'],'username'=>$username,'email'=>$input['email'],
            'password'=>$input['password'],'role'=>'user','is_active'=>true,'onboarding_status'=>'pending',
        ]);
    }
}
