<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Traits\ApiStatusTrait;

class AuthController extends Controller
{
    use ApiStatusTrait;

    public function login(Request $request)
    {
        // Validate request
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Attempt to authenticate the user
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Invalid login credentials'
            ], 401);
        }

        // Retrieve authenticated user
        $user = Auth::user();

        // Create token
        $token = $user->createToken('auth_token')->plainTextToken;

        // Return user info and token
        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }


public function logout(Request $request)
{
    if (!$request->user()) {
        return $this->error('User not authenticated', 401);
    }
    $request->user()->currentAccessToken()->delete();

    return $this->success([], 'Logged out successfully');
}

}
