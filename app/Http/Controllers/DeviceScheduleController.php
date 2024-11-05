<?php

namespace App\Http\Controllers;

use App\Models\Devices;
use App\Models\DeviceSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeviceScheduleController extends Controller
{
    public function create(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $validator = Validator::make($request->all(), [
                'device' => 'required',
                'description' => 'required',
                'command' => 'required',
                'configuration' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }

            $device = Devices::where('id', $request->device)->whereNull('deleted_at')->first();

            if ($device->owner !== $user->id) {
                return response()->json([
                    'title'     => 'Não foi possível criar agendamento!',
                    'message'   => 'Você não possui acesso à este dispositivo.'
                ], 401);
            }

            $schedule = DeviceSchedule::create([
                'device' => $request->device,
                'description' => $request->description,
                'command' => $request->command,
                'time' => $request->configuration['time'],
                'configuration' => json_encode($request->configuration),
                'owner' => $user->id
            ]);

            return response()->json([
                'title'     => 'Agendamento criado!',
                'message'   => 'Agendamento criado e será executado seguindo as configurações enviadas',
                'data'      => $schedule
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show(Request $request, $schedule): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $schedule = DeviceSchedule::where('id', $schedule)->where('owner', $user->id)->with('device')->first();

            return response()->json($schedule, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $schedules = DeviceSchedule::whereNull('deleted_at')->where('owner', $user->id)->with('device')->get();

            return response()->json($schedules, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $schedule_id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $schedule = DeviceSchedule::where('id', $schedule_id)->where('owner', $user->id)->first();

            if (!$schedule) {
                return response()->json([
                    'title'     => 'Não foi possível editar agendamento!',
                    'message'   => 'Você não possui acesso à este dispositivo.'
                ], 401);
            }

            $array_update = [
                'description' => $request->description ? $request->description : $schedule->description,
                'command' => $request->command ? $request->command : $schedule->command,
                'configuration' => $request->configuration ? json_encode($request->configuration) : $schedule->configuration,
                'updated_by' => $user->id
            ];

            DeviceSchedule::where('id', $schedule_id)->update($array_update);

            $schedule = DeviceSchedule::where('id', $schedule_id)->where('owner', $user->id)->first();

            return response()->json([
                'title'     => 'Agendamento atualizado!',
                'message'   => 'Agendamento atualizado e será executado seguindo as configurações enviadas',
                'data'      => $schedule
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function delete(Request $request, $schedule_id): \Illuminate\Http\JsonResponse
    {
        try{
            $user = auth()->user();

            $schedule = DeviceSchedule::where('id', $schedule_id)->where('owner', $user->id)->first();

            if (!$schedule) {
                return response()->json([
                    'title'     => 'Não foi possível excluir agendamento!',
                    'message'   => 'Você não possui acesso à este dispositivo.'
                ], 401);
            }

            DeviceSchedule::where('id', $schedule_id)->update([
                'deleted_at' => now()
            ]);

            return response()->json([
                'title'     => 'Agendamento excluído!',
                'message'   => 'Agendamento excluído e não será mais executado.',
            ], 200);
        }catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
