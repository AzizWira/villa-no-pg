<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class Category extends Model { protected $fillable=['name','slug','description','sort_order']; public function villas(){return $this->belongsToMany(Villa::class,'villa_categories');} }
