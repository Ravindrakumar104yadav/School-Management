<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        $user->assignRole('Teacher');

        // $token = $user->createToken('postman')->plainTextToken;
        $token = Auth::guard('api')->login($user);

        return $this->tokenResponse($token, 201);
        return response()->json([
            'message' => 'User registered successfully.',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // $token = $user->createToken('postman')->plainTextToken;
         if (! $token = Auth::guard('api')->attempt($validated + ['is_active' => true])) {
            return response()->json([
                'message' => 'Invalid email or password',
            ], 401);
        }
        
        $user = auth('api')->user();
        try {
            $response = Http::timeout(5)->post(
                'https://whc25d9cd28153562bc0.free.beeceptor.com',
                [
                    'event' => 'user.login',
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'logged_in_at' => now()->toIso8601String(),
                ]
            );

    Log::info('Beeceptor response: ' . $response->status());

} catch (\Throwable $e) {
    Log::error('Beeceptor webhook failed: ' . $e->getMessage());
}
        // return $this->tokenResponse($token);

        return response()->json([
            'message' => 'Login successful.',
            $this->tokenResponse($token)
        ]);
    }

    public function logout()
    {
        Auth::guard('api')->logout();

        return response()->json([
            'message' => 'Successfully logged out',
        ]);
    }

    public function userCount()
    {
        $count = User::paginate(10);

       return response()->json($count);
    }

    public function uploadFile(Request $request)
    {
        
        $validate = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        $file = $request->file('file');

        $path = $file->store('uploads', 'public');
        
        return response()->json(
            [
                'message' => 'File uploaded successfully',
                'path' => $path
            ]
        );
    }

    private function tokenResponse(
        string $token,
        int $status = 200
    ) {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' =>
                Auth::guard('api')->factory()->getTTL() * 60,
        ], $status);
    }
}
