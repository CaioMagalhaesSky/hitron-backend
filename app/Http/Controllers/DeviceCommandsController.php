<?php

namespace App\Http\Controllers;

use App\Models\DeviceCommands;
use Illuminate\Http\Request;

class DeviceCommandsController extends Controller
{
    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $data = DeviceCommands::with('type')->get();

            return response()->json($data, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
