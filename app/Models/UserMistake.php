<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class UserMistake extends Model {
    public $timestamps = false; const CREATED_AT='created_at'; const UPDATED_AT=null;
    protected $fillable = ['session_id','user_id','ayah_id','wrong_word','correct_word','word_position','created_at'];
    public function ayah() { return $this->belongsTo(Ayah::class); }
}
