<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class SpecialPrice extends Model { protected $fillable=['villa_id','start_date','end_date','price','priority','notes','created_by']; protected $casts=['start_date'=>'date','end_date'=>'date','price'=>'decimal:2']; }
