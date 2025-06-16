<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class SpecialistController extends Controller
{

    public function completeProfile(Request $request)
    {
        $user = $request->user();

        $rules = [
            'name' => 'nullable|string|max:255',
            'password' => 'nullable|confirmed|min:6',
            'current_password' => 'required_with:password|string',
            'bio' => 'nullable|string',
            'gender' => 'nullable|in:male,female',
            'age' => 'nullable|integer',
            'phone' => 'nullable|string',
            'image' => 'nullable|image',
            'email' => 'nullable|email|unique:users,email,' . $user->id,
        ];

        $data = $request->validate($rules);


        if (isset($data['password']) && !is_null($data['password'])) {
            if (!Hash::check($data['current_password'], $user->password)) {
                return response()->json(['message' => 'Current password is incorrect.'], 403);
            }

            $data['password'] = bcrypt($data['password']);
        } else {
            unset($data['password']);
        }

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('specialists', 'public');
        }

        $user->update($data);

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => $user->fresh()  
        ]);
    }

    public function getSpecialistProfile(Request $request)
    {
        $specialist = $request->user();

        if ($specialist->role !== 'specialist') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'specialist' => $specialist,
        ]);
    }
}
