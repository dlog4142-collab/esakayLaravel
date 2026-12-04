<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Symfony\Polyfill\Intl\Idn\Info;

class PassengerController extends Controller
{
    public function passengersList()
    {
        $passengers = DB::table('users')
        ->join('passengers', 'users.id', '=', 'passengers.user_id')
        ->select(
            'users.id',
            'users.name',
            'users.email',
            'users.phone',
            'users.role',
            'users.status',
            'passengers.preferred_payment_method',
            'passengers.loyalty_points',
            'passengers.emergency_contact_name',
            'passengers.emergency_contact_phone',
            'passengers.special_instructions'
        )
        ->get();

        $response = [
            'passengers' => $passengers,
        ];

        return $this->sendResponse($response);
    }

    public function register(Request $request)
    {
        // Validate request
        $validator = Validator::make($request->all(), [
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'phone' => 'required|string|min:5|max:20',
        'password' => 'required|string|min:5',
        'c_password' => 'required|same:password',

        'preferred_payment_method' => 'nullable|in:cash,gcash',
        'emergency_contact_name' => 'nullable|string|max:255',
        'emergency_contact_phone' => 'nullable|string|max:20',
        'special_instructions' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->sendError(
                'Validation Error.',
                $validator->errors()
            );
        }

        try {
            DB::beginTransaction();

            // Insert user
            $userId = DB::table('users')->insertGetId([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'role' => 'passenger',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Insert passenger
            DB::table('passengers')->insert([
                'user_id' => $userId,
                'preferred_payment_method' => $request->preferred_payment_method ?? 'cash',
                'loyalty_points' => 0,
                'emergency_contact_name' => $request->emergency_contact_name,
                'emergency_contact_phone' => $request->emergency_contact_phone,
                'special_instructions' => $request->special_instructions,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::commit();

            return $this->sendResponse();
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->sendError(
                'Registration failed.',
                ['errors' => $e->getMessage()]
            );
        }
    }

    public function passengerPatch(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
        'name' => 'sometimes|required|string|max:255',
        'email' => 'sometimes|required|email|unique:users,email,' . $id,
        'phone' => 'sometimes|required|string|min:5|max:20',
        'preferred_payment_method' => 'sometimes|in:cash,gcash',
        'emergency_contact_name' => 'sometimes|nullable|string|max:255',
        'emergency_contact_phone' => 'sometimes|nullable|string|max:20',
        'special_instructions' => 'sometimes|nullable|string',
        ]);

        Log::info('Passenger PATCH Payload:', $request->all());

        if ($validator->fails()) {
            return $this->sendError('Validation failed.', $validator->errors(), 422);
        }

        try {
            if (!DB::table('users')->where('id', $id)->where('role', 'passenger')->exists()) {
                return $this->sendError('Passenger not found.', null, 404);
            }

            DB::beginTransaction();

            $user = $request->only(['name', 'email', 'phone']);

            $passenger = $request->only([
            'preferred_payment_method',
            'emergency_contact_name',
            'emergency_contact_phone',
            'special_instructions'
            ]);

            if (!empty($user)) {
                $user['updated_at'] = now();

                DB::table('users')->where('id', $id)->update($user);
            }

            if (!empty($passenger)) {
                $passenger['updated_at'] = now();

                DB::table('passengers')->where('user_id', $id)->update($passenger);
            }

            DB::commit();

            $val = [$passenger, $request];

            return $this->sendResponse($val);
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->sendError('Update failed.', ['errors' => $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        try {
            $user = DB::table('users')
            ->where('id', $id)
            ->where('role', 'passenger')
            ->first();

            if (!$user) {
                return $this->sendError('Passenger not found.', null, 404);
            }

            DB::table('users')
            ->where('id', $id)
            ->delete();

            return $this->sendResponse();
        } catch (\Throwable $e) {
            return $this->sendError('Delete failed.', ['errors' => $e->getMessage()]);
        }
    }
}
