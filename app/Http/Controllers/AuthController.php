<?php

namespace App\Http\Controllers;

use App\Core\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class AuthController
{
    public function show()
    {
        if (Auth::check()) return redirect('/dashboard');
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email'=>['required','email'],'password'=>['required','string']]);
        $email = strtolower(trim($credentials['email']));
        $ip = $request->ip();
        $accountKey = 'n2k-login-account:'.hash('sha256',$email.'|'.$ip);
        $ipKey = 'n2k-login-ip:'.hash('sha256',(string)$ip);
        $wait = 0;
        if (RateLimiter::tooManyAttempts($accountKey,5)) $wait = RateLimiter::availableIn($accountKey);
        if (RateLimiter::tooManyAttempts($ipKey,30)) $wait = max($wait,RateLimiter::availableIn($ipKey));
        if ($wait > 0) {
            flash('error','Terlalu banyak percobaan login yang gagal. Coba kembali dalam '.$wait.' detik.');
            return back()->withInput(['email'=>$email]);
        }

        if (Auth::attempt($email,$credentials['password'])) {
            RateLimiter::clear($accountKey);
            $request->session()->regenerate();
            flash('success','Selamat datang di dashboard N2K.');
            return redirect('/dashboard');
        }

        RateLimiter::hit($accountKey,60);
        RateLimiter::hit($ipKey,60);
        flash('error','Email atau kata sandi tidak sesuai.');
        return back()->withInput(['email'=>$email]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        return redirect('/');
    }
}
