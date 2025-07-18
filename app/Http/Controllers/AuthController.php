<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;


class AuthController extends Controller
{
    public function registerUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:users',
            'password' => 'required|confirmed|min:6',
            'age' => 'required|integer|min:12',//معدلة تذكري خبريهن
            'gender' => 'required|in:male,female',
            'phone' => 'required|string',
            'has_disease' => 'required|boolean',
            'diseases' => 'nullable|array',
            'diseases.*' => 'exists:diseases,id',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'password' => Hash::make($data['password']),
            'age' => $data['age'],
            'gender' => $data['gender'],
            'phone' => $data['phone'],
            'has_disease' => $data['has_disease'],
            'role' => 'user',
        ]);
        if (!empty($data['diseases'])) {
            $user->diseases()->sync($data['diseases']);
        }
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully.',
            'user' => $user,
            'token' => $token,
            'role' => $user->role,
        ], 201);
    }

    public function registerSpecialist(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'specialist_code' => 'required|string',
            'password' => 'required|string|confirmed|min:6',
        ]);

        $user = User::where('name', $data['name'])->where('role', 'specialist')->first();

        if (!$user) {
            return response()->json(['message' => 'Specialist not found.'], 404);
        }

        if ($user->specialist_code !== $data['specialist_code']) {
            return response()->json(['message' => 'Invalid specialist code.'], 403);
        }

        if (!is_null($user->password)) {
            return response()->json(['message' => 'Specialist already registered. Please login instead.'], 400);
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Specialist registered successfully.',
            'token' => $token,
            'role' => $user->role,
        ]);
    }



    public function login(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('name', $data['name'])->first();

        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        // التحقق من كلمة السر لكل الأدوار
        if (!Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Incorrect password.'], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Logged in successfully.',
            'token' => $token,
            'user' => $user,
            'role' => $user->role
        ]);

    }


    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }
}
