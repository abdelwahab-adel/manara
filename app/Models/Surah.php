<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Surah extends Model {
    public $timestamps = false;
    protected $fillable = ['number','name_ar','name_en','total_ayahs','revelation_type','order_revealed','description'];
    public function ayahs()          { return $this->hasMany(Ayah::class)->orderBy('number'); }
    public function learningStages() { return $this->hasMany(LearningStage::class)->orderBy('stage_number'); }
    public function userProgress()   { return $this->hasMany(UserProgress::class); }
}
