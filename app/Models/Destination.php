<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class Destination extends Model { protected $fillable=['name','category','address','latitude','longitude','photo','sort_order','is_active']; protected $casts=['latitude'=>'float','longitude'=>'float','is_active'=>'boolean']; }
