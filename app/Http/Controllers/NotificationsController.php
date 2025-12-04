<?php

namespace App\Http\Controllers;

use App\Models\Notifications;
use App\Models\PushNotificationToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NotificationsController extends Controller
{
    public function registerToken(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $validator = Validator::make($request->all(), [
                'token' => 'required',
                'device' => 'required',
                'model_name' => 'required',
                'system_name' => 'required',
                'system_version' => 'required'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }

            $tokens = PushNotificationToken::where('token', $request->token)->get();

            if (count($tokens) > 0) {
                PushNotificationToken::where('token', $request->token)->update([
                    'user_id' => $user->id,
                ]);
            } else {
                PushNotificationToken::create([
                    'user_id' => $user->id,
                    'token' => $request->token,
                    'device' => $request->device,
                    'model_name' => $request->model_name,
                    'system_name' => $request->system_name,
                    'system_version' => $request->system_version,
                ]);
            }




            return response()->json([
                'title'     => 'Token registrado!',
                'message'   => 'Token registrado com sucesso'
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $queryStrings = $request->except($this->requestExcept);

            $limit = $request->input('limit') ?: '10';
            $order_by = $request->input('order_by') ?: 'id';
            $order = $request->input('order') ?: 'desc';
            $page = $request->input('page') ?: '1';

            $query = Notifications::query()->where('to_user_id', $user->id);

            $query->orderBy($order_by, $order);

            return response()->json($query->paginate($limit), 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function index(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $data = Notifications::where('to_user_id', $user->id)->where('id', $id)->first();

            return response()->json($data, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
