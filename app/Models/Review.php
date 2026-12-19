<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; use Illuminate\Database\Eloquent\SoftDeletes; class Review extends Model { use SoftDeletes; protected $fillable=['villa_id','rating','review_text','reviewer_name','is_anonymous','is_visible']; protected $casts=['is_anonymous'=>'boolean','is_visible'=>'boolean']; public function villa(){return $this->belongsTo(Villa::class);} }
