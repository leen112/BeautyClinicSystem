<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Service;
use App\Models\Reservation;
use App\Models\WorkTime;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class UserController extends Controller
{
    public function getAllSpecialists()
    {
        return response()->json(
            User::where('role', 'specialist')->with('services')->get()
        );
    }

    public function getAllServices()
    {
        return response()->json(Service::with('specialists')->get());
    }

    public function getSpecialOffers()
    {
        $services = Service::where('is_offer', true)
            ->with(['specialists' => function ($query) {
                $query->where('role', 'specialist');
            }])
            ->get();

        return response()->json($services);
    }

    public function profile(Request $request)
    {
        $user = $request->user()->load('diseases');

        $age = $user->age ? Carbon::parse($user->age)->age : null;

        return response()->json([
            'user' => $user,
            'calculated_age' => $age,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'image' => 'nullable|image',
            'diseases' => 'nullable|array',
            'diseases.*' => 'exists:diseases,id',
            'bio' => 'nullable|string',
            'age' => 'nullable|date|before:today',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('users', 'public');
        }

        $user->update($data);

        if (!empty($data['diseases'])) {
            $user->diseases()->sync($data['diseases']);
        }

        return response()->json(['message' => 'Profile updated.']);
    }

    public function getServiceDetails($id)
    {
        $service = Service::with('reviews.user')->findOrFail($id);

        $averageRating = $service->reviews->avg('rating');

        return response()->json([
            'id' => $service->id,
            'name' => $service->name,
            'image' => $service->image,
            'description' => $service->description,
            'duration' => $service->duration_minutes,
            'price_wallet' => $service->price,
            'price_points' => $service->points_price,
            'average_rating' => round($averageRating, 1),
        ]);
    }

    public function getAvailableTimes(Request $request)
    {
        $data = $request->validate([
            'specialist_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'service_id' => 'required|exists:services,id'
        ]);

        $serviceDuration = Service::findOrFail($data['service_id'])->duration_minutes;

        if (!is_numeric($serviceDuration)) {
            return response()->json(['message' => 'Invalid service duration'], 422);
        }

        $serviceDuration = (int) $serviceDuration;

        $date = Carbon::parse($data['date']);
        $dayName = $date->format('l');

        $workTime = WorkTime::where('specialist_id', $data['specialist_id'])
            ->where('day_of_week', $dayName)
            ->first();

        if (!$workTime) {
            return response()->json([]);
        }

        $start = Carbon::parse($workTime->from_time);
        $end = Carbon::parse($workTime->to_time);

        $allSlots = collect();

        while ($start->lt($end)) {
            $slotStart = $start->format('H:i');
            $slotEnd = $start->copy()->addMinutes($serviceDuration);

            if ($slotEnd->gt($end)) {
                break;
            }

            $allSlots->push($slotStart);
            $start = $slotEnd;
        }

        $reserved = Reservation::where('specialist_id', $data['specialist_id'])
            ->where('date', $data['date'])
            ->pluck('time');

        $freeSlots = $allSlots->diff($reserved)->values();

        return response()->json($freeSlots);
    }

        public function updateFcmToken(Request $request)
    {
        $request->validate(['fcm_token' => 'required|string']);
        $request->user()->update(['fcm_token' => $request->fcm_token]);
        return response()->json(['message' => 'FCM token updated successfully.']);
    }
}
