<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class UserProgress extends Model {
    protected $fillable = ['user_id','surah_id','stage_id','is_completed','best_score','attempts','completed_at'];
    protected $casts    = ['is_completed'=>'boolean','best_score'=>'float','completed_at'=>'datetime'];
    public function surah() { return $this->belongsTo(Surah::class); }
    public function stage() { return $this->belongsTo(LearningStage::class); }
}
