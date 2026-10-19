<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        return response()->json([
            [
                'id' => 1,
                'item' => 'Keyboard',
                'status' => 'new',
            ],
            [
                'id' => 2,
                'item' => 'Mouse',
                'status' => 'processing',
            ],
        ]);
    }
}
