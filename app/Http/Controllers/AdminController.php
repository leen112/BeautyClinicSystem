<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{

    // AdminController.php

    public function createSpecialist(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'specialist_code' => 'required|string|unique:users,specialist_code',
        ]);

        $specialist = User::create([
            'name' => $data['name'],
            'specialist_code' => $data['specialist_code'],
            'role' => 'specialist',
            'password' => null, 
        ]);

        return response()->json([
            'message' => 'Specialist created successfully. Give him the code in person.',
            'specialist' => $specialist
        ]);
    }
}
