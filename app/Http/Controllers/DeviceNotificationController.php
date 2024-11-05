<?php

namespace App\Http\Controllers;

use App\Models\DeviceNotification;
use App\Models\DeviceNotificationConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeviceNotificationController extends Controller
{
    public function list(Request $request, $device): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $queryStrings = $request->except($this->requestExcept);

            $limit = $request->input('limit') ?: '10';
            $order_by = $request->input('order_by') ?: 'id';
            $order = $request->input('order') ?: 'desc';
            $page = $request->input('page') ?: '1';

            $query = DeviceNotification::query()->where('device', $device);

            if ($request->device_feedback_id) {
                $query->whereJsonContains('notification', ['device_feedback_id' => intval($request->device_feedback_id)]);
            }

            // $query->whereJsonHas('notification', 'label');
            $query->whereRaw('notification->>"$.label" IS NOT NULL');


            $query->orderBy($order_by, $order);

            return response()->json($query->paginate($limit), 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function create_configuration(Request $request, $device): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $config = DeviceNotificationConfiguration::where('device', $device)
                ->where('user', $user->id)
                // ->whereJsonContains('configuration', ['device_feedback_id' => intval($request->configuration['device_feedback_id'])])
                // ->whereJsonContains('configuration->notifications', ['status' => intval($request->configuration['notifications']['status'])])
                ->where('feedback', intval($request->configuration['device_feedback_id']))
                ->where('status', intval($request->configuration['notifications']['status']) === 1 ? 'on' : 'off')
                ->first();



            if ($config) {

                DeviceNotificationConfiguration::where('id', $config->id)->update([
                    'configuration' => json_encode($request->configuration),
                    'feedback' => intval($request->configuration['device_feedback_id']),
                    'status' => intval($request->configuration['notifications']['status']) === 1 ? 'on' : 'off',
                    'notification' => $request->configuration['notifications']['notification']
                ]);
            } else {

                $data = DeviceNotificationConfiguration::create([
                    'user' => $user->id,
                    'device' => $device,
                    'configuration' => json_encode($request->configuration),
                    'feedback' => intval($request->configuration['device_feedback_id']),
                    'status' => intval($request->configuration['notifications']['status']) === 1 ? 'on' : 'off',
                    'notification' => $request->configuration['notifications']['notification']
                ]);
            }



            return response()->json([
                'title'     => 'Cadastro realizado!',
                'message'   => 'Configuração criada com sucesso',
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update_configuration(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $config = DeviceNotificationConfiguration::where('id', $id)
                ->where('user', $user->id)->get();

            if (!$config) {
                return response()->json([
                    'title'     => 'Não foi possível criar configuração!',
                    'message'   => 'Configuração já existente para o dispositivo.'
                ], 401);
            }

            $update = DeviceNotificationConfiguration::where('id', $id)->update([
                'configuration' => json_encode($request->configuration),
                'feedback' => intval($request->configuration['device_feedback_id']),
                'status' => intval($request->configuration['notifications']['status']) === 1 ? 'on' : 'off',
                'notification' => $request->configuration['notifications']['notification']
            ]);

            $data = DeviceNotificationConfiguration::where('id', $id)
                ->where('user', $user->id)->first();

            return response()->json([
                'title'     => 'Cadastro atualizado!',
                'message'   => 'Configuração atualizada com sucesso',
                'data'      => $data
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show_configuration(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $config = DeviceNotificationConfiguration::where('device', $id)
                ->where('user', $user->id)->get();

            // if (!$config) {
            //     return response()->json([
            //         'title'     => 'Não foi possível exibir configuração!',
            //         'message'   => 'Verifique os acessos e tente novamente.'
            //     ], 401);
            // }

            return response()->json($config, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
