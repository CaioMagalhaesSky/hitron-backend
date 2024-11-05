<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SendMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $subject;
    public $view;
    public $extraContent;

    public function __construct($user, $subject, $view, $extraContent)
    {
        $this->user = $user;
        $this->subject = $subject;
        $this->view = $view;
        $this->extraContent = $extraContent;
    }

    public function build()
    {
        return $this->view($this->view)
        ->subject($this->subject)
        ->with([
            'user' => $this->user,
            'extraContent' => $this->extraContent,
        ]);
    }
}
