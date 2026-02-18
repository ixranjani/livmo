<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    /**
     * Get distributor_id from authenticated user
     */
    private function getDistributorId(Request $request)
    {
        $user = $request->user();

        // If user is distributor, return their ID
        if ($user->type === 'distributor') {
            return $user->id;
        }

        // If user is sales, return their distributor_id
        if ($user->type === 'sales' && $user->distributor_id) {
            return $user->distributor_id;
        }

        return null;
    }

    /**
     * Get list of employees for the distributor
     */
    public function index(Request $request)
    {
        try {
            Log::info('EmployeeController: List request initiated', [
                'user_id' => auth()->id(),
                'request_data' => $request->all()
            ]);

            $distributorId = $this->getDistributorId($request);

            if (!$distributorId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $perPage = min($request->get('per_page', 15), 100);

            $employees = User::where('type', 'sales')
                ->where('distributor_id', $distributorId)
                ->whereIn('status', [0, 1])
                ->orderBy('id', 'desc')
                ->paginate($perPage);

            $employeeList = $employees->map(function ($employee) {
                return [
                    'id' => $employee->id,
                    'username' => $employee->username,
                    'name' => $employee->name,
                    'plain_password' => $employee->plain_password,
                    'status' => $employee->status,
                    'status_text' => $employee->status == 0 ? 'Active' : 'Inactive',
                    'created_at' => $employee->created_at->format('d-m-Y H:i:s'),
                ];
            });

            Log::info('EmployeeController: List retrieved successfully', [
                'user_id' => auth()->id(),
                'total_employees' => $employees->total()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Employees retrieved successfully',
                'data' => [
                    'employees' => $employeeList,
                    'pagination' => [
                        'total' => $employees->total(),
                        'per_page' => $employees->perPage(),
                        'current_page' => $employees->currentPage(),
                        'last_page' => $employees->lastPage(),
                        'from' => $employees->firstItem(),
                        'to' => $employees->lastItem(),
                    ]
                ]
            ], 200);
        } catch (\Exception $e) {
            Log::error('EmployeeController: List retrieval failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve employees',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a new employee
     */
    public function store(Request $request)
    {
        try {
            Log::info('EmployeeController: Store request initiated', [
                'user_id' => auth()->id(),
                'request_data' => $request->except(['password'])
            ]);

            $distributorId = $this->getDistributorId($request);

            if (!$distributorId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $validated = $request->validate([
                'code' => 'required|unique:users,username',
                'name' => 'required|string|max:255',
                'password' => 'required|string|min:6'
            ]);

            $employeeData = [
                'distributor_id' => $distributorId,
                'username' => $validated['code'],
                'name' => $validated['name'],
                'password' => Hash::make($validated['password']),
                'plain_password' => $validated['password'],
                'type' => 'sales',
                'status' => 0,
                'created_by' => auth()->id(),
                'created_at' => now(),
            ];

            $employee = User::create($employeeData);

            Log::info('EmployeeController: Employee created successfully', [
                'employee_id' => $employee->id,
                'distributor_id' => $distributorId,
                'username' => $validated['code'],
                'created_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Employee added successfully',
                'data' => [
                    'id' => $employee->id,
                    'username' => $employee->username,
                    'name' => $employee->name,
                    'plain_password' => $employee->plain_password,
                    'status' => $employee->status,
                    'created_at' => $employee->created_at->format('d-m-Y H:i:s'),
                ]
            ], 201);
        } catch (ValidationException $e) {
            Log::warning('EmployeeController: Validation failed', [
                'errors' => $e->errors(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('EmployeeController: Store operation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to add employee',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get employee details
     */
    public function details(Request $request, $id)
    {
        try {
            Log::info('EmployeeController: Details request', [
                'user_id' => auth()->id(),
                'employee_id' => $id
            ]);

            $distributorId = $this->getDistributorId($request);

            if (!$distributorId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $employee = User::where('id', $id)
                ->where('type', 'sales')
                ->where('distributor_id', $distributorId)
                ->whereIn('status', [0, 1])
                ->firstOrFail();

            return response()->json([
                'success' => true,
                'message' => 'Employee details retrieved successfully',
                'data' => [
                    'id' => $employee->id,
                    'username' => $employee->username,
                    'name' => $employee->name,
                    'plain_password' => $employee->plain_password,
                    'status' => $employee->status,
                    'status_text' => $employee->status == 0 ? 'Active' : 'Inactive',
                    'created_at' => $employee->created_at->format('d-m-Y H:i:s'),
                ]
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('EmployeeController: Details retrieval failed', [
                'error' => $e->getMessage(),
                'employee_id' => $id,
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve employee details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update employee
     */
    public function update(Request $request)
    {
        try {
            Log::info('EmployeeController: Update request initiated', [
                'user_id' => auth()->id(),
                'request_data' => $request->except(['password'])
            ]);

            $distributorId = $this->getDistributorId($request);

            if (!$distributorId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $validated = $request->validate([
                'id' => 'required|exists:users,id',
                'code' => 'required|unique:users,username,' . $request->id,
                'name' => 'required|string|max:255',
                'password' => 'required|string|min:6'
            ]);

            $employee = User::where('id', $validated['id'])
                ->where('type', 'sales')
                ->where('distributor_id', $distributorId)
                ->whereIn('status', [0, 1])
                ->firstOrFail();

            $employee->username = $validated['code'];
            $employee->name = $validated['name'];
            $employee->password = Hash::make($validated['password']);
            $employee->plain_password = $validated['password'];
            $employee->save();

            Log::info('EmployeeController: Employee updated successfully', [
                'employee_id' => $employee->id,
                'updated_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Employee updated successfully',
                'data' => [
                    'id' => $employee->id,
                    'username' => $employee->username,
                    'name' => $employee->name,
                    'plain_password' => $employee->plain_password,
                    'status' => $employee->status,
                ]
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('EmployeeController: Update operation failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update employee',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete employee (soft delete - set status to 2)
     */
    public function delete(Request $request)
    {
        try {
            Log::info('EmployeeController: Delete request initiated', [
                'user_id' => auth()->id(),
                'employee_id' => $request->id
            ]);

            $distributorId = $this->getDistributorId($request);

            if (!$distributorId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $validated = $request->validate([
                'id' => 'required|exists:users,id'
            ]);

            $employee = User::where('id', $validated['id'])
                ->where('type', 'sales')
                ->where('distributor_id', $distributorId)
                ->whereIn('status', [0, 1])
                ->firstOrFail();

            $employee->status = 2;
            $employee->save();

            // Revoke all tokens
            $employee->tokens()->delete();

            Log::info('EmployeeController: Employee deleted', [
                'employee_id' => $validated['id'],
                'deleted_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Employee deleted successfully'
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('EmployeeController: Delete operation failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete employee',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update employee status
     */
    public function update_status(Request $request)
    {
        try {
            Log::info('EmployeeController: Status update request', [
                'user_id' => auth()->id(),
                'request_data' => $request->all()
            ]);

            $distributorId = $this->getDistributorId($request);

            if (!$distributorId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $validated = $request->validate([
                'id' => 'required|exists:users,id',
                'status' => 'required|in:0,1'
            ]);

            $employee = User::where('id', $validated['id'])
                ->where('type', 'sales')
                ->where('distributor_id', $distributorId)
                ->whereIn('status', [0, 1])
                ->firstOrFail();

            $employee->status = $validated['status'];
            $employee->save();

            // If status is inactive (1), revoke all tokens
            if ($validated['status'] == 1) {
                $employee->tokens()->delete();
                $employee->firebase_id = null;
                $employee->save();
            }

            Log::info('EmployeeController: Status updated successfully', [
                'employee_id' => $validated['id'],
                'new_status' => $validated['status'],
                'updated_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Employee status updated successfully',
                'data' => [
                    'id' => $employee->id,
                    'status' => $employee->status,
                    'status_text' => $employee->status == 0 ? 'Active' : 'Inactive',
                ]
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('EmployeeController: Status update failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update employee status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if username exists
     */
    public function check_username(Request $request)
    {
        try {
            Log::info('Check Vehicle Number - Request initiated', [
                'username' => $request->username,
                'user_id' => auth()->id()
            ]);

            $request->validate([
                'username' => 'required|string',
            ]);

            $user_id =  auth()->id();

            $query = User::where('username', strtoupper($request->username));

            // Exclude current user ID if provided (for update)
            if ($request->has('id')) {
                $query->where('id', '!=', $user_id);
            }

            $exists = $query->exists();

            Log::info('Check username - Success', [
                'username' => $request->username,
                'exists' => $exists
            ]);

            return response()->json([
                'success' => true,
                'exists' => $exists,
                'message' => $exists ? 'Username already registered' : 'Username available'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Check Username - Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to check username',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
