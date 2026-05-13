<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class RecitationResult extends Model {
    public $timestamps = false;
    protected $fillable = ['session_id','ayah_id','ayah_number','original_text','recited_text','is_correct','score','word_diff'];
    protected $casts    = ['is_correct'=>'boolean','score'=>'float','word_diff'=>'array'];
}
