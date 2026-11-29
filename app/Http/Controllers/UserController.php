<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function userLists(): JsonResponse
    {
        $users = DB::table('users')->get();

        Log:info($users);

        $response = [
            'users' => $users,
        ];

        return response()->json($response, 200);
    }

    public function userRegister(Request $request): JsonResponse
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|min:5|max:20',
            'password' => 'required|min:5',
            'c_password' => 'required|same:password',
        ]);

        if ($validator->fails()) {
            return $this->sendError(
                config('messages.validation'),
                $validator->errors(),
                422
            );
        }

        $req = [
            'name',
            'email',
            'phone',
            'password',
        ];

        $input = $request->only($req);

        $input['password'] = bcrypt($input['password']);

        $user = User::create($input);

        $success = [
            'token' => $user->createToken('api')->plainTextToken,
            'name' => $user->name,
        ];

        return $this->sendResponse(
            $success,
            config('messages.success')
        );
    }

    public function userPatch(Request $request, $id): JsonResponse
    {

        $validator = Validator::make($request->all(), [
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email,' . $id,
        'phone' => 'required|string|min:5|max:20',
        'role' => 'required|in:passenger,driver,admin',
        'status' => 'required|in:active,inactive,suspended',
        ]);

        if ($validator->fails()) {
            return $this->sendError(
                config('messages.validation'),
                $validator->errors(),
                422
            );
        }

        $input = $request->only([
        'name',
        'email',
        'phone',
        'role',
        'status',
        ]);

        $input['updated_at'] = now();

        $user = DB::table('users')
        ->where('id', $id)
        ->update($input);

        if (!$user) {
            return $this->sendError('User not found or no changes made.', [], 404);
        }

        return response()->json([
            'user' => 'Updated!',
        ], 200);
    }
}
