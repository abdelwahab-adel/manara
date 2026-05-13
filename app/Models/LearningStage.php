<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class LearningStage extends Model {
    public $timestamps = false;
    protected $fillable = ['surah_id','stage_number','title','ayah_start','ayah_end','description','points_reward'];
    public function surah()   { return $this->belongsTo(Surah::class); }
    public function quizzes() { return $this->hasMany(Quiz::class, 'stage_id'); }
}
