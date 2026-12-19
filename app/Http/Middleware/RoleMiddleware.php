<?php
namespace App\Http\Middleware; use Closure; use Illuminate\Http\Request; class RoleMiddleware { public function handle(Request $request, Closure $next, string ...$roles){ $user=$request->user(); if ($user && !$user->is_active) { \App\Core\Auth::logout(); abort(403); } abort_unless($user && in_array($user->role,$roles,true),403); return $next($request); } }
