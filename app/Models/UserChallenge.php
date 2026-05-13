<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class UserChallenge extends Model {
    protected $fillable = ['user_id','challenge_id','current_value','is_completed','completed_at'];
    protected $casts    = ['is_completed'=>'boolean','completed_at'=>'datetime','current_value'=>'integer'];
    public function challenge() { return $this->belongsTo(Challenge::class); }
    public function user()      { return $this->belongsTo(User::class); }
}
