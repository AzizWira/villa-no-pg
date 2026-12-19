<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class PartnerSubmission extends Model { protected $fillable=['partner_id','villa_id','submission_type','status','payload_json','decision_notes','reviewed_by','reviewed_at']; protected $casts=['payload_json'=>'array','reviewed_at'=>'datetime']; }
