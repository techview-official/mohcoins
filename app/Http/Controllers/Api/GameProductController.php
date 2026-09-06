<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GameProduct;

class GameProductController extends Controller
{
    public function index(Request $request){
        $game = $request->query('game');
        if(!$game){
            return response()->json([]);
        }
        $products = GameProduct::where('game', $game)
            ->active()
            ->get(['id', 'name', 'coin_cost', 'game_amount']);
        return response()->json($products);
    }    
}
