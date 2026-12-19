<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class OtaLink extends Model { protected $table='ota_links'; protected $fillable=['villa_id','platform_name','url','icon','sort_order','is_active']; protected $casts=['is_active'=>'boolean']; }
