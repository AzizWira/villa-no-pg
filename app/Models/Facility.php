<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class Facility extends Model { protected $fillable=['name','icon','sort_order']; public function villas(){return $this->belongsToMany(Villa::class,'villa_facilities');} }
