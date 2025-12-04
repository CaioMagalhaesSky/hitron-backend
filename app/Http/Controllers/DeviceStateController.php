<?php

namespace App\Http\Controllers;

use App\Models\DeviceState;
use Illuminate\Http\Request;

class DeviceStateController extends Controller
{
    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $data = DeviceState::get();

            return response()->json($data, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
