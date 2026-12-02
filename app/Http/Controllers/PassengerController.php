<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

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

        return response()->json($response, 200);
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
        'user_id' => 'required|integer|exists:users,id',
        'preferred_payment_method' => 'nullable|in:cash,gcash',
        'emergency_contact_name' => 'nullable|string|max:255',
        'emergency_contact_phone' => 'nullable|string|max:20',
        'special_instructions' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
            'success' => false,
            'message' => 'Validation error.',
            'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::table('passengers')->insertGetId([
            'user_id' => $request->user_id,
            'preferred_payment_method' => $request->preferred_payment_method ?? 'cash',
            'emergency_contact_name' => $request->emergency_contact_name,
            'emergency_contact_phone' => $request->emergency_contact_phone,
            'special_instructions' => $request->special_instructions,
            'created_at' => now(),
            'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
            'success' => false,
            'message' => 'Passenger registration failed.',
            'error' => $e->getMessage()
            ], 500);
        }
    }
}
