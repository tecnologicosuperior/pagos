<?php

use App\Listeners\GlobalBcc;
use App\Listeners\LogSentEmail;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;

return [
    'listeners' => [
        MessageSending::class => [
            GlobalBcc::class,
        ],
        MessageSent::class => [
            LogSentEmail::class,
        ],
    ],
];