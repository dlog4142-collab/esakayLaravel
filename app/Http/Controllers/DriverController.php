<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class DriverController extends Controller
{
    // Register driver
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|min:5|max:20',
            'password' => 'required|string|min:5',

            'license_number' => 'required|string|max:100',
            'license_expiry' => 'required|date',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation failed.', $validator->errors(), 422);
        }

        try {
            DB::beginTransaction();

            // Create user
            $userId = DB::table('users')->insertGetId([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'role' => 'driver',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create driver
            DB::table('drivers')->insert([
                'user_id' => $userId,
                'license_number' => $request->license_number,
                'license_expiry' => $request->license_expiry,
                'verification_status' => 'pending',
                'availability_status' => 'offline',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::commit();

            return $this->sendResponse();
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('Driver registration failed.', [
                'error' => $e->getMessage()
            ]);

            return $this->sendError('Registration failed.');
        }
    }

    // Get all drivers
    public function driversList()
    {
        try {
            $drivers = DB::table('drivers')
                ->join('users', 'drivers.user_id', '=', 'users.id')
                ->select(
                    'users.id',
                    'users.name',
                    'users.email',
                    'users.phone',
                    'users.status',
                    'drivers.license_number',
                    'drivers.license_expiry',
                    'drivers.verification_status',
                    'drivers.availability_status'
                )
                ->orderBy('users.id', 'desc')
                ->get();

            return $this->sendResponse($drivers);
        } catch (\Throwable $e) {
            Log::error('Fetch drivers failed.', [
                'error' => $e->getMessage()
            ]);

            return $this->sendError('Failed to fetch drivers.');
        }
    }

    // Update driver
    public function driverPatch(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            // Users table
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:users,email,' . $id,
            'phone' => 'sometimes|required|string|min:5|max:20',
            'password' => 'sometimes|required|string|min:5',
            'status' => 'sometimes|required|in:active,inactive,suspended',

            // Drivers table
            'license_number' => 'sometimes|required|string|max:100',
            'license_expiry' => 'sometimes|required|date',
            'verification_status' => 'sometimes|required|in:pending,verified,rejected',
            'availability_status' => 'sometimes|required|in:offline,online,busy',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation failed.', $validator->errors(), 422);
        }

        try {
            if (!DB::table('users')->where('id', $id)->where('role', 'driver')->exists()) {
                return $this->sendError('Driver not found.', null, 404);
            }

            DB::beginTransaction();

            // Update users table
            $user = $request->only([
                'name',
                'email',
                'phone',
                'status'
            ]);

            if ($request->has('password')) {
                $user['password'] = Hash::make($request->password);
            }

            if (!empty($user)) {
                $user['updated_at'] = now();

                DB::table('users')
                    ->where('id', $id)
                    ->update($user);
            }

            // Update drivers table
            $driver = $request->only([
                'license_number',
                'license_expiry',
                'verification_status',
                'availability_status'
            ]);

            if (!empty($driver)) {
                $driver['updated_at'] = now();

                DB::table('drivers')
                    ->where('user_id', $id)
                    ->update($driver);
            }

            DB::commit();

            return $this->sendResponse();
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('Driver update failed.', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);

            return $this->sendError('Update failed.');
        }
    }

    // Delete driver
    public function destroy($id)
    {
        try {
            if (!DB::table('users')->where('id', $id)->where('role', 'driver')->exists()) {
                return $this->sendError('Driver not found.', null, 404);
            }

            DB::table('users')
                ->where('id', $id)
                ->delete();

            return $this->sendResponse();
        } catch (\Throwable $e) {
            Log::error('Driver deletion failed.', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);

            return $this->sendError('Delete failed.');
        }
    }
}
