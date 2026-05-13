<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Quiz extends Model {
    public $timestamps = false;
    protected $fillable = ['stage_id','question','choices','correct_answer_index','explanation','points'];
    protected $casts    = ['choices'=>'array','correct_answer_index'=>'integer','points'=>'integer'];
    public function stage() { return $this->belongsTo(LearningStage::class); }
}
