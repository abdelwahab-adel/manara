<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class User extends Model {
    protected $fillable = ['name','email','phone','password_hash','otp_code','otp_expires_at','is_verified','is_active','streak_count','longest_streak','last_activity_date','total_points','fcm_token'];
    protected $hidden   = ['password_hash','otp_code'];
    protected $casts    = ['is_verified'=>'boolean','is_active'=>'boolean','streak_count'=>'integer','longest_streak'=>'integer','total_points'=>'integer','otp_expires_at'=>'datetime','last_activity_date'=>'datetime'];
    public function recitationSessions() { return $this->hasMany(RecitationSession::class); }
    public function progress()           { return $this->hasMany(UserProgress::class); }
    public function badges()             { return $this->hasMany(UserBadge::class); }
    public function quizResults()        { return $this->hasMany(QuizResult::class); }
    public function challenges()         { return $this->hasMany(UserChallenge::class); }
}
