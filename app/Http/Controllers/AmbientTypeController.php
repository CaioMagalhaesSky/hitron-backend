<?php

namespace App\Http\Controllers;

use App\Models\AmbientType;
use Illuminate\Http\Request;

class AmbientTypeController extends Controller
{
    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $data = AmbientType::get();

            return response()->json($data, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
