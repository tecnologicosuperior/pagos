<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\App;

class GlobalBcc
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(MessageSending $event): void
    {
        if (App::environment('production') && config('mail.bcc')) {
            $event->message->addBcc(config('mail.bcc'));
        }
    }
}