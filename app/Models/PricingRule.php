<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class PricingRule extends Model { public $timestamps=false; protected $fillable=['villa_id','weekday_price','weekend_price','weekend_days_json','updated_at']; protected $casts=['weekday_price'=>'decimal:2','weekend_price'=>'decimal:2','weekend_days_json'=>'array']; }
