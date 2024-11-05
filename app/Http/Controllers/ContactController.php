<?php

namespace App\Http\Controllers;

use App\Models\Contacts;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        try{

            $user = auth()->user();

            $data = Contacts::where('from_user_id', $user->id)->with('from')->with('to')->with('status')->get();

            return response()->json($data, 200);

        }catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function delete($id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            Contacts::where('id', $id)->where('from_user_id', $user->id)->delete();

            return response()->json(true, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
