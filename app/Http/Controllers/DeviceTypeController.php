<?php

namespace App\Http\Controllers;

use App\Models\DeviceType;
use Illuminate\Http\Request;

class DeviceTypeController extends Controller
{
    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
         
            $data = DeviceType::whereNull('deleted_at')->get();
         
            return response()->json($data, 200);
            
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
