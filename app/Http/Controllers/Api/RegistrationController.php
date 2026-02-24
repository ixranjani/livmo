<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use App\Helpers\SmsHelper;
use App\Models\Provider;


class RegistrationController extends Controller
{
    public function quickregister(Request $request)
    {
    $request->validate([
        'name'  => 'required',
        'email' => 'required',
        'phone_number'=> 'required'
    ]);

    $otp = SmsHelper::generateOtp();

    // $plainPassword = substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ!@#$%^&*()'), 0, 8);
    // $hashedPassword = bcrypt($plainPassword);
    $provider = Provider::create([
        'provider_name'   => $request->name,
        'email'  => $request->email,
        'phone_number' => $request->phone_number,
        //'password'=>$hashedPassword,
        'otp'    => $otp,
        'otp_expires_at' => Carbon::now()->addMinutes(5),
        'status' => 0,
        'is_verified' => false
    ]);
       if($provider) {
            \Log::info('Provider inserted successfully', $provider->toArray());
         //   dd('Provider inserted', $provider->toArray());
        } else {
            \Log::error('Provider insertion failed', $request->all());
            dd('Insertion failed');
        }
    /*
    // ✅ Send Email OTP
    Mail::raw("Your OTP is $otp. Valid for 5 minutes.", function ($message) use ($request) {
        $message->to($request->email)
                ->subject('Your OTP Verification');
    });
    */
    // ✅ Send SMS OTP (Use your SMS API here)
    // Example:
    /*SmsHelper::sendSms($request->phone_number, "Your OTP is $otp");
    if (!empty($request->phone_number)) {
            $message = "Login Code is " . $otp . " Livmo.Valid for 2 mins.Do not Share with anyone.";
            $this->smsToMobile($request->phone_number, $message);
            \Log::info("OTP sent to mobile {$request->phone_number} for Provider {$request->provider_name} . OTP: {$otp}");
        } else {
            \Log::warning("No mobile number found for Provider {$request->provider_name}. OTP: {$otp}");
        }*/

    return response()->json([
        'status' => true,
        'message'=> 'OTP sent to email and mobile',
        'provider_id' => $provider->id,
        'otp' =>$otp
    ]);
    }
   
    public function fullRegistration(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'provider_name' => 'required',
            'qualification' => 'required',
            'phone_number' => 'required',
            'email' => 'required',
            'gender' => 'required',
            'experience_years' => 'required|numeric',
            'services' => 'required|array',
            'service_mode' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        $provider = Provider::create([
        'provider_name'     =>$request->provider_name,
        'qualification'     =>  $request->qualification,
        'phone_number'     =>  $request->phone_number,
        'email'     =>  $request->email,
        'gender'     =>  $request->gender,
        'experience_years'     =>  $request->experience_years,
        'services'     =>  implode(',', $request->services),
        'service_mode'     =>  $request->service_mode,
        'provider_name'     => 1
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Full registration completed'
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
        'provider_id' => 'required|exists:providers,id',
        'otp'         => 'required'
    ]);

    $provider = Provider::find($request->provider_id);
    //dd($provider);
    if ($provider->otp != $request->otp) {
        return response()->json([
            'status' => false,
            'message' => 'Invalid OTP'
        ], 400);
    }

    if (Carbon::now()->gt($provider->otp_expires_at)) {
        return response()->json([
            'status' => false,
            'message' => 'OTP expired'
        ], 400);
    }

    //Verified
    $provider->update([
        'is_verified' => 1,
        'otp' => null,
        'otp_expires_at' => null,
        'status' => 1
    ]);

    return response()->json([
        'status' => true,
        'message' => 'OTP verified successfully'
    ]);
    }
}