<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogHelper;
use App\Models\AmbientDevices;
use App\Models\DeviceFeedback;
use App\Models\Devices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeviceController extends Controller
{
    public function create(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $validator = Validator::make($request->all(), [
                'mac_address' => 'required',
                'device_type_id' => 'required',
                'name' => 'required',
            ], [
                'mac_address.unique' => 'Este mac address já foi cadastrado.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }


            $device = Devices::where('mac_address', $request->mac_address)->whereNull('deleted_at')->get();

            if (count($device) > 0) {
                return response()->json([
                    'title' => 'Não foi possível cadastrar dispositivo!',
                    'message' => 'Verifique o mac address do dispositivo e tente novamente.'
                ], 401);
            }

            $data = Devices::create([
                'module_id' => 1,
                'user_id' => $user->id,
                'device_type_id' => $request->device_type_id,
                'device_state_id' => 1,
                'name' => $request->name,
                'mac_address' => $request->mac_address,
                'id_address' => null,
                'owner' => $user->id
            ]);


            switch ($request->device_type_id) {
                default:
                    break;

                case 3:
                case '3': //module
                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'GP1',
                        'name' => $request->name,
                        'alias' => $request->name,
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'module',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "lightbulb",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 1
                                ],
                                [
                                    "name" => "Ligado",
                                    "color" => "#facc15",
                                    "value" => -1
                                ],
                                [
                                    "name" => "Disparada",
                                    "color" => "#FF3F3F",
                                    "value" => 2
                                ]
                            ],
                            "visible" => true,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "{device_name} ligado",
                                    "value" => -1
                                ],
                                [
                                    "label" => "{device_name} desligado",
                                    "value" => 1
                                ],
                                [
                                    "label" => "{device_name} disparado",
                                    "value" => 2
                                ]
                            ],
                            "command" => true,
                            "commands" => [
                                [
                                    "function" => "GP1",
                                    "label" => "Ligar/Desligar"
                                ]
                            ]
                        ])
                    ]);
                    break;

                case 1:
                case '1': //Portão enrolar
                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'PE1',
                        'name' => $request->name,
                        'alias' => $request->name,
                        'status' => 1,
                        'value' => 1,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'module',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "directions-car",
                            "color" => "#4ade80",
                            "status" => [
                                [
                                    "name" => "Fechado",
                                    "color" => "#a8a29e",
                                    "value" => 1
                                ],
                                [
                                    "name" => "Aberto",
                                    "color" => "#4ade80",
                                    "value" => -1
                                ],
                                [
                                    "name" => "Em curso",
                                    "color" => "#fbbf24",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Porta social",
                                    "color" => "#1a91ff",
                                    "value" => 2
                                ],
                            ],
                            "visible" => true,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "{device_name} aberto",
                                    "value" => -1
                                ],
                                [
                                    "label" => "{device_name} fechado",
                                    "value" => 1
                                ],
                                [
                                    "label" => "{device_name} portal social aberta",
                                    "value" => 2
                                ],
                                [
                                    "label" => "{device_name} em curso",
                                    "value" => 0
                                ]
                            ],
                            "command" => true,
                            "commands" => [
                                [
                                    "function" => "PE1",
                                    "label" => "Abrir"
                                ],
                                [
                                    "function" => "PE3",
                                    "label" => "Parar"
                                ],
                                [
                                    "function" => "PE2",
                                    "label" => "Fechar"
                                ]
                            ]
                        ])
                    ]);
                    break;

                case 2:
                case '2': //Portão automático
                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'GP1',
                        'name' => $request->name,
                        'alias' => $request->name,
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'module',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "directions-car",
                            "color" => "#4ade80",
                            "status" => [
                                [
                                    "name" => "Fechado",
                                    "color" => "#a8a29e",
                                    "value" => 1
                                ],
                                [
                                    "name" => "Em curso",
                                    "color" => "#fbbf24",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Aberto",
                                    "color" => "#4ade80",
                                    "value" => -1
                                ]
                            ],
                            "visible" => true,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "{device_name} fechado",
                                    "value" => 1
                                ],
                                [
                                    "label" => "{device_name} aberto",
                                    "value" => -1
                                ]
                            ],
                            "command" => true,
                            "commands" => [
                                [
                                    "function" => "GP1",
                                    "label" => "Abrir/Fechar"
                                ]
                            ]
                        ])
                    ]);
                    break;

                case 12:
                case '12':
                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'COM1',
                        'name' => $request->name,
                        'alias' => $request->name,
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'ultrassom',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => false,
                            "color" => false,
                            "rules" => [],
                            "status" => false,
                            "command" => false,
                            "visible" => true,
                            "value_type" => "ultrassom",
                            "notifications" => false
                        ]),
                        'extra' => json_encode([
                            "port" => "COM1",
                            "altura_caixa" => $request->height_1,
                            "volume_caixa" => $request->capacity_1,
                            "distancia_sensor_limite" => $request->distance_1
                        ])
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'COM2',
                        'name' => $request->name,
                        'alias' => $request->name,
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'ultrassom',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => false,
                            "color" => false,
                            "rules" => [],
                            "status" => false,
                            "command" => false,
                            "visible" => true,
                            "value_type" => "ultrassom",
                            "notifications" => false
                        ]),
                        'extra' => json_encode([
                            "port" => "COM2",
                            "altura_caixa" => $request->height_2,
                            "volume_caixa" => $request->capacity_2,
                            "distancia_sensor_limite" => $request->distance_2
                        ])
                    ]);
                    break;

                case 7:
                case '7':
                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN1',
                        'name' => 'Transbordo',
                        'alias' => 'Transbordo',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'controle de nível',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "arrow-up-bold-circle",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Desligado",
                                    "color" => "#7EDC19",
                                    "value" => 1
                                ]
                            ],
                            "command" => true,
                            "visible" => true,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "Transbordo desligado",
                                    "value" => 0
                                ],
                                [
                                    "label" => "Transbordo ligado",
                                    "value" => 1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN2',
                        'name' => '100%',
                        'alias' => '100%',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'controle de nível',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "arrow-up-bold-circle",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Desligado",
                                    "color" => "#7EDC19",
                                    "value" => 1
                                ]
                            ],
                            "command" => false,
                            "visible" => false,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "100% desligado",
                                    "value" => 0
                                ],
                                [
                                    "label" => "100% ligado",
                                    "value" => 1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN3',
                        'name' => '75%',
                        'alias' => '75%',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'controle de nível',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "arrow-up-bold-circle",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Desligado",
                                    "color" => "#7EDC19",
                                    "value" => 1
                                ]
                            ],
                            "command" => false,
                            "visible" => false,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "75% desligado",
                                    "value" => 0
                                ],
                                [
                                    "label" => "75% ligado",
                                    "value" => 1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN4',
                        'name' => '50%',
                        'alias' => '50%',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'controle de nível',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "arrow-up-bold-circle",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Desligado",
                                    "color" => "#7EDC19",
                                    "value" => 1
                                ]
                            ],
                            "command" => false,
                            "visible" => false,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "50% desligado",
                                    "value" => 0
                                ],
                                [
                                    "label" => "50% ligado",
                                    "value" => 1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN5',
                        'name' => '25%',
                        'alias' => '25%',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'controle de nível',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "arrow-up-bold-circle",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Desligado",
                                    "color" => "#7EDC19",
                                    "value" => 1
                                ]
                            ],
                            "command" => false,
                            "visible" => false,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "25% desligado",
                                    "value" => 0
                                ],
                                [
                                    "label" => "25% ligado",
                                    "value" => 1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN6',
                        'name' => 'Nível Crítico',
                        'alias' => 'Nível Crítico',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'controle de nível',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "information-outline",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Ligado",
                                    "color" => "#ed0028",
                                    "value" => 1
                                ]
                            ],
                            "command" => true,
                            "visible" => true,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "Nível crítico ligado",
                                    "value" => 1
                                ],
                                [
                                    "label" => "Nível crítico desligado",
                                    "value" => 0
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN7',
                        'name' => 'Saída Bomba',
                        'alias' => 'Saída Bomba',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'controle de nível',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "engine",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Ligado",
                                    "color" => "#7EDC19",
                                    "value" => 1
                                ]
                            ],
                            "command" => true,
                            "visible" => false,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "Saída bomba desligada",
                                    "value" => 0
                                ],
                                [
                                    "label" => "Saída bomba ligada",
                                    "value" => 1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN8',
                        'name' => 'Perda de sinal antena',
                        'alias' => 'Perda de sinal antena',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 1,
                        'error' => 0,
                        'type' => 'controle de nível',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "settings-applications",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 1
                                ],
                                [
                                    "name" => "Ligado",
                                    "color" => "#FF5833",
                                    "value" => 0
                                ]
                            ],
                            "command" => true,
                            "visible" => false,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "Falha sinal desligada",
                                    "value" => 0
                                ],
                                [
                                    "label" => "Falha sinal ligada",
                                    "value" => 1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);
                    break;

                case 4:
                case '4':
                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN1',
                        'name' => 'Porta 1',
                        'alias' => 'Porta 1',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'module',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "lightbulb",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Ligado",
                                    "color" => "#facc15",
                                    "value" => -1
                                ]
                            ],
                            "commands" => [
                                [
                                    "label" => "Ligar/Desligar",
                                    "function" => "GP1"
                                ],
                            ],
                            "command" => true,
                            "visible" => true,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "{device_name} desligado",
                                    "value" => 0
                                ],
                                [
                                    "label" => "{device_name} ligado",
                                    "value" => -1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN2',
                        'name' => 'Porta 2',
                        'alias' => 'Porta 2',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'module',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "lightbulb",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Ligado",
                                    "color" => "#facc15",
                                    "value" => -1
                                ]
                            ],
                            "commands" => [
                                [
                                    "label" => "Ligar/Desligar",
                                    "function" => "GP1"
                                ],
                            ],
                            "command" => true,
                            "visible" => true,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "{device_name} desligado",
                                    "value" => 0
                                ],
                                [
                                    "label" => "{device_name} ligado",
                                    "value" => -1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN3',
                        'name' => 'Porta 3',
                        'alias' => 'Porta 3',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'module',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "lightbulb",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Ligado",
                                    "color" => "#facc15",
                                    "value" => -1
                                ]
                            ],
                            "commands" => [
                                [
                                    "label" => "Ligar/Desligar",
                                    "function" => "GP1"
                                ],
                            ],
                            "command" => true,
                            "visible" => true,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "{device_name} desligado",
                                    "value" => 0
                                ],
                                [
                                    "label" => "{device_name} ligado",
                                    "value" => -1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN4',
                        'name' => 'Porta 4',
                        'alias' => 'Porta 4',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'module',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "lightbulb",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Ligado",
                                    "color" => "#facc15",
                                    "value" => -1
                                ]
                            ],
                            "commands" => [
                                [
                                    "label" => "Ligar/Desligar",
                                    "function" => "GP1"
                                ],
                            ],
                            "command" => true,
                            "visible" => true,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "{device_name} desligado",
                                    "value" => 0
                                ],
                                [
                                    "label" => "{device_name} ligado",
                                    "value" => -1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN5',
                        'name' => 'Porta 5',
                        'alias' => 'Porta 5',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'module',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "lightbulb",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Ligado",
                                    "color" => "#facc15",
                                    "value" => -1
                                ]
                            ],
                            "commands" => [
                                [
                                    "label" => "Ligar/Desligar",
                                    "function" => "GP1"
                                ],
                            ],
                            "command" => true,
                            "visible" => true,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "{device_name} desligado",
                                    "value" => 0
                                ],
                                [
                                    "label" => "{device_name} ligado",
                                    "value" => -1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);

                    DeviceFeedback::create([
                        'device' => $data->id,
                        'device_secondary' => $data->id,
                        'function' => 'BTN6',
                        'name' => 'Porta 6',
                        'alias' => 'Porta 6',
                        'status' => 0,
                        'value' => 0,
                        'critical_alert' => 0,
                        'error' => 0,
                        'type' => 'module',
                        'owner' => $user->id,
                        'updated_by' => $user->id,
                        'configuration' => json_encode([
                            "icon" => "lightbulb",
                            "color" => "#facc15",
                            "status" => [
                                [
                                    "name" => "Desligado",
                                    "color" => "#a8a29e",
                                    "value" => 0
                                ],
                                [
                                    "name" => "Ligado",
                                    "color" => "#facc15",
                                    "value" => -1
                                ]
                            ],
                            "commands" => [
                                [
                                    "label" => "Ligar/Desligar",
                                    "function" => "GP1"
                                ],
                            ],
                            "command" => true,
                            "visible" => true,
                            "value_type" => "on_off",
                            "notifications" => [
                                [
                                    "label" => "{device_name} desligado",
                                    "value" => 0
                                ],
                                [
                                    "label" => "{device_name} ligado",
                                    "value" => -1
                                ]
                            ]
                        ]),
                        'extra' => null
                    ]);
                    break;
            }

            ActivityLogHelper::create($user, 'Cadastrou um novo dispositivo.', request()->all());

            return response()->json([
                'title' => 'Cadastro realizado!',
                'message' => 'Dispositivo cadastrado com sucesso.',
                'data' => $data
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $devices = Devices::where('user_id', $user->id)
                ->where('device_state_id', 1)
                ->with('device_state')
                ->with('device_status_list')
                ->with('device_type.device_commands')
                ->with('feedback')
                ->get();


            return response()->json($devices, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show($device_id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $device = Devices::where('user_id', $user->id)
                ->where('id', $device_id)
                ->where('device_state_id', 1)
                ->with('device_state')
                ->with('device_status_list')
                ->with('device_type.device_commands')
                ->first();

            return response()->json($device, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $device_id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $device = Devices::where('user_id', $user->id)
                ->where('id', $device_id)->first();

            if (!$device) {
                return response()->json([
                    'title' => 'Dispositivo não localizado!',
                    'message' => 'Verfique as permissões e tente novamente.'
                ], 401);
            }

            if ($device->deleted_at !== null || $device->device_state_id === 4 || $device->device_state_id === 2) {
                return response()->json([
                    'title' => 'Disposítivo excluído!',
                    'message' => 'Não é possível alterar dados de um dispositivo excluído.'
                ], 401);
            }

            $array_update = [
                'module_id' => $request->module_id ? $request->module_id : $device->module_id,
                'device_type_id' => $request->device_type_id ? $request->device_type_id : $device->device_type_id,
                'device_state_id' => $request->device_state_id ? $request->device_state_id : $device->device_state_id,
                'device_status' => $request->device_status ? $request->device_status : $device->device_status,
                'name' => $request->name ? $request->name : $device->name,
                'mac_address' => $request->mac_address ? $request->mac_address : $device->mac_address,
                'updated_by' => $user->id
            ];

            $update = Devices::where('id', $device_id)->update($array_update);

            ActivityLogHelper::create($user, 'Atualizou um dispositivo.', request()->all());

            $device = Devices::where('user_id', $user->id)
                ->where('id', $device_id)
                ->where('device_state_id', 1)
                ->with('device_state')
                ->with('device_status_list')
                ->with('device_type.device_commands')
                ->first();

            return response()->json([
                'title' => 'Cadastro atualizado!',
                'message' => 'Dispositivo atualizado com sucesso.',
                'data' => $device
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function delete($device_id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $device = Devices::where('user_id', $user->id)
                ->where('id', $device_id)->first();

            if (!$device) {
                return response()->json([
                    'title' => 'Dispositivo não localizado!',
                    'message' => 'Verfique as permissões e tente novamente.'
                ], 401);
            }

            if ($device->deleted_at !== null || $device->device_state_id === 4 || $device->device_state_id === 2) {
                return response()->json([
                    'title' => 'Disposítivo excluído!',
                    'message' => 'Não é possível alterar dados de um dispositivo excluído.'
                ], 401);
            }

            Devices::where('id', $device_id)->update([
                'updated_at' => now(),
                'deleted_at' => now(),
                'device_state_id' => 4,
                'updated_by' => $user->id
            ]);

            AmbientDevices::where('device_id', $device_id)->delete();


            ActivityLogHelper::create($user, 'Excluiu um dispositivo.', request()->all());

            $device = Devices::where('user_id', $user->id)
                ->where('id', $device_id)
                ->with('device_state')
                ->with('device_status_list')
                ->with('device_type.device_commands')
                ->first();

            return response()->json([
                'title' => 'Cadastro excluído!',
                'message' => 'Dispositivo excluído com sucesso.',
                'data' => $device
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function activate($device_id): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $device = Devices::where('user_id', $user->id)
                ->where('id', $device_id)->first();

            if (!$device) {
                return response()->json([
                    'title' => 'Dispositivo não localizado!',
                    'message' => 'Verfique as permissões e tente novamente.'
                ], 401);
            }

            if ($device->deleted_at === null || $device->device_state_id !== 4) {
                return response()->json([
                    'title' => 'Não foi possível ativar dispositivo!',
                    'message' => 'O dispositivo precisa estar desativado.'
                ], 401);
            }

            Devices::where('id', $device_id)->update([
                'updated_at' => now(),
                'deleted_at' => null,
                'device_state_id' => 1,
                'updated_by' => $user->id
            ]);

            ActivityLogHelper::create($user, 'Reativou um dispositivo.', request()->all());

            $device = Devices::where('user_id', $user->id)
                ->where('id', $device_id)
                ->with('device_state')
                ->with('device_status_list')
                ->with('device_type.device_commands')
                ->first();

            return response()->json([
                'title' => 'Cadastro reativado!',
                'message' => 'Dispositivo reativado com sucesso.',
                'data' => $device
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function rules(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            Devices::where('id', $request->device)->update([
                'conf' => json_encode([
                    'onPercentage1' => $request->onPercentage1,
                    'onPercentage2' => $request->onPercentage2,
                    'offPercentage1' => $request->offPercentage1,
                    'offPercentage2' => $request->offPercentage2,
                    'extravasaoOnPercentage1' => $request->extravasaoOnPercentage1,
                    'extravasaoOnPercentage2' => $request->extravasaoOnPercentage2,
                    'criticoOnPercentage1' => $request->criticoOnPercentage1,
                    'criticoOnPercentage2' => $request->criticoOnPercentage2,
                ])
            ]);


            return response()->json(true, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
