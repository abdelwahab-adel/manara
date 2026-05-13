<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class UserBadge extends Model {
    public $timestamps = false; const CREATED_AT='earned_at'; const UPDATED_AT=null;
    protected $fillable = ['user_id','badge_type','earned_at','metadata'];
    protected $casts    = ['metadata'=>'array','earned_at'=>'datetime'];
    public function user() { return $this->belongsTo(User::class); }
}
