<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Faker\Factory as Faker;
use App\Models\Provider;
use Laravel\Sanctum\HasApiTokens;
use Carbon\Carbon;




class AuthController extends Controller
{
  
    public function login(Request $request)
    {
    try {

        $request->validate([
            'phone_number' => 'required|exists:providers,phone_number'
        ]);

        $provider = Provider::where('phone_number', $request->phone_number)->first();

        // ✅ Check account active
        if ($provider->status != 0) {
            return response()->json([
                'status' => false,
                'message' => 'Your account is inactive. Please contact admin.'
            ], 403);
        }

        // Generate OTP
        $otp = rand(1000, 9999);

        $provider->update([
            'otp' => $otp,
            'otp_expires_at' => Carbon::now()->addMinutes(2)
        ]);

        Log::info("Provider OTP Sent", [
            'provider_id' => $provider->id,
            'mobile' => $provider->mobile_number,
            'otp' => $otp // remove in production
        ]);


        return response()->json([
            'status' => true,
            'message' => 'OTP sent successfully',
            'otp' => $otp
        ]);

    } catch (\Exception $e) {

        Log::error('Provider Login Error: '.$e->getMessage());

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}

public function loginverifyOtp(Request $request)
{
    try {

        $request->validate([
            'phone_number' => 'required|exists:providers,phone_number',
            'otp' => 'required|digits:4'
        ]);

        $provider = Provider::where('phone_number', $request->phone_number)->first();

        // Check active
        if ($provider->status != 0) {
            return response()->json([
                'status' => false,
                'message' => 'Your account is inactive. Please contact admin.'
            ], 403);
        }

        // Check OTP match
        if ($provider->otp != $request->otp) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid OTP'
            ], 401);
        }

        // Check expiry
        if (now()->gt($provider->otp_expires_at)) {
            return response()->json([
                'status' => false,
                'message' => 'OTP expired'
            ], 401);
        }

        // Revoke old tokens (single device login)
        $provider->tokens()->delete();

        // Clear OTP
        $provider->update([
            'otp' => null,
            'otp_expires_at' => null
        ]);

        // Create Sanctum token
        $token = $provider->createToken('provider_token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login successful',
            'data' => [
                'id' => $provider->id,
                'provider_name' => $provider->provider_name,
                'phone_number' => $provider->phone_number,
                'email' => $provider->email,
                'token' => $token
            ]
        ]);

    } catch (\Exception $e) {

        Log::error('Verify OTP Error: '.$e->getMessage());

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}


    public function logout(Request $request)
{
    try {

        $provider = $request->user(); // authenticated via auth:api

        if (!$provider || !$provider->currentAccessToken()) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.'
            ], 401);
        }

        // Delete only current token
        $provider->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully'
        ], 200);

    } catch (\Exception $e) {

        return response()->json([
            'status' => false,
            'message' => 'Logout failed.'
        ], 500);
    }
}

    public function refresh(Request $request)
{
    try {

        $provider = $request->user();

        if (!$provider || !$provider->currentAccessToken()) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.'
            ], 401);
        }

        // Delete current token
        $provider->currentAccessToken()->delete();

        // Create new token
        $newToken = $provider->createToken('provider_token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Token refreshed successfully',
            'data' => [
                'access_token' => $newToken,
                'token_type' => 'Bearer',
            ]
        ], 200);

    } catch (\Exception $e) {

        return response()->json([
            'status' => false,
            'message' => 'Token refresh failed.'
        ], 500);
    }
}
}
