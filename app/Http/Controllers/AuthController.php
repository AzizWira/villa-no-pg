<?php
namespace App\Http\Controllers;
use App\Core\Auth; use Illuminate\Http\Request;
final class AuthController {
 public function show(){ if(Auth::check()) return redirect('/dashboard'); return view('auth.login'); }
 public function login(Request $request){ $credentials=$request->validate(['email'=>['required','email'],'password'=>['required','string']]); if(Auth::attempt($credentials['email'],$credentials['password'])){ $request->session()->regenerate(); flash('success','Selamat datang di dashboard N2K.'); return redirect('/dashboard'); } flash('error','Email atau kata sandi tidak sesuai.'); return back()->withInput($request->only('email')); }
 public function logout(Request $request){ Auth::logout(); return redirect('/'); }
}
