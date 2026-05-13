<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Challenge extends Model {
    protected $fillable = ['title','description','challenge_type','target_value','points_reward','badge_reward','is_active','start_date','end_date'];
    protected $casts    = ['is_active'=>'boolean','start_date'=>'datetime','end_date'=>'datetime','target_value'=>'integer'];
    public function participants() { return $this->hasMany(UserChallenge::class); }
}
