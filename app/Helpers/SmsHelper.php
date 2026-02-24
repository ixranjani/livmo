<?php

namespace App\Helpers;

class SmsHelper
{
    public static function sendSms($mobile, $message)
    {
        $to = (strlen($mobile) == 10) ? '91' . $mobile : $mobile;

        $postFields = [
            'key'        => env('SMS_API_KEY'),
            'route'      => 2,
            'sender'     => env('SMS_SENDER'),
            'number'     => $to,
            'templateid' => env('SMS_TEMPLATE_ID'),
            'sms'        => $message
        ];

        $ch = curl_init(env('SMS_URL'));
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }

    public static function generateOtp()
    {
        return rand(100000, 999999);
    }
}