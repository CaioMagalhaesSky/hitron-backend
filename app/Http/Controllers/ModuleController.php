<?php

namespace App\Http\Controllers;

use App\Helpers\Notifications;
use App\Models\AmbientDevices;
use App\Models\DeviceConfiguration;
use App\Models\DeviceFeedback;
use App\Models\DeviceNotification;
use App\Models\Devices;
use App\Models\DeviceSpool;
use App\Models\DeviceStatus;
use App\Models\Groups;
use DateTime;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;

class ModuleController extends Controller
{
    public function listen_test(Request $request, $mac_address)
    {
        try {
            $device = Devices::where('mac_address', $mac_address)->whereNull('deleted_at')->with('device_type')->first();

            if ($device) {
                $users = Notifications::getUsersInGroup($device);
                $users[] = $device->owner;
                $users = array_unique($users);
                var_dump($users);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }


    public function oldRoute(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            echo 'here';
            exit();
            $device = Devices::where('mac_address', $request->macs)->whereNull('deleted_at')->with('device_type')->first();

            $users = Notifications::getUsersInGroup($device);
            $users[] = $device->owner;
            $users = array_unique($users);

            // dd($users);

            if (!$device) {
                return response()->json([
                    'title' => 'Dispositivo não localizado',
                    'message' => 'Verifique as informações e tente novamente.'
                ], 401);
            }

            $params = DeviceConfiguration::where('device', $device->id)->first();

            if ($params) {
                $config = $params->configuration;

                if (isset($config->ip)) {
                    if ($config->ip !== request()->ip()) {
                        return response()->json([
                            'title' => 'Acesso não autorizado!',
                            'message' => 'O endereço de ip foi bloqueado.'
                        ], 401);
                    }
                }

                if (isset($config->enabled)) {
                    if ($config->enabled === false) {
                        return response()->json([
                            'title' => 'Acesso não autorizado!',
                            'message' => 'Dispositivo desabilitado.'
                        ], 401);
                    }
                }
            }

            $device_error = 0;
            $has_critical = 0;

            if (isset($device->device_type->feedback)) {

                // PAINEIS
                $data = $request->all();

                foreach ($data as $key => $value) {

                    if ($key === 'status') {
                        $d = DeviceFeedback::where('device', $device->id)->first();
                        $key = $d->function;
                    }

                    $feed = DeviceFeedback::where('function', $key)->where('device', $device->id)->first();

                    if ($feed) {

                        if ($feed->critical_alert && $feed->configuration) {
                            $has_critical = 1;
                            $key = array_search($value, array_column($feed->configuration->status, 'value'));
                            if ($key) {
                                if ($feed->configuration->status[$key]->alert === true) {
                                    $device_error = 1;
                                    $error_name = $feed->configuration->status[$key]->name;
                                }
                            }
                        }

                        DeviceFeedback::where('id', $feed->id)->update([
                            'value' => $value,
                            'status' => $value,
                        ]);

                        if ($feed->configuration) {
                            $notification_label = '';

                            if (isset($feed->configuration->notifications) && $feed->configuration->notifications !== false) {
                                $notifications_value = array_column($feed->configuration->notifications, 'value');
                                $notifications_found = array_search($value, $notifications_value);
                                $notification_label = str_replace("{device_name}", $feed->alias ? $feed->alias : $feed->name, $feed->configuration->notifications[$notifications_found]->label);
                            }

                            if ($feed->configuration->value_type) {
                                switch ($feed->configuration->value_type) {
                                    default:
                                        //Envia comando somente se status for diferente do atual
                                        if ($value !== $feed->value) {
                                            DeviceNotification::create([
                                                'device' => $device->id,
                                                'device_type' => $device->device_type_id,
                                                'device_status' => $value,
                                                'notification' => json_encode([
                                                    'device_feedback_id' => $feed->id,
                                                    'label' => $notification_label ? $notification_label : ''
                                                ]),
                                            ]);


                                            if ($notification_label) {
                                                Notifications::sendNotificationToUser($device->id, $feed->id, $value, $notification_label ? $notification_label : '', $users, [
                                                    'device_feedback_id' => $feed->id,
                                                    'device' => $device->name,
                                                    'feed_name' => $feed->name,
                                                    'label' => $notification_label ? $notification_label : ''
                                                ]);
                                            }
                                        }
                                        break;

                                    case 'temperature':
                                        //Salva temperatura a cada 5 minutos
                                        $n = DeviceNotification::where('device', $device->id)
                                            ->whereJsonContains('notification', ['device_feedback_id' => $feed->id])
                                            ->where('created_at', '>=', \Carbon\Carbon::now()->subMinutes(20))
                                            ->get();

                                        if (count($n) === 0) {
                                            DeviceNotification::create([
                                                'device' => $device->id,
                                                'device_type' => $device->device_type_id,
                                                'device_status' => $value,
                                                'notification' => json_encode([
                                                    'device_feedback_id' => $feed->id,
                                                    'label' => 'Temperatura do sensor em ' . $value . ' ºC'
                                                ])
                                            ]);

                                            if ($notification_label) {
                                                Notifications::sendNotificationToUser($device->id, $feed->id, $value, $notification_label, $users, [
                                                    'device_feedback_id' => $feed->id,
                                                    'device' => $device->name,
                                                    'feed_name' => $feed->name,
                                                    'label' => $notification_label ? $notification_label : ''
                                                ]);
                                            }
                                        }
                                        break;
                                }
                            }
                        }
                    }
                }
            } else {
            }


            $spool = DeviceSpool::where('mac_address', $device->mac_address)->where('created_at', '>=', \Carbon\Carbon::now()->subMinutes(1))->get();

            $array_command = [];

            foreach ($spool as $c) {
                $array_command[] = '_#_' . $c->command . '_$_';
            }

            DeviceSpool::where('mac_address', $device->mac_address)->delete();


            if ($has_critical === 1) {
                Devices::where('id', $device->id)->update([
                    'error' => $device_error ? 1 : 0,
                    'error_name' => $device_error ? $error_name : '',
                    'updated_at' => now()
                ]);

                DeviceFeedback::where('device', $device->id)->update([
                    'error' => $device_error ? 1 : 0,
                    'error_name' => $device_error ? $error_name : ''
                ]);
            } else {
                Devices::where('id', $device->id)->update([
                    'updated_at' => now()
                ]);
            }


            return response()->json([
                'result' => 1,
                'response' => $array_command
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }


public function listen(Request $request, $mac_address): \Illuminate\Http\JsonResponse
    {
        try {
           // Busca o dispositivo pelo endereço MAC com eager loading para obter o tipo do dispositivo
            $device = Devices::where('mac_address', $mac_address)
                ->whereNull('deleted_at')
                ->with('device_type')
                ->first();

            if (!$device) {
                return response()->json([
                    'title' => 'Dispositivo não localizado',
                    'message' => 'Verifique as informações e tente novamente.'
                ], 401);
            }

            // Obtém os usuários associados ao dispositivo
            $users = Notifications::getUsersInGroup($device);
            $users[] = $device->owner;
            $users = array_unique($users);

            // Verifica as configurações do dispositivo
            $params = DeviceConfiguration::where('device', $device->id)->first();

            if ($params) {
                $config = $params->configuration;

                if (isset($config->ip) && $config->ip !== request()->ip()) {
                    return response()->json([
                        'title' => 'Acesso não autorizado!',
                        'message' => 'O endereço de IP foi bloqueado.'
                    ], 401);
                }

                if (isset($config->enabled) && !$config->enabled) {
                    return response()->json([
                        'title' => 'Acesso não autorizado!',
                        'message' => 'Dispositivo desabilitado.'
                    ], 401);
                }
            }

              // Inicializa variáveis para controle de erros e alertas críticos
            $device_error = 0;
            $has_critical = 0;

            if (isset($device->device_type->feedback)) {
                // PAINEIS
                $data = $request->all();

                foreach ($data as $key => $value) {

                    if ($key === 'status' || $key === 'BTN1' && $device->device_type_id === 2 || $key === 'BTN1' && $device->device_type_id === 1 || $key === 'BTN1' && $device->device_type_id === 3) {
                        $d = DeviceFeedback::where('device', $device->id)->first();
                        $key = $d->function;
                    }

                    $feed = DeviceFeedback::where('function', $key)->where('device', $device->id)->first();

                    if ($feed) {

                        if ($feed->critical_alert && $feed->configuration) {
                            $has_critical = 1;
                            $key = array_search($value, array_column($feed->configuration->status, 'value'));
                            if ($key) {
                                if ($feed->configuration->status[$key]->alert === true) {
                                    $device_error = 1;
                                    $error_name = $feed->configuration->status[$key]->name;
                                }
                            }
                        }

                        DeviceFeedback::where('id', $feed->id)->update([
                            'value' => $value,
                            'status' => $value ? $value : 0,
                        ]);

                        if ($feed->configuration) {
                            $notification_label = '';

                            if (isset($feed->configuration->notifications) && $feed->configuration->notifications !== false) {
                                $notifications_value = array_column($feed->configuration->notifications, 'value');
                                $notifications_found = array_search($value, $notifications_value);
                                $notification_label = str_replace("{device_name}", $feed->alias ? $feed->alias : $feed->name, $feed->configuration->notifications[$notifications_found]->label);
                            }

                            if ($feed->configuration->value_type) {
                                switch ($feed->configuration->value_type) {
                                    default:
                                        //Envia comando somente se status for diferente do atual
                                        if ($value !== $feed->value) {
                                            DeviceNotification::create([
                                                'device' => $device->id,
                                                'device_type' => $device->device_type_id,
                                                'device_status' => $value,
                                                'notification' => json_encode([
                                                    'device_feedback_id' => $feed->id,
                                                    'label' => $notification_label ? $notification_label : ''
                                                ]),
                                            ]);


                                            if ($notification_label) {
                                                Notifications::sendNotificationToUser($device->id, $feed->id, $value, $notification_label ? $notification_label : '', $users, [
                                                    'device_feedback_id' => $feed->id,
                                                    'device' => $device->name,
                                                    'feed_name' => $feed->name,
                                                    'label' => $notification_label ? $notification_label : ''
                                                ]);
                                            }
                                        }
                                        break;

                                    case 'temperature':
                                        //Salva temperatura a cada 5 minutos
                                       $n = DeviceNotification::where('device', $device->id)
                                            ->whereJsonContains('notification', ['device_feedback_id' => $feed->id])
                                            ->where('created_at', '>=', \Carbon\Carbon::now()->subMinutes(20))
                                            ->get();
 
                                        if (count($n) === 0) {
                                            DeviceNotification::create([
                                                'device' => $device->id,
                                                'device_type' => $device->device_type_id,
                                                'device_status' => $value,
                                                'notification' => json_encode([
                                                    'device_feedback_id' => $feed->id,
                                                    'label' => 'Temperatura do sensor em ' . $value . ' ºC'
                                                ])
                                            ]);

                                            if ($notification_label) {
                                                Notifications::sendNotificationToUser($device->id, $feed->id, $value, $notification_label, $users, [
                                                    'device_feedback_id' => $feed->id,
                                                    'device' => $device->name,
                                                    'feed_name' => $feed->name,
                                                    'label' => $notification_label ? $notification_label : ''
                                                ]);
                                            }
                                        }
                                        break;
                                }
                            }
                        }
                    }
                }
            }


            // Processa comandos pendentes no spool do dispositivo
            $spool = DeviceSpool::where('mac_address', $device->mac_address)
            ->where('created_at', '>=', \Carbon\Carbon::now()->subMinutes(1))
            ->get();

            $array_command = [];

            foreach ($spool as $c) {
                $array_command[] = '_#_' . $c->command . '_$_';
            }

            // Limpa o spool do dispositivo
            DeviceSpool::where('mac_address', $device->mac_address)->delete();

            if ($has_critical === 1) {
                Devices::where('id', $device->id)->update([
                    'error' => $device_error ? 1 : 0,
                    'error_name' => $device_error ? $error_name : '',
                    'updated_at' => now()
                ]);

                DeviceFeedback::where('device', $device->id)->update([
                    'error' => $device_error ? 1 : 0,
                    'error_name' => $device_error ? $error_name : ''
                ]);
            } else {
                Devices::where('id', $device->id)->update([
                    'updated_at' => now()
                ]);
            }


            return response()->json([
                'result' => 1,
                'response' => $array_command
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function control(Request $request, $mac_address): \Illuminate\Http\JsonResponse
    {
        try {
            $in_value = 0;

            $device = Devices::where('mac_address', $mac_address)->whereNull('deleted_at')->with('device_type')->first();

            $users = Notifications::getUsersInGroup($device);
            $users[] = $device->owner;
            $users = array_unique($users);

            if (!$device) {
                return response()->json([
                    'title' => 'Dispositivo não localizado',
                    'message' => 'Verifique as informações e tente novamente.'
                ], 401);
            }

            $device_error = 0;
            $has_critical = 0;

            $params = DeviceConfiguration::where('device', $device->id)->first();

            if ($params) {
                $config = $params->configuration;

                if (isset($config->ip)) {
                    if ($config->ip !== request()->ip()) {
                        return response()->json([
                            'title' => 'Acesso não autorizado!',
                            'message' => 'O endereço de ip foi bloqueado.'
                        ], 401);
                    }
                }

                if (isset($config->enabled)) {
                    if ($config->enabled === false) {
                        return response()->json([
                            'title' => 'Acesso não autorizado!',
                            'message' => 'Dispositivo desabilitado.'
                        ], 401);
                    }
                }
            }

            if (isset($device->device_type->feedback)) {
                // PAINEIS
                $data = $request->all();

                foreach ($data as $key => $value) {

                    if ($key === 'status' || $key === 'BTN1' && $device->device_type_id === 2 || $key === 'BTN1' && $device->device_type_id === 1 || $key === 'BTN1' && $device->device_type_id === 3) {
                        $d = DeviceFeedback::where('device', $device->id)->first();
                        $key = $d->function;
                    }


                    $feed = DeviceFeedback::where('function', $key)->where('device', $device->id)->first();


                    if ($feed) {
                        $dist = $value;

                        if ($feed->critical_alert && $feed->configuration) {
                            $has_critical = 1;
                            $key = array_search($value, array_column($feed->configuration->status, 'value'));
                            if ($key) {
                                if ($feed->configuration->status[$key]->alert === true) {
                                    $device_error = 1;
                                    $error_name = $feed->configuration->status[$key]->name;
                                }
                            }
                        }

                        $altura_cx = intval($feed->extra->altura_caixa);
                        $distancia_sensor_limite = intval($feed->extra->distancia_sensor_limite);

                        $altura_cx = $altura_cx - $distancia_sensor_limite;

                        $valor_sensor = intval($altura_cx) - intval($dist);

                        $valor_sensor = ($valor_sensor * 100) / $altura_cx;


                        $volume_caixa = intval($feed->extra->volume_caixa);

                        $volume = ($volume_caixa * $valor_sensor) / 100;

                        $extravasao = false;
                        $critico = false;

                        if ($device->conf) {
                            if ($feed->function === 'COM1') {
                                $onPercentage1 = $device->conf->onPercentage1;
                                $offPercentage1 = $device->conf->offPercentage1;
                                $extravasaoOnPercentage1 = $device->conf->extravasaoOnPercentage1;
                                $criticoOnPercentage1 = $device->conf->criticoOnPercentage1;

                                if (intval($valor_sensor) <= intval($onPercentage1)) {
                                    DeviceSpool::create([
                                        'command' => 'COM3',
                                        'mac_address' => $mac_address,
                                        'user_id' => $device->owner
                                    ]);

                                    $not = DeviceNotification::where('device', $device->id)
                                        ->whereJsonContains('notification', ['device_feedback_id' => $feed->id])
                                        ->whereJsonContains('notification', ['onPercentage1' => true])
                                        ->where('created_at', '>=', \Carbon\Carbon::now()->subMinutes(2))
                                        ->get();

                                    if (count($not) === 0) {
                                        DeviceNotification::create([
                                            'device' => $device->id,
                                            'device_type' => $device->device_type_id,
                                            'device_status' => $value,
                                            'notification' => json_encode([
                                                'device_feedback_id' => $feed->id,
                                                'onPercentage1' => true,
                                                'label' => 'Bomba ativada, nível da caixa em ' . intval($valor_sensor) . '%'
                                            ])
                                        ]);

                                        Notifications::sendNotificationToUser($device->id, $feed->id, $value, 'Bomba ativada, nível da caixa em ' . intval($valor_sensor) . '%', $users, [
                                            'device_feedback_id' => $feed->id,
                                            'device' => $device->name,
                                            'feed_name' => $feed->name,
                                            'label' => 'Bomba ativada, nível da caixa em ' . intval($valor_sensor) . '%'
                                        ]);
                                    }
                                }

                                if (intval($valor_sensor) >= intval($offPercentage1)) {
                                    DeviceSpool::create([
                                        'command' => 'COM4',
                                        'mac_address' => $mac_address,
                                        'user_id' => $device->owner
                                    ]);

                                    $not = DeviceNotification::where('device', $device->id)
                                        ->whereJsonContains('notification', ['device_feedback_id' => $feed->id])
                                        ->whereJsonContains('notification', ['offPercentage1' => true])
                                        ->where('created_at', '>=', \Carbon\Carbon::now()->subMinutes(2))
                                        ->get();

                                    if (count($not) === 0) {
                                        DeviceNotification::create([
                                            'device' => $device->id,
                                            'device_type' => $device->device_type_id,
                                            'device_status' => $value,
                                            'notification' => json_encode([
                                                'device_feedback_id' => $feed->id,
                                                'offPercentage1' => true,
                                                'label' => 'Bomba desligada, nível da caixa em ' . intval($valor_sensor) . '%'
                                            ])
                                        ]);

                                        Notifications::sendNotificationToUser($device->id, $feed->id, $value, 'Bomba desligada, nível da caixa em ' . intval($valor_sensor) . '%', $users, [
                                            'device_feedback_id' => $feed->id,
                                            'device' => $device->name,
                                            'feed_name' => $feed->name,
                                            'label' => 'Bomba desligada, nível da caixa em ' . intval($valor_sensor) . '%'
                                        ]);
                                    }
                                }


                                if (intval($valor_sensor) >= intval($extravasaoOnPercentage1)) {
                                    DeviceSpool::create([
                                        'command' => 'COM4',
                                        'mac_address' => $mac_address,
                                        'user_id' => $device->owner
                                    ]);

                                    $extravasao = [
                                        'background' => '#FF5733',
                                        'icon' => 'information',
                                        'text_color' => '#fff',
                                        'message' => 'Extravasão'
                                    ];

                                    $not = DeviceNotification::where('device', $device->id)
                                        ->whereJsonContains('notification', ['device_feedback_id' => $feed->id])
                                        ->whereJsonContains('notification', ['extravasaoOnPercentage1' => true])
                                        ->where('created_at', '>=', \Carbon\Carbon::now()->subMinutes(2))
                                        ->get();

                                    if (count($not) === 0) {
                                        DeviceNotification::create([
                                            'device' => $device->id,
                                            'device_type' => $device->device_type_id,
                                            'device_status' => $value,
                                            'notification' => json_encode([
                                                'device_feedback_id' => $feed->id,
                                                'extravasaoOnPercentage1' => true,
                                                'label' => 'Extravasão, nível da caixa em ' . intval($valor_sensor) . '%'
                                            ])
                                        ]);

                                        Notifications::sendNotificationToUser($device->id, $feed->id, $value, 'Extravasão, nível da caixa em ' . intval($valor_sensor) . '%', $users, [
                                            'device_feedback_id' => $feed->id,
                                            'device' => $device->name,
                                            'feed_name' => $feed->name,
                                            'label' => 'Extravasão, nível da caixa em ' . intval($valor_sensor) . '%'
                                        ]);
                                    }
                                }

                                if (intval($valor_sensor) <= intval($criticoOnPercentage1)) {
                                    DeviceSpool::create([
                                        'command' => 'COM3',
                                        'mac_address' => $mac_address,
                                        'user_id' => $device->owner
                                    ]);

                                    $critico = [
                                        'background' => '#FF5733',
                                        'icon' => 'information',
                                        'text_color' => '#fff',
                                        'message' => 'Nível crítico'
                                    ];

                                    $not = DeviceNotification::where('device', $device->id)
                                        ->whereJsonContains('notification', ['device_feedback_id' => $feed->id])
                                        ->whereJsonContains('notification', ['criticoOnPercentage1' => true])
                                        ->where('created_at', '>=', \Carbon\Carbon::now()->subMinutes(2))
                                        ->get();

                                    if (count($not) === 0) {
                                        DeviceNotification::create([
                                            'device' => $device->id,
                                            'device_type' => $device->device_type_id,
                                            'device_status' => $value,
                                            'notification' => json_encode([
                                                'device_feedback_id' => $feed->id,
                                                'criticoOnPercentage1' => true,
                                                'label' => 'Nível crítico, nível da caixa em ' . intval($valor_sensor) . '%'
                                            ])
                                        ]);

                                        Notifications::sendNotificationToUser($device->id, $feed->id, $value, 'Nível crítico, nível da caixa em ' . intval($valor_sensor) . '%', $users, [
                                            'device_feedback_id' => $feed->id,
                                            'device' => $device->name,
                                            'feed_name' => $feed->name,
                                            'label' => 'Nível crítico, nível da caixa em ' . intval($valor_sensor) . '%'
                                        ]);
                                    }
                                }
                            }

                            if ($feed->function === 'COM2') {
                                $onPercentage2 = $device->conf->onPercentage2;
                                $offPercentage2 = $device->conf->offPercentage2;
                                $extravasaoOnPercentage2 = $device->conf->extravasaoOnPercentage2;
                                $criticoOnPercentage2 = $device->conf->criticoOnPercentage2;

                                if (intval($valor_sensor) <= intval($criticoOnPercentage2)) {
                                    DeviceSpool::create([
                                        'command' => 'COM5',
                                        'mac_address' => $mac_address,
                                        'user_id' => $device->owner
                                    ]);

                                    $critico = [
                                        'background' => '#FF5733',
                                        'icon' => 'information',
                                        'text_color' => '#fff',
                                        'message' => 'Nível crítico inferior'
                                    ];

                                    $not = DeviceNotification::where('device', $device->id)
                                        ->whereJsonContains('notification', ['device_feedback_id' => $feed->id])
                                        ->whereJsonContains('notification', ['criticoOnPercentage2' => true])
                                        ->where('created_at', '>=', \Carbon\Carbon::now()->subMinutes(2))
                                        ->get();

                                    if (count($not) === 0) {
                                        DeviceNotification::create([
                                            'device' => $device->id,
                                            'device_type' => $device->device_type_id,
                                            'device_status' => $value,
                                            'notification' => json_encode([
                                                'device_feedback_id' => $feed->id,
                                                'criticoOnPercentage2' => true,
                                                'label' => 'Nível crítico, nível da caixa inferior em ' . intval($valor_sensor) . '%'
                                            ])
                                        ]);

                                        Notifications::sendNotificationToUser($device->id, $feed->id, $value, 'Nível crítico, nível da caixa inferior em ' . intval($valor_sensor) . '%', $users, [
                                            'device_feedback_id' => $feed->id,
                                            'device' => $device->name,
                                            'feed_name' => $feed->name,
                                            'label' => 'Nível crítico, nível da caixa inferior em ' . intval($valor_sensor) . '%'
                                        ]);
                                    }
                                }
                            }
                        }

                        $errors = false;

                        if (intval($dist) > 500 || $dist === null || $dist === '_') {
                            $errors = [
                                'background' => '#FF5733',
                                'icon' => 'information',
                                'text_color' => '#fff',
                                'message' => 'Erro no sensor'
                            ];
                        } else {
                            if ($extravasao) {
                                $errors = $extravasao;
                            }

                            if ($critico) {
                                $errors = $critico;
                            }
                        }

                        $array_feed = [
                            'status' => $dist !== '_' ? intval($dist) : '_',
                            'value' => intval($valor_sensor),
                            'extra_values' => json_encode([
                                'base_value' => intval($dist),
                                'value' => intval($altura_cx) - intval($dist),
                                'percentage' => intval($valor_sensor),
                                'volume' => round($volume, 2),
                                'restante' => isset($feed->extra_values->restante) ? abs(intval($feed->extra_values->restante)) : '',
                                'consumo' => isset($feed->extra_values->consumo) ? abs(intval($feed->extra_values->consumo)) : '',
                                'clock' => isset($feed->extra_values->clock) ? abs(intval($feed->extra_values->clock)) : '',
                                'error' => $errors
                            ])
                        ];

                        DeviceFeedback::where('id', $feed->id)->update($array_feed);

                        $in_value = $dist;

                        if ($feed->configuration) {
                            $notification_label = '';

                            if (isset($feed->configuration->notifications) && $feed->configuration->notifications !== false) {
                                $notifications_value = array_column($feed->configuration->notifications, 'value');
                                $notifications_found = array_search($dist, $notifications_value);
                                $notification_label = str_replace("{device_name}", $feed->alias ? $feed->alias : $feed->name, $feed->configuration->notifications[$notifications_found]->label);
                            }

                            if ($feed->configuration->value_type) {
                                switch ($feed->configuration->value_type) {
                                    default:
                                        //Envia comando somente se status for diferente do atual
                                        if ($dist !== $feed->value) {
                                            DeviceNotification::create([
                                                'device' => $device->id,
                                                'device_type' => $device->device_type_id,
                                                'device_status' => $value,
                                                'notification' => json_encode([
                                                    'device_feedback_id' => $feed->id,
                                                    'label' => $notification_label ? $notification_label : ''
                                                ]),
                                            ]);


                                            if ($notification_label) {
                                                Notifications::sendNotificationToUser($device->id, $feed->id, $value, $notification_label ? $notification_label : '', $users, [
                                                    'device_feedback_id' => $feed->id,
                                                    'device' => $device->name,
                                                    'feed_name' => $feed->name,
                                                    'label' => $notification_label ? $notification_label : ''
                                                ]);
                                            }
                                        }
                                        break;

                                    case 'ultrassom':
                                        //Salva temperatura a cada 60 minutos
                                        $n = DeviceNotification::where('device', $device->id)
                                            ->whereJsonContains('notification', ['device_feedback_id' => $feed->id])
                                            ->where('created_at', '>=', \Carbon\Carbon::now()->subMinutes(60))
                                            ->get();


                                        if (count($n) === 0) {
                                            $d = DeviceNotification::where('device', $device->id)->whereJsonContains('notification', ['device_feedback_id' => $feed->id])
                                                ->latest()
                                                ->first();

                                            if ($d) {
                                                if (isset($d->notification->ultrassom)) {
                                                    $last = json_decode($d->notification->ultrassom->extra_values);
                                                    $last = $last->volume;
                                                    $vol = round($volume, 2);
                                                    $actual = round($volume, 2);
                                                    $consumo = $actual - $last;
                                                    $restante = round($volume - $last, 2);

                                                    // $last = 3357.14;


                                                    $volumeTotal = $volume; // Volume total da caixa em litros
                                                    $consumoPorHora = $restante; // Consumo por hora em litros

                                                    $horasRestantes = $volumeTotal > 0 && $consumoPorHora > 0 ? floor($volumeTotal / $consumoPorHora) : 0; // Parte inteira das horas
                                                    $minutosRestantes = $horasRestantes ? round(($volumeTotal / $consumoPorHora - $horasRestantes) * 60) : 0; // Minutos arredondados



                                                    DeviceFeedback::where('device', $device->id)->where('id', $feed->id)->update([
                                                        'extra_values' => json_encode([
                                                            'base_value' => intval($dist),
                                                            'value' => intval($altura_cx) - intval($dist),
                                                            'percentage' => intval($valor_sensor),
                                                            'volume' => $vol,
                                                            'restante' => abs(intval($restante)),
                                                            'consumo' => $consumo,
                                                            'clock' => $horasRestantes . ':' . $minutosRestantes,
                                                        ]),
                                                    ]);
                                                }
                                            }

                                            DeviceNotification::create([
                                                'device' => $device->id,
                                                'device_type' => $device->device_type_id,
                                                'device_status' => $dist,
                                                'notification' => json_encode([
                                                    'device_feedback_id' => $feed->id,
                                                    'ultrassom' => $array_feed,
                                                    'label' => ''
                                                ])
                                            ]);

                                            if ($notification_label) {
                                                Notifications::sendNotificationToUser($device->id, $feed->id, $dist, $notification_label, $users, [
                                                    'device_feedback_id' => $feed->id,
                                                    'device' => $device->name,
                                                    'feed_name' => $feed->name,
                                                    'label' => $notification_label ? $notification_label : ''
                                                ]);
                                            }
                                        }
                                        break;
                                }
                            }
                        }
                    }
                }
            } else {
            }

            $spool = DeviceSpool::where('mac_address', $device->mac_address)->where('created_at', '>=', \Carbon\Carbon::now()->subMinutes(1))->get();

            $array_command = [];

            foreach ($spool as $c) {
                $array_command[] = '_#_' . $c->command . '_$_';
            }

            $f = DeviceFeedback::where('device', $device->id)->orderBy('id', 'asc')->get();

            foreach ($f as $r) {

                if ($r->status === '_') {
                    $percentage = '000';
                } else {
                    if (isset($r->extra_values->value)) {
                        $percentage = $r->extra_values->percentage;
                        if ($percentage < 100) {
                            $percentage = str_pad($percentage, 3, '0', STR_PAD_LEFT);
                        }
                    } else {
                        $percentage = '000';
                    }
                }

                $array_command[] = '_#_' . $r->function . $percentage . '_$_';
            }




            DeviceSpool::where('mac_address', $device->mac_address)->delete();


            if ($has_critical === 1) {
                Devices::where('id', $device->id)->update([
                    'error' => $device_error ? 1 : 0,
                    'error_name' => $device_error ? $error_name : '',
                    'updated_at' => now()
                ]);

                DeviceFeedback::where('device', $device->id)->update([
                    'error' => $device_error ? 1 : 0,
                    'error_name' => $device_error ? $error_name : ''
                ]);
            } else {
                Devices::where('id', $device->id)->update([
                    'updated_at' => now()
                ]);
            }


            return response()->json([
                'result' => 1,
                'response' => $array_command
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function command(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $device = Devices::where('id', $request->device)->first();

            if ($device) {
                if ($request->command) {
                    if ($device->device_type_id === 1) {
                        $feedback = DeviceFeedback::where('device', $device->id)->first();
                        DeviceNotification::create([
                            'device' => $device->id,
                            'device_type' => $device->device_type_id,
                            'notification' => json_encode([
                                'device_feedback_id' => $feedback->id,
                                'label' => $user->name . " enviou um comando para o dispositivo",
                                'alert' => true
                            ])
                        ]);

                        DeviceSpool::create([
                            'user_id' => $user->id,
                            'mac_address' => $device->mac_address,
                            'command' => $request->command,
                        ]);
                    } else {
                        $feedback = DeviceFeedback::where('device', $device->id)->where('function', $request->command)->first();
                        if ($feedback) {
                            DeviceNotification::create([
                                'device' => $device->id,
                                'device_type' => $device->device_type_id,
                                'notification' => json_encode([
                                    'device_feedback_id' => $feedback->id,
                                    'label' => $user->name . " enviou um comando para o dispositivo",
                                    'alert' => true
                                ])
                            ]);

                            DeviceSpool::create([
                                'user_id' => $user->id,
                                'mac_address' => $device->mac_address,
                                'command' => $request->command,
                            ]);
                        }
                    }
                }

                if ($request->commands) {
                    foreach ($request->commands as $c) {

                        $feedback = DeviceFeedback::where('device', $device->id)->where('function', $c)->first();

                        if ($feedback) {
                            DeviceNotification::create([
                                'device' => $device->id,
                                'device_type' => $device->device_type_id,

                                'notification' => json_encode([
                                    'device_feedback_id' => $feedback->id,
                                    'label' => $user->name . " enviou um comando para o dispositivo",
                                    'alert' => true
                                ])
                            ]);

                            DeviceSpool::create([
                                'user_id' => $user->id,
                                'mac_address' => $device->mac_address,
                                'command' => $c,
                            ]);
                        }
                    }

                    return response()->json([
                        'title' => 'Comandos enviado',
                        'message' => 'Comandos enviado com sucesso.'
                    ], 200);
                }
            }

            return response()->json([
                'title' => 'Enviado',
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
