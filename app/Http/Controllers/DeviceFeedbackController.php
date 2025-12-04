<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogHelper;
use App\Models\DeviceFeedback;
use App\Models\Devices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeviceFeedbackController extends Controller
{
    public function create(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $validator = Validator::make($request->all(), [
                'device' => 'required',
                'function' => 'required',
                'name' => 'required',
                'type' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }

            $get = DeviceFeedback::where('device', $request->device)
                ->where('function', $request->function)->first();

            if ($get) {
                return response()->json([
                    'title'     => 'Não foi possível efetuar cadastro!',
                    'message'   => 'Porta de comunicação já cadastrada.'
                ], 401);
            }

            $device = Devices::where('id', $request->device)->first();

            if (!$device) {
                return response()->json([
                    'title'     => 'Não foi possível efetuar cadastro!',
                    'message'   => 'Dispositivo não localizado.'
                ], 401);
            }

            if ($device->owner != $user->id) {
                return response()->json([
                    'title'     => 'Acesso negado!',
                    'message'   => 'Você não tem permissão para adicionar portar neste dispositivo.'
                ], 401);
            }

            $array_create = [
                'device' => $request->device ? $request->device : false,
                'device_secondary' => $request->device_secondary ? $request->device_secondary : $request->device,
                'function' => $request->function ? $request->function : false,
                'name' => $request->name ? $request->name : false,
                'alias' => $request->alias ? $request->alias : false,
                'critical_alert' => $request->critical_alert ? $request->critical_alert : false,
                'type' => $request->type ? $request->type : false,
                'configuration' => $request->configuration ? json_encode($request->configuration) : false,
                'owner' => $user->id
            ];

            DeviceFeedback::create($array_create);

            ActivityLogHelper::create($user, 'Cadastrou uma nova porta no dispositivo.', request()->all());

            return response()->json([
                'title'     => 'Cadastro realizado!',
                'message'   => 'Porta de comunicação cadastrada com sucesso.'
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function list(Request $request, $device): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $device = Devices::where('id', $request->device)->first();


            if ($device->owner != $user->id) {
                return response()->json([
                    'title'     => 'Acesso negado!',
                    'message'   => 'Você não tem permissão para visualizar este dispositivo.'
                ], 401);
            }

            $feedback = DeviceFeedback::where('device', $device->id)->get();

            $data = [
                'device' => $device,
                'feedback' => $feedback
            ];

            return response()->json($data, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $device, $function): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $device = Devices::where('id', $device)->first();

            // if ($device->owner != $user->id) {
            //     return response()->json([
            //         'title'     => 'Acesso negado!',
            //         'message'   => 'Você não tem permissão para visualizar este dispositivo.'
            //     ], 401);
            // }

            // $device = Devices::where('device', $device->id)->first();

            $feedback = DeviceFeedback::where('device', $device->id)->where('function', $function)->first();

            if (!$feedback || !$function) {
                return response()->json([
                    'title'     => 'Não foi possível editar porta de comunicação!',
                    'message'   => 'Porta de comunicação não localizada.'
                ], 401);
            }

            // if ($device->device_type_id === 1 || $device->device_type_id === 2 || $device->device_type_id === 3) {
            //     $config = $feedback->configuration;
            // }else{
            //     $config = $request->configuration ? json_encode($request->configuration) : $feedback->configuration;
            // }

            $array_update = [
                'name' => $request->name ? $request->name : $feedback->name,
                'alias' => $request->alias ? $request->alias : $feedback->alias,
                'critical_alert' => $request->critical_alert,
                'type' => $request->type ? $request->type : $feedback->type,
                // 'configuration' => $config,
                'updated_by' => $user->id,
                'last_update' => now()
            ];

            DeviceFeedback::where('device', $device->id)->where('function', $function)->update($array_update);

            ActivityLogHelper::create($user, 'Editou a porta de comunicação do dispositivo.', request()->all());

            return response()->json([
                'title'     => 'Cadastro atualizado!',
                'message'   => 'Porta de comunicação atualizada com sucesso.'
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
