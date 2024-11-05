<?php

namespace App\Helpers;

use App\Models\AmbientDevices;
use App\Models\DeviceNotificationConfiguration;
use App\Models\Devices;
use App\Models\Groups;
use App\Models\Notifications as UserNotification;
use App\Models\PushNotificationToken;
use App\Models\User;

class Notifications
{
    public static function create($to_user_id, $from_user_id = null, $title = null, $subtitle = null, $body = null, $data = null, $device = null): bool
    {

        $array_insert = [
            'to_user_id' => $to_user_id,
            'from_user_id' => $from_user_id ? $from_user_id : null,
            'title' => $title ? $title : null,
            'subtitle' => $subtitle ? $subtitle : null,
            'body' =>  $body ? $body : null,
            'data' =>  $data ? json_encode($data) : null,
        ];

        UserNotification::create($array_insert);

        return true;
    }

    public static function getUsersInGroup($device)
    {
        $week = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        $ambients = AmbientDevices::where('device_id', $device->id)->whereNull('deleted_at')->get();

        $notification_rules = [];

        foreach ($ambients as $amb) {
            $group = Groups::where('ambient_id', $amb->ambient_id)->whereNull('deleted_at')->get();

            foreach ($group as $g) {
                $notification_rules[] = $g->configuration;
            }
        }

        $users = [];
        foreach ($notification_rules as $r) {
            foreach ($r->rules->days as $w) {
                if ($w->day === $week[date('w')]) {
                    $startTime = strtotime($w->hour[0]);
                    $endTime = strtotime($w->hour[1]);
                    $currentTime = strtotime(date('H:i'));

                    if (
                        ($startTime < $endTime &&
                            $currentTime >= $startTime &&
                            $currentTime <= $endTime
                        ) || ($startTime > $endTime && ($currentTime >= $startTime || $currentTime <= $endTime))
                    ) {
                        foreach ($r->rules->users as $u) {
                            $users[] = $u;
                        }
                    }
                }
            }
        }

        return $users;
    }

    public static function sendNotificationToUser($device_id = null, $feed_id = null, $value = null, $notification_label = null, $users, $data = null)
    {

        foreach ($users as $user) {
            $device = Devices::where('id', $device_id)->first();

            switch ($device->device_type_id) {
                    //1 portao enrolar
                    //2 portao automatico
                    //3 modulo
                case 1:
                case '1':
                case 2:
                case '2':
                    if (intval($value) === -1) { //aberto
                        $value = 'on';
                    }

                    if (intval($value) === 1) { // fechado
                        $value = 'off';
                    }
                    break;


                case 3:
                case '3':
                    if (intval($value) === -1) { //ligado
                        $value = 'on';
                    }

                    if (intval($value) === 1) { // delisgado
                        $value = 'off';
                    }
                    break;


                default:
                    if (intval($value) === 1) { //ligado
                        $value = 'on';
                    }

                    if (intval($value) === 0) { // delisgado
                        $value = 'off';
                    }
                    break;
            }

            $config = DeviceNotificationConfiguration::where('device', $device_id)
                ->where('user', $user)
                ->where('feedback', $feed_id)
                ->where('status', $value)
                ->first();


            if ($config) {

                if ($config->notification === 'enabled') {
                    $u = User::where('id', $user)->where('status', 'Approved')->first();

                    if ($u) {
                        UserNotification::create([
                            'to_user_id' => $u->id,
                            'body' =>  $notification_label,
                            'data' => json_encode($data)
                        ]);

                        $tokens = PushNotificationToken::where('user_id', $u->id)->whereNull('deleted_at')->get();

                        foreach ($tokens as $row) {

                            $payload = json_encode([
                                "to" => $row->token,
                                "id_user" => $u->id,
                                "title" => '',
                                "body" => $notification_label,
                            ]);

                            $body_request[] = $payload;
                        }
                    }
                }
            } else {

                $u = User::where('id', $user)->where('status', 'Approved')->first();

                if ($u) {
                    UserNotification::create([
                        'to_user_id' => $u->id,
                        'body' =>  $notification_label,
                        'data' => json_encode($data)
                    ]);

                    $tokens = PushNotificationToken::where('user_id', $u->id)->whereNull('deleted_at')->get();

                    foreach ($tokens as $row) {

                        $payload = json_encode([
                            "to" => $row->token,
                            "id_user" => $u->id,
                            "title" => '',
                            "body" => $notification_label,
                        ]);

                        $body_request[] = $payload;
                    }
                }
            }
        }

        $ch = curl_init("https://exp.host/--/api/v2/push/send");
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body_request));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        curl_setopt($ch, CURLOPT_ENCODING, '');
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        curl_setopt($ch, CURLOPT_FORBID_REUSE, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
        curl_setopt($ch, CURLOPT_DNS_CACHE_TIMEOUT, 100);
        curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
        curl_exec($ch);
        curl_close($ch);
    }
}
