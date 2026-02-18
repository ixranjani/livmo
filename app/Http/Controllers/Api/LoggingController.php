<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoggingMaster;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class LoggingController extends Controller
{
    /**
     * Flag to prevent recursive logging
     */
    private static $isLogging = false;

    /**
     * Store a new log entry
     */
    public function store(Request $request)
    {
        // Prevent recursive logging
        if (self::$isLogging) {
            return response()->json([
                'success' => false,
                'message' => 'Recursive logging detected and prevented'
            ], 500);
        }

        self::$isLogging = true;

        try {
            // Log incoming request
            Log::info('LoggingController: Store request received', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'authenticated' => auth()->check(),
            ]);

            $validated = $request->validate([
                'message' => 'required|string',
                'type' => 'required|string|in:error,warning,info,debug',
            ], [
                'type.in' => 'Type must be one of: error, warning, info, debug',
            ]);

            // Log validation success
            Log::debug('LoggingController: Validation passed', [
                'type' => $validated['type']
            ]);

            // Check if user is authenticated
            if (!auth()->check()) {
                Log::warning('LoggingController: Unauthenticated access attempt', [
                    'ip' => $request->ip()
                ]);

                self::$isLogging = false;
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $userId = auth()->id();

            // Log before database operation
            Log::info('LoggingController: Creating log entry', [
                'user_id' => $userId,
                'type' => $validated['type']
            ]);

            $logging = LoggingMaster::create([
                'user_id' => $userId,
                'type' => $validated['type'],
                'message' => $validated['message'],
                'created_at' => now(),
                'status' => 0,
            ]);

            // Log successful creation
            Log::info('LoggingController: Log entry created successfully', [
                'log_id' => $logging->id,
                'user_id' => $userId,
                'type' => $validated['type']
            ]);

            // Also log to Laravel log file for critical errors
            if ($validated['type'] === 'error') {
                Log::error('User Error Log: ' . $validated['message'], [
                    'user_id' => $userId,
                    'log_id' => $logging->id
                ]);
            }

            self::$isLogging = false;

            return response()->json([
                'success' => true,
                'message' => 'Log entry created successfully',
                'data' => [
                    'id' => $logging->id,
                    'user_id' => $logging->user_id,
                    'type' => $logging->type,
                    'message' => $logging->message,
                    'created_at' => Carbon::parse($logging->created_at)->format('d-m-Y H:i:s'),
                ]
            ], 201);
        } catch (ValidationException $e) {
            Log::warning('LoggingController: Validation failed', [
                'errors' => $e->errors(),
                'input' => $request->except(['password', 'token'])
            ]);

            self::$isLogging = false;

            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('LoggingController: Store operation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id() ?? null,
                'ip_address' => $request->ip()
            ]);

            self::$isLogging = false;

            return response()->json([
                'success' => false,
                'message' => 'Failed to create log entry',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
}
