<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GameProduct extends Model
{
    use HasFactory;
    protected $fillable = [
        'game', 'name', 'game_amount', 'coin_cost', 'usd_cost', 'is_active'
    ];
    protected $casts = [
        'game_amount'   => 'integer',
        'coin_cost'     => 'integer',
        'usd_cost'      => 'decimal:2',
        'is_active'     => 'boolean',
    ];
    public function scopeActive($query){
        return $query->where('is_active', true);
    }
}
