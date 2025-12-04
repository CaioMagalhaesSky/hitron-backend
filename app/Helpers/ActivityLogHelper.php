<?php

namespace App\Helpers;

use Jenssegers\Agent\Agent;
use App\Models\Logs;

class ActivityLogHelper
{
    public static function create($user = null, $action, $request) : bool
    {   

        $agent = new Agent();

        unset($request["password"]);
        unset($request["password_confirmation"]);
        unset($request["token"]);
        
        // dd($agent->getHttpHeaders());
     
        Logs::create([
            'user_id' => $user ? $user->id : null,
            'ip_address' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '127.0.0.1',
            'so' => $agent->platform(),
            'browser' => $agent->browser(),
            'action' => $action,
            'request' => json_encode($request),
            'headers' => json_encode($agent->getHttpHeaders())
        ]);

        return true;
      
    }
}