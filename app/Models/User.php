<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory; use Illuminate\Foundation\Auth\User as Authenticatable; use Illuminate\Database\Eloquent\SoftDeletes;
class User extends Authenticatable { use HasFactory, SoftDeletes; protected $fillable=['name','email','password','role','whatsapp','avatar','is_active']; protected $hidden=['password']; protected $casts=['is_active'=>'boolean','password'=>'hashed']; }
