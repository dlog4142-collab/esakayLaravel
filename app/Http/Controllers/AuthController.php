<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;

class AuthController extends Controller
{
    public function authLogin(Request $request)
    {
        // Validate credentials
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Find user using Query Builder
        $row = DB::table('users')
            ->select(['id', 'name', 'email', 'password', 'role', 'status'])
            ->where('email', $credentials['email'])
            ->first();

        // Debug login attempt
        Log::debug('Sign in attempt', [
            'email' => $credentials['email'],
            'row_found' => (bool) $row,
            'password_matches' => $row
                ? Hash::check($credentials['password'], $row->password)
                : false,
        ]);

        // Check credentials
        if (
            ! $row ||
            ! Hash::check($credentials['password'], $row->password)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
        }

        // Check account status
        if ($row->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is not active.',
            ], 403);
        }

        // Retrieve User model for Sanctum token creation
        $user = User::find($row->id);

        // Generate access token
        $token = $user->createToken(
            $request->input('device_name', 'api-token')
        )->plainTextToken;

        return response()->json([
            'accessToken' => $token,
            'user' => [
                'id' => $row->id,
                'name' => $row->name,
                'email' => $row->email,
                'role' => $row->role,
                'status' => $row->status,
            ],
        ], 200);
    }

    public function signOut(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->sendResponse(
            [],
            config('messages.success')
        );
    }
}
