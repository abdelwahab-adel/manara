<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Ayah extends Model {
    public $timestamps = false;
    protected $fillable = ['surah_id','number','text_ar','text_simple','tafseer','gharib_words','audio_url'];
    protected $casts    = ['gharib_words'=>'array'];
    public function surah()    { return $this->belongsTo(Surah::class); }
    public function mistakes() { return $this->hasMany(UserMistake::class); }
}
