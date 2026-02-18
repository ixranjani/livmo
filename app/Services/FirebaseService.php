<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FirebaseService
{
    protected $firebase;
    protected $messaging;

    public function __construct()
    {
        $this->firebase = (new Factory)
            ->withServiceAccount(config('firebase.credentials'));
        $this->messaging = $this->firebase->createMessaging();
    }

    public function sendNotification($title, $body, $tokens)
    {
        $notification = Notification::create($title, $body);
        
        $message = CloudMessage::new()
            ->withNotification($notification);

        $sendReport = $this->messaging->sendMulticast($message, $tokens);
        
        return $sendReport;
    }
}