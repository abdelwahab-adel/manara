<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class QuizResult extends Model {
    public $timestamps = false; const CREATED_AT='created_at'; const UPDATED_AT=null;
    protected $fillable = ['user_id','quiz_id','selected_answer','is_correct','points_earned','created_at'];
    protected $casts    = ['is_correct'=>'boolean','points_earned'=>'integer'];
    public function quiz() { return $this->belongsTo(Quiz::class); }
}
