<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogHelper;
use App\Models\AmbientDevices;
use App\Models\Ambients;
use App\Models\Devices;
use App\Models\Groups;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class AmbientController extends Controller
{
    public function create(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $validator = Validator::make($request->all(), [
                'ambient_type_id' => 'required',
                'name' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }

            $ambient = Ambients::create([
                'user_id' => $user->id,
                'name' => $request->name,
                'ambient_status_id' => 1,
                'ambient_type_id' => $request->ambient_type_id,
                'configuration' => json_encode($request->configuration),
                'owner' => $user->id
            ]);

            foreach ($request->devices as $device) {
                $get = AmbientDevices::where('device_id', $device)
                    ->where('ambient_id', $ambient->id)
                    ->whereNull('deleted_at')->get();

                if (count($get) === 0) {

                    $get_device = Devices::where('id', $device)->whereNull('deleted_at')->get();

                    if ($get_device) {
                        AmbientDevices::create([
                            'ambient_id' => $ambient->id,
                            'device_id' => $device,
                            'owner' => $user->id
                        ]);
                    }
                }
            }

            ActivityLogHelper::create($user, 'Cadastrou um novo ambiente.', request()->all());

            $data = Ambients::where('id', $ambient->id)
                ->with('ambient_status')
                ->with('ambient_type')
                ->with('devices.device')
                ->get();

            return response()->json([
                'title' => 'Cadastro realizado!',
                'message' => 'Ambiente cadastrado com sucesso.',
                'data' => $data
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    // public function list(Request $request): \Illuminate\Http\JsonResponse
    // {
    //     try {
    //         $user = auth()->user();

    //         $ambients = Ambients::where('user_id', $user->id)
    //             ->whereNull('deleted_at')
    //             ->where('ambient_status_id', 1)
    //             ->with('ambient_status')
    //             ->with('ambient_type')
    //             ->with('devices.device.feedback')
    //             ->get();



    //         $groups = Groups::whereNull('deleted_at');
    //         $groups->whereJsonContains('configuration->rules', ['users' => $user->id]);
    //         $groups = $groups->get();

    //         $week = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];


    //         foreach ($groups as $group) {

    //             foreach ($group->configuration->rules->days as $day) {
    //                 if ($day->day === $week[date('w')]) {

    //                     $startTime = strtotime($group->configuration->rules->days[0]->hour[0]);
    //                     $endTime = strtotime($group->configuration->rules->days[0]->hour[1]);
    //                     $currentTime = strtotime(date('H:i'));

    //                     if (
    //                         ($startTime < $endTime &&
    //                             $currentTime >= $startTime &&
    //                             $currentTime <= $endTime
    //                         ) || ($startTime > $endTime && ($currentTime >= $startTime || $currentTime <= $endTime))
    //                     ) {
    //                         $ambient = Ambients::where('id', $group->ambient_id)->with('ambient_status')
    //                             ->with('ambient_type')
    //                             ->with('devices.device.feedback')->first();

    //                         $ambients[] = $ambient;
    //                     } else {
    //                         //blocked by time
    //                     }
    //                 }
    //             }
    //         }

    //         return response()->json($ambients, 200);
    //     } catch (\Exception $e) {
    //         return response()->json(['message' => $e->getMessage()], 500);
    //     }
    // }

    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $ambients = Ambients::where('user_id', $user->id)
                ->whereNull('deleted_at')
                ->where('ambient_status_id', 1)
                ->with('ambient_status')
                ->with('ambient_type')
                ->with('devices.device')
                ->get();

            $groups = Groups::whereNull('deleted_at')
                ->whereJsonContains('configuration->rules', ['users' => $user->id])
                ->get();

            $week = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

            $currentTime = strtotime(date('H:i'));

            foreach ($groups as $group) {
                foreach ($group->configuration->rules->days as $day) {
                    if ($day->day === $week[date('w')]) {
                        $startTime = strtotime($day->hour[0]);
                        $endTime = strtotime($day->hour[1]);

                        if (
                            ($startTime < $endTime && $currentTime >= $startTime && $currentTime <= $endTime) ||
                            ($startTime > $endTime && ($currentTime >= $startTime || $currentTime <= $endTime))
                        ) {
                            $ambient = $ambients->firstWhere('id', $group->ambient_id);

                            if (!$ambient) {
                                $ambient = Ambients::where('id', $group->ambient_id)
                                    ->with('ambient_status')
                                    ->with('ambient_type')
                                    ->with('devices.device')
                                    ->first();

                                if ($ambient) {
                                    $ambients->push($ambient);
                                }
                            }
                        } else {
                            // blocked by time
                        }
                    }
                }
            }

            return response()->json($ambients, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }


    public function show(Request $request, $ambient_id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $ambient = Ambients::where('user_id', $user->id)
                ->where('id', $ambient_id)
                ->with('ambient_status')
                ->with('ambient_type')
                ->with('devices.device')
                ->first();

            return response()->json($ambient, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $ambient_id): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $ambient = Ambients::where('user_id', $user->id)
                ->where('id', $ambient_id)
                ->first();

            if (!$ambient) {
                return response()->json([
                    'title'     => 'Ambiente não localizado!',
                    'message'   => 'Verfique as permissões e tente novamente.'
                ], 401);
            }

            if ($ambient->deleted_at !== null || $ambient->ambient_status_id === 3 || $ambient->ambient_status_id === 2) {
                return response()->json([
                    'title'     => 'Ambiente excluído!',
                    'message'   => 'Não é possível alterar dados de um ambiente excluído.'
                ], 401);
            }

            $array_update = [
                'name' => $request->name ? $request->name : $ambient->name,
                'ambient_status_id' => $request->ambient_status_id ? $request->ambient_status_id : $ambient->ambient_status_id,
                'ambient_type_id' => $request->ambient_type_id ? $request->ambient_type_id : $ambient->ambient_type_id,
                'configuration' => $request->configuration ? json_encode($request->configuration) : $ambient->configuration,
                'updated_by' => $user->id,
            ];

            $update = Ambients::where('id', $ambient_id)->update($array_update);

            AmbientDevices::where('ambient_id', $ambient_id)->update([
                'deleted_at' => now(),
                'updated_by' => $user->id
            ]);



            foreach ($request->devices as $device) {
                $get = AmbientDevices::where('device_id', $device)
                    ->where('ambient_id', $ambient_id)
                    ->first();

                if (!$get) {
                    AmbientDevices::create([
                        'ambient_id' => $ambient_id,
                        'device_id' => $device,
                        'owner' => $user->id
                    ]);
                } else {

                    AmbientDevices::where('id', $get->id)->update([
                        'deleted_at' => null,
                        'updated_by' => $user->id
                    ]);
                }
            }

            ActivityLogHelper::create($user, 'Atualizou um ambiente.', request()->all());

            $data = Ambients::where('user_id', $user->id)
                ->where('id', $ambient_id)
                ->with('ambient_status')
                ->with('ambient_type')
                ->with('devices.device')
                ->first();

            return response()->json([
                'title' => 'Ambiente atualizado!',
                'message' => 'Ambiente atualizado com sucesso.',
                'data' => $data
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function delete($ambient_id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $ambient = Ambients::where('user_id', $user->id)
                ->where('id', $ambient_id)->first();

            if (!$ambient_id) {
                return response()->json([
                    'title'     => 'Ambiente não localizado!',
                    'message'   => 'Verfique as permissões e tente novamente.'
                ], 401);
            }

            if ($ambient->deleted_at !== null || $ambient->ambient_status_id === 3) {
                return response()->json([
                    'title'     => 'Ambiente excluído!',
                    'message'   => 'Não é possível alterar dados de um ambiente excluído.'
                ], 401);
            }

            Ambients::where('id', $ambient_id)->update([
                'updated_at' => now(),
                'deleted_at' => now(),
                'ambient_status_id' => 3,
                'updated_by' => $user->id
            ]);


            ActivityLogHelper::create($user, 'Excluiu um ambiente.', request()->all());

            $ambient = Ambients::where('user_id', $user->id)
                ->where('id', $ambient_id)
                ->with('ambient_status')
                ->with('ambient_type')
                ->with('devices.device')
                ->first();

            return response()->json([
                'title'     => 'Ambiente excluído!',
                'message'   => 'Ambiente excluído com sucesso.',
                'data'      => $ambient
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function activate($ambient_id): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $ambient = Ambients::where('user_id', $user->id)
                ->where('id', $ambient_id)->first();

            if (!$ambient) {
                return response()->json([
                    'title'     => 'Ambiente não localizado!',
                    'message'   => 'Verfique as permissões e tente novamente.'
                ], 401);
            }

            if ($ambient->deleted_at === null || $ambient->ambient_status_id !== 3) {
                return response()->json([
                    'title'     => 'Não foi possível ativar ambiente!',
                    'message'   => 'O ambiente precisa estar desativado.'
                ], 401);
            }

            Ambients::where('id', $ambient_id)->update([
                'updated_at' => now(),
                'deleted_at' => null,
                'ambient_status_id' => 1,
                'updated_by' => $user->id
            ]);

            ActivityLogHelper::create($user, 'Reativou um ambiente.', request()->all());

            $ambient = Ambients::where('user_id', $user->id)
                ->where('id', $ambient_id)
                ->with('ambient_status')
                ->with('ambient_type')
                ->with('devices.device')
                ->first();

            return response()->json([
                'title'     => 'Ambiente reativado!',
                'message'   => 'Ambiente reativado com sucesso.',
                'data'      => $ambient
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function get(Request $request, $ambient_id): \Illuminate\Http\JsonResponse
    {
        try {

            $data = Ambients::where('id', $ambient_id)
                ->with('ambient_status')
                ->with('ambient_type')
                ->with('devices.device.feedback')
                ->get();


            return response()->json($data, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
