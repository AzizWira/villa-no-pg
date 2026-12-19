<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class AvailabilityBlock extends Model { protected $fillable=['villa_id','start_date','end_date','block_type','notes','status','created_by']; protected $casts=['start_date'=>'date','end_date'=>'date']; }
