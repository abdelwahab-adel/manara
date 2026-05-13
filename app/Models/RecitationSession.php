<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class RecitationSession extends Model {
    protected $fillable = ['user_id','surah_id','ayah_start','ayah_end','audio_path','audio_duration_seconds','transcribed_text','accuracy_score','word_accuracy','fluency_score','feedback_ar','is_analyzed'];
    protected $casts    = ['is_analyzed'=>'boolean','accuracy_score'=>'float','word_accuracy'=>'float','fluency_score'=>'float'];
    public function user()     { return $this->belongsTo(User::class); }
    public function results()  { return $this->hasMany(RecitationResult::class, 'session_id'); }
    public function mistakes() { return $this->hasMany(UserMistake::class, 'session_id'); }
}
