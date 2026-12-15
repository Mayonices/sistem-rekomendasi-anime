<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
class CreateAnimeAdmin extends Command {
    protected $signature='anime:create-admin';
    protected $description='Buat administrator pertama lewat CLI (bukan lewat registrasi publik)';
    public function handle(): int {
        $name=$this->ask('Nama administrator');
        $email=$this->ask('Alamat email');
        $password=$this->secret('Password kuat (minimum 12 karakter)');
        $confirm=$this->secret('Ulangi password');
        $data=compact('name','email','password');$data['password_confirmation']=$confirm;
        $check=Validator::make($data,['name'=>'required|string|max:150', 'email'=>'required|email|unique:users,email',
            'password'=>['required','confirmed',Password::min(12)->mixedCase()->numbers()]]);
        if($check->fails()) {$this->error($check->errors()->first());return self::FAILURE;}
        $username='admin_'.Str::lower(Str::random(10));
        User::create(['name'=>$name,'username'=>$username,'email'=>$email,'password'=>$password,'role'=>'admin','is_active'=>true]);
        $this->info('Akun admin berhasil dibuat.'); return self::SUCCESS;
    }
}
