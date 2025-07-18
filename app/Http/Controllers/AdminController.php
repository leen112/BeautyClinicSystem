<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Service;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function createSpecialist(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'specialist_code' => 'required|string|unique:users,specialist_code',
            'services' => 'nullable|array',
            'services.*' => 'exists:services,id',
        ]);

        $specialist = User::create([
            'name' => $data['name'],
            'specialist_code' => $data['specialist_code'],
            'role' => 'specialist',
            'password' => null,
        ]);

        if (!empty($data['services'])) {
            $specialist->services()->sync($data['services']);
        }

        return response()->json([
            'message' => 'Specialist created and linked with services successfully.',
            'specialist' => $specialist
        ]);
    }


    public function addService(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required',
            'duration_minutes' => 'required|string|min:1',
            'points_price' => 'required',
            'description' => 'nullable|string',
            'image' => 'nullable|image',
            'is_offer' => 'nullable|boolean',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('services', 'public');
        }

        $service = \App\Models\Service::create($data);

        return response()->json(['message' => 'Service created successfully.', 'service' => $service]);
    }

    public function updateService(Request $request, $id)
    {
        $service = \App\Models\Service::findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric',
            'duration_minutes' => 'sometimes|integer|min:1',
            'points_price' => 'nullable|integer',
            'description' => 'nullable|string',
            'image' => 'nullable|image',
            'is_offer' => 'nullable|boolean',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('services', 'public');
        }

        $service->update($data);

        return response()->json(['message' => 'Service updated.', 'service' => $service]);
    }

    public function getAllServices()
    {
        $services = Service::all();
        return response()->json($services);
    }

    public function deleteService($id)
    {
        $service = Service::findOrFail($id);

        if ($service->image) {
            Storage::disk('public')->delete($service->image);
        }

        $service->delete();

        return response()->json(['message' => 'Service deleted successfully.']);
    }

    public function toggleOffer($id)
    {
        $service = Service::with('specialists')->findOrFail($id);
        $service->is_offer = !$service->is_offer;
        $service->save();

        return response()->json([
            'message' => $service->is_offer ? 'Offer activated.' : 'Offer deactivated.',
            'service' => $service
        ]);
    }

    public function getAllSpecialists()
    {
        $specialists = User::where('role', 'specialist')->get();
        return response()->json($specialists);
    }

    public function deleteSpecialist($id)
    {
        $specialist = User::where('role', 'specialist')->findOrFail($id);
        $specialist->delete();

        return response()->json(['message' => 'Specialist deleted successfully.']);
    }
}
