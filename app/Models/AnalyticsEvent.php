<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class AnalyticsEvent extends Model { public $timestamps=false; protected $fillable=['event_name','villa_id','visitor_token','metadata_json','created_at']; protected $casts=['metadata_json'=>'array','created_at'=>'datetime']; }
