<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $fillable = ['key', 'type', 'value'];

    public function serValueAttribute($value) {
        $this->attributes['value'] = Crypt::encryptString($value);
    }

    public function getValueAttribute($value) {
        try {
            return Crypt::decryptString($value);
        } catch (\Exception $e) {
            return $value;
        }
    }

    public static function get($key, $default = null){
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public static function set($key, $value, $type = 'general'):void {
        static::updateOrCreate(['key' => $key], ['value' => $value, 'type' => $type]);
    }
}
