<?php

namespace App\Jobs;

use App\Helpers\Notifications;
use App\Models\DeviceFeedback;
use App\Models\DeviceNotification;
use App\Models\Devices;
use App\Models\DeviceSchedule;
use App\Models\DeviceSpool;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExecSchedulesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        // $schedules = DeviceSchedule::whereNull('deleted_at')->get();

        // foreach ($schedules as $row) {

        //     $device = Devices::where('id', $row->device)->first();

        //     DeviceSpool::create([
        //         'user_id' => $row->owner,
        //         'mac_address' => $device->mac_address,
        //         'command' => $row->command,
        //     ]);

        //     DeviceSchedule::where('id', $row->id)->update([
        //         'last_execution' => now()
        //     ]);

        // }

        $week = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $now = date('H:i');
        $diff = date('H:i', strtotime('-5 minutes'));

        $schedules = DeviceSchedule::whereNull('deleted_at')->whereBetween('time', [$diff, $now])->get();


        foreach ($schedules as $schedule) {
            $device = Devices::where('id', $schedule->device)->first();
            $user = User::where('id', $schedule->owner)->first();
            $feed = DeviceFeedback::where('device', $device->id)->where('function', $schedule->command)->first();

            $users = Notifications::getUsersInGroup($device);
            $users[] = $device->owner;
            $users = array_unique($users);

            $schedule_status = intval($schedule->configuration->status);

            $notification_label = $schedule->description . " - Agendamento executado";

            switch ($device->device_type_id) {
                case 1:
                case '1':
                    // -1 aberto
                    // 1 fechado
                    // 0 em curso
                    // 2 porta social aberta


                    if ($schedule_status ===  -1) { //Abrir
                        $command = 'PE1';
                    }

                    if ($schedule_status === 1) { //Fechar
                        $command = 'PE2';
                    }

                    break;

                case 2:
                case '2':
                    $command = 'GP1';

                    if ($schedule_status === 1) { //Abrir
                         $schedule_status = -1;
                    }

                      if ($schedule_status === 0) { //Abrir
                         $schedule_status = 1;
                    }
                    break;

                case 3:
                case '3':
                    //1 fechado
                    //0 em curso
                    //-1 aberto

                    $command = 'GP1';

                    if ($schedule_status === 1) { //ligar - device = 1  / -1ligado
                        $schedule_status = -1;
                    }

                    if ($schedule_status === 0) { //desligar - device = -1 /1 desligado
                        $schedule_status = 1;
                    }

                    break;

                 case 4:
                    case '4':
                    $command = $feed->function;
                    if ($schedule_status === 1) { //ligar - device = 1  / -1ligado
                        $schedule_status = -1;
                    }

                    if ($schedule_status === 0) { //desligar - device = -1 /1 desligado
                        $schedule_status = 1;
                    }
                    //here
                break;
                default:
                    $command = $feed->function;

                    break;
            }

            // {"label": "Abrir", "function": "PE1"}, {"label": "Parar", "function": "PE3"}, {"label": "Fechar", "function": "PE2"}

            foreach ($schedule->configuration->days as $day) {
                if ($day === $week[date('w')]) {
                    //Executa pois chegou o dia 

                    if (strval($feed->status) === strval($schedule_status)) {
                        //não executa por conta do status
                        DeviceNotification::create([
                            'device' => $device->id,
                            'device_type' => $device->device_type_id,

                            'notification' => json_encode([
                                'device_feedback_id' => $feed->id,
                                'label' => $schedule->name . " - Não foi executado por conta do status do dispositivo",
                                'alert' => true
                            ])
                        ]);

                        DeviceSchedule::where('id', $schedule->id)->update([
                            'last_execution' => now()
                        ]);
                    } else {
                        if ($schedule->last_execution) {
                            $last_execution = new \DateTime($schedule->last_execution);
                            $now = new \DateTime(now());
                            $diff = $now->diff($last_execution);
                            if ($last_execution->format('Y-m-d') === $now->format('Y-m-d')) {
                                //  já executou hoje
                                //  break;
                            } else {
                                //Executa
                                DeviceNotification::create([
                                    'device' => $device->id,
                                    'device_type' => $device->device_type_id,

                                    'notification' => json_encode([
                                        'device_feedback_id' => $feed->id,
                                        'label' => $schedule->description . " - Agendamento executado",
                                        'alert' => true
                                    ])
                                ]);

                                 DeviceSpool::create([
                                    'user_id' => $user->id,
                                    'mac_address' => $device->mac_address,
                                    'command' => $command,
                                ]);

                                DeviceSchedule::where('id', $schedule->id)->update([
                                    'last_execution' => now()
                                ]);

                                Notifications::sendNotificationToUser($device->id, $feed->id, $schedule->configuration->status, $notification_label ? $notification_label : '', $users, [
                                    'device_feedback_id' => $feed->id,
                                    'device' => $device->name,
                                    'feed_name' => $feed->name,
                                    'label' => $notification_label ? $notification_label : ''
                                ]);
                            }
                        } else {
                            //Executa
                            DeviceNotification::create([
                                'device' => $device->id,
                                'device_type' => $device->device_type_id,

                                'notification' => json_encode([
                                    'device_feedback_id' => $feed->id,
                                    'label' => $schedule->description . " - Agendamento executado",
                                    'alert' => true
                                ])
                            ]);

                             DeviceSpool::create([
                                'user_id' => $user->id,
                                'mac_address' => $device->mac_address,
                                'command' => $command
                            ]);

                            DeviceSchedule::where('id', $schedule->id)->update([
                                'last_execution' => now()
                            ]);

                            Notifications::sendNotificationToUser($device->id, $feed->id, $schedule->configuration->status, $notification_label ? $notification_label : '', $users, [
                                'device_feedback_id' => $feed->id,
                                'device' => $device->name,
                                'feed_name' => $feed->name,
                                'label' => $notification_label ? $notification_label : ''
                            ]);
                        }
                    }
                }
            }
        }
    }
}
