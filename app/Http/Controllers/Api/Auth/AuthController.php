<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Faker\Factory as Faker;

class AuthController extends Controller
{
    /**
     * Distributor and Sales login with username and password
     */
    public function login(Request $request)
    {
        try {
            Log::info('Login - Request initiated', [
                'username' => $request->username,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);

            $request->validate([
                'username' => 'required',
                'password' => 'required',
            ]);

            // Find user by username for distributors or sales
            $user = User::where('username', $request->username)
                ->whereIn('type', ['distributor', 'sales'])
                ->first();

            if (!$user) {
                Log::warning('Login - User not found', [
                    'username' => $request->username,
                    'ip_address' => $request->ip()
                ]);
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid credentials'
                ], 200);
            }

            // Check if user is active (status 0 = active)
            if ($user->status != 0) {
                Log::warning('Login - Inactive account attempt', [
                    'username' => $request->username,
                    'user_id' => $user->id,
                    'user_type' => $user->type,
                    'status' => $user->status,
                    'ip_address' => $request->ip()
                ]);
                return response()->json([
                    'status' => false,
                    'message' => 'Your account is inactive. Please contact admin.'
                ], 200);
            }

            // Verify password
            if (!Hash::check($request->password, $user->password)) {
                Log::warning('Login - Invalid password', [
                    'username' => $request->username,
                    'user_id' => $user->id,
                    'ip_address' => $request->ip()
                ]);
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid credentials'
                ], 200);
            }

            // Revoke all existing tokens to enforce single device login
            $oldTokenCount = $user->tokens()->count();
            $user->tokens()->delete();

            Log::debug('Login - Old tokens revoked', [
                'user_id' => $user->id,
                'revoked_token_count' => $oldTokenCount
            ]);

            // Update firebase_id if provided
            if ($request->has('fid')) {
                $user->firebase_id = $request->fid;
                $user->save();
                Log::debug('Login - Firebase ID updated', [
                    'user_id' => $user->id,
                    'firebase_id' => $request->fid
                ]);
            }

            // Create new token
            $token = $user->createToken('auth_token')->plainTextToken;

            if (!$token) {
                Log::error('Login - Failed to create token', [
                    'user_id' => $user->id,
                    'username' => $request->username
                ]);
                throw new \Exception('Failed to create token');
            }

            // Prepare response data based on user type
            $responseData = [
                'id' => $user->id,
                'username' => $user->username,
                'name' => $user->name,
                'type' => $user->type,
                'mobile_number' => $user->mobile_number,
                'email' => $user->email,
                'address' => $user->address,
                'created_at' => $user->created_at,
                'token' => $token
            ];

            // Add distributor_id for sales type
            if ($user->type === 'sales') {
                $responseData['distributor_id'] = $user->distributor_id;
            }

            Log::info('Login - Success', [
                'user_id' => $user->id,
                'username' => $user->username,
                'name' => $user->name,
                'type' => $user->type,
                'distributor_id' => $user->distributor_id ?? null,
                'ip_address' => $request->ip()
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Login successful.',
                'data' => $responseData
            ], 200);
        } catch (ValidationException $e) {
            Log::error('Login - Validation error', [
                'errors' => $e->errors(),
                'username' => $request->username,
                'ip_address' => $request->ip()
            ]);
            return response()->json([
                'status' => false,
                'message' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Login - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'username' => $request->username,
                'ip_address' => $request->ip()
            ]);
            return response()->json([
                'status' => false,
                'message' => 'An error occurred during login.',
            ], 500);
        }
    }

    /**
     * Customer - Send OTP to mobile number
     */
    public function customer_send_otp(Request $request)
    {
        try {
            Log::info('Customer Send OTP - Request initiated', [
                'mobile_number' => $request->mobile_number,
                'ip_address' => $request->ip()
            ]);

            $request->validate([
                'mobile_number' => 'required|digits:10',
            ]);

            // Find customer by mobile number
            $user = User::where('mobile_number', $request->mobile_number)
                ->where('type', 'customer')
                ->first();

            if (!$user) {
                Log::warning('Customer Send OTP - Customer not found', [
                    'mobile_number' => $request->mobile_number,
                    'ip_address' => $request->ip()
                ]);
                return response()->json([
                    'status' => false,
                    'message' => 'Mobile number not registered'
                ], 200);
            }

            // Check if user is active (status 0 = active)
            if ($user->status != 0) {
                Log::warning('Customer Send OTP - Inactive account', [
                    'mobile_number' => $request->mobile_number,
                    'user_id' => $user->id,
                    'status' => $user->status,
                    'ip_address' => $request->ip()
                ]);
                return response()->json([
                    'status' => false,
                    'message' => 'Your account is inactive. Please contact admin.'
                ], 200);
            }

            // Generate 4-digit OTP and send SMS
            $otp = $this->generateOtp($user);

            Log::info('Customer Send OTP - OTP generated and SMS sent', [
                'user_id' => $user->id,
                'mobile_number' => $user->mobile_number,
                'ip_address' => $request->ip()
            ]);

            return response()->json([
                'status' => true,
                'message' => 'OTP sent successfully to your mobile number',
                'data' => [
                    'mobile_number' => $user->mobile_number,
                ]
            ], 200);
        } catch (ValidationException $e) {
            Log::error('Customer Send OTP - Validation error', [
                'errors' => $e->errors(),
                'mobile_number' => $request->mobile_number,
                'ip_address' => $request->ip()
            ]);
            return response()->json([
                'status' => false,
                'message' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Customer Send OTP - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'mobile_number' => $request->mobile_number,
                'ip_address' => $request->ip()
            ]);
            return response()->json([
                'status' => false,
                'message' => 'An error occurred while sending OTP.',
            ], 500);
        }
    }

    /**
     * Customer - Verify OTP and login
     */
    public function customer_verify_otp(Request $request)
    {
        try {
            Log::info('Customer Verify OTP - Request initiated', [
                'mobile_number' => $request->mobile_number,
                'ip_address' => $request->ip()
            ]);

            $request->validate([
                'mobile_number' => 'required|digits:10|exists:users,mobile_number',
                'otp' => 'required|digits:4',
            ]);

            // Find user by mobile number
            $user = User::where('mobile_number', $request->mobile_number)
                ->where('type', 'customer')
                ->first();

            if (!$user) {
                Log::warning('Customer Verify OTP - User not found', [
                    'mobile_number' => $request->mobile_number,
                    'ip_address' => $request->ip()
                ]);
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid user'
                ], 200);
            }

            // Check if user is active
            if ($user->status != 0) {
                Log::warning('Customer Verify OTP - Inactive account', [
                    'user_id' => $user->id,
                    'status' => $user->status,
                    'ip_address' => $request->ip()
                ]);
                return response()->json([
                    'status' => false,
                    'message' => 'Your account is inactive. Please contact admin.'
                ], 200);
            }

            // Verify OTP
            if ($user->otp != $request->otp) {
                Log::warning('Customer Verify OTP - Invalid OTP', [
                    'user_id' => $user->id,
                    'provided_otp' => $request->otp,
                    'ip_address' => $request->ip()
                ]);
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid OTP'
                ], 200);
            }

            // Revoke all existing tokens
            $oldTokenCount = $user->tokens()->count();
            $user->tokens()->delete();

            Log::debug('Customer Verify OTP - Old tokens revoked', [
                'user_id' => $user->id,
                'revoked_token_count' => $oldTokenCount
            ]);

            // Clear OTP after successful verification
            $user->otp = null;

            // Update firebase_id if provided
            if ($request->has('fid')) {
                $user->firebase_id = $request->fid;
                Log::debug('Customer Verify OTP - Firebase ID updated', [
                    'user_id' => $user->id,
                    'firebase_id' => $request->fid
                ]);
            }

            $user->save();

            // Create new token
            $token = $user->createToken('auth_token')->plainTextToken;

            if (!$token) {
                Log::error('Customer Verify OTP - Failed to create token', [
                    'user_id' => $user->id
                ]);
                throw new \Exception('Failed to create token');
            }

            Log::info('Customer Verify OTP - Success', [
                'user_id' => $user->id,
                'name' => $user->name,
                'mobile_number' => $user->mobile_number,
                'type' => $user->type,
                'ip_address' => $request->ip()
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Login successful.',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'type' => $user->type,
                    'mobile_number' => $user->mobile_number,
                    'created_at' => $user->created_at,
                    'token' => $token
                ]
            ], 200);
        } catch (ValidationException $e) {
            Log::error('Customer Verify OTP - Validation error', [
                'errors' => $e->errors(),
                'mobile_number' => $request->mobile_number,
                'ip_address' => $request->ip()
            ]);
            return response()->json([
                'status' => false,
                'message' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Customer Verify OTP - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'mobile_number' => $request->mobile_number,
                'ip_address' => $request->ip()
            ]);
            return response()->json([
                'status' => false,
                'message' => 'An error occurred during OTP verification.',
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            Log::info('Logout - Request initiated', [
                'user_id' => $request->user() ? $request->user()->id : null,
                'ip_address' => $request->ip()
            ]);

            if (!$request->user() || !$request->user()->currentAccessToken()) {
                Log::warning('Logout - Unauthenticated attempt', [
                    'ip_address' => $request->ip()
                ]);
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthenticated.'
                ], 401);
            }

            $userId = $request->user()->id;
            $username = $request->user()->username;

            // Clear firebase_id
            $request->user()->update(['firebase_id' => null]);

            // Delete current access token
            $request->user()->currentAccessToken()->delete();

            Log::info('Logout - Success', [
                'user_id' => $userId,
                'username' => $username,
                'ip_address' => $request->ip()
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Logged out successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Logout - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $request->user() ? $request->user()->id : null,
                'ip_address' => $request->ip()
            ]);
            return response()->json([
                'status' => false,
                'message' => 'An error occurred during logout.',
            ], 500);
        }
    }

    public function refresh(Request $request)
    {
        try {
            Log::info('Token Refresh - Request initiated', [
                'user_id' => $request->user() ? $request->user()->id : null,
                'ip_address' => $request->ip()
            ]);

            if (!$request->user()) {
                Log::warning('Token Refresh - Unauthenticated attempt', [
                    'ip_address' => $request->ip()
                ]);
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthenticated.'
                ], 401);
            }

            $user = $request->user();
            $userId = $user->id;
            $username = $user->username;

            // Delete all existing tokens
            $tokenCount = $user->tokens()->count();
            $user->tokens()->delete();

            Log::debug('Token Refresh - Old tokens deleted', [
                'user_id' => $userId,
                'deleted_token_count' => $tokenCount
            ]);

            // Create new token
            $token = $user->createToken('auth_token')->plainTextToken;

            if (!$token) {
                Log::error('Token Refresh - Failed to create new token', [
                    'user_id' => $userId,
                    'username' => $username
                ]);
                throw new \Exception('Failed to create new token');
            }

            Log::info('Token Refresh - Success', [
                'user_id' => $userId,
                'username' => $username,
                'ip_address' => $request->ip()
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Token refreshed successfully',
                'data' => [
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                ]
            ], 200);
        } catch (\Exception $e) {
            Log::error('Token Refresh - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $request->user() ? $request->user()->id : null,
                'ip_address' => $request->ip()
            ]);
            return response()->json([
                'status' => false,
                'message' => 'An error occurred during token refresh.',
            ], 500);
        }
    }

    /**
     * Generate OTP and send SMS
     */
    private function generateOtp($user)
    {
        // Generate 4-digit random OTP
        $otp = str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        // Save OTP to user
        $user->otp = $otp;
        $user->save();

        Log::info('OTP Generated', [
            'user_id' => $user->id,
        ]);

        // Send SMS
        $message = 'Dear Customer, OTP: ' . $otp . ' for Auto LPG SmartFill login. This code is valid for 5 minutes. Do not share. INDIAN OIL CORPORATION';
        $this->sms($user, $message);

        return $otp;
    }

    /**
     * Send SMS to user
     */
    public function sms($user, $message)
    {
        $to = (strlen($user->mobile_number) == 10) ? '91' . $user->mobile_number : $user->mobile_number;
        $this->smsToMobile($to, $message);

        Log::info('SMS Sent', [
            'user_id' => $user->id,
            'mobile_number' => $to
        ]);

        return;
    }

    /**
     * Send SMS to mobile number
     */
    public function smsToMobile($mobile, $message)
    {
        $to = (strlen($mobile) == 10) ? '91' . $mobile : $mobile;

        $postFields = "key=62982d7c1c7ea1f3a7c0575346c1188a&route=2&sender=IOCLTN&number=" . $to . "&templateid=1707176380966742837&sms=" . $message;

        //https://sms.co3.live/api/smsapi?key=62982d7c1c7ea1f3a7c0575346c1188a&route=2&sender=IOCLTN&number=9659130215&templateid=1707176380966742837&sms=Dear Customer, OTP: 4567 for Auto LPG SmartFill login. This code is valid for 5 minutes. Do not share. INDIAN OIL CORPORATION
        $ch = curl_init('https://sms.co3.live/api/smsapi?');
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $data = curl_exec($ch);
        curl_close($ch);
        return;
    }
}
