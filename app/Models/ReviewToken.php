<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class ReviewToken extends Model { public $timestamps=false; protected $fillable=['villa_id','token','created_by','created_at','used_at','used_ip']; protected $casts=['created_at'=>'datetime','used_at'=>'datetime']; }
