<?php

namespace App\Helpers;

use App\Mail\SendMail;

use Illuminate\Support\Facades\Mail;

class MailerHelper
{
    public static function send($email, $user = null, string $subject, string $view, array $extraContent) : bool
    {   
        
        Mail::to($email)->send(new SendMail($user, $subject, $view, $extraContent));

       return true;
    }
}