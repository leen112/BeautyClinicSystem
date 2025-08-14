<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\{Reservation, WorkTime, Service};
use App\Models\User;


use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\Notification;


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
            'age' => 'nullable|date',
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

        return response()->json(['message' => 'Profile updated successfully.', 'user' => $user->fresh()]);
    }

    public function getSpecialistProfile(Request $request)
    {
        $specialist = $request->user();

        if ($specialist->role !== 'specialist') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $specialist->load('services');

        return response()->json(['specialist' => $specialist]);
    }

    public function updateServices(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'services' => 'required|array',
            'services.*' => 'exists:services,id',
        ]);
        $user->services()->sync($data['services']);
        return response()->json(['message' => 'Services updated successfully.']);
    }

    // lanaZ ( bug fixed )
    public function getMyReservations(Request $request)
    {
        $specialist = $request->user();
        if ($specialist->role !== 'specialist') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $reservations = Reservation::where('specialist_id', $specialist->id)
            ->with(['user:id,name,image', 'service:id,name,duration_minutes'])
            ->orderBy('date')
            ->orderBy('time')
            ->get();
        return response()->json($reservations);
    }

    public function getArchivedReservations(Request $request)
    {
        $specialist = $request->user();
        if ($specialist->role !== 'specialist') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $reservations = Reservation::where('specialist_id', $specialist->id)
            ->where('status', 'archived')
            ->with(['user:id,name,image', 'service:id,name,duration'])
            ->orderByDesc('date')
            ->get();
        return response()->json($reservations);
    }

    public function markReservationAsCompleted(Request $request, $id, Messaging $messaging)
    {
        $data = $request->validate([
            'instructions' => 'nullable|string', // Instructions are optional
        ]);
    
        $specialist = $request->user();
        $reservation = Reservation::where('id', $id)
            ->where('specialist_id', $specialist->id)
            ->firstOrFail();
    
        $reservation->update([
            'status' => 'archived',
            'recommendations' => $data['instructions'] ?? null // Save the instructions
        ]);
    
        // - Notification Code 
        $customer = User::find($reservation->user_id);
        if ($customer && $customer->fcm_token) {
            $notification = Notification::create(
                'Session Complete!',
                'Your specialist has added instructions for your completed ' . $reservation->service->name . ' session.'
            );
    
            $message = CloudMessage::withTarget('token', $customer->fcm_token)
                ->withNotification($notification)
                ->withData(['instructions' => $data['instructions'] ?? '']); // Send instructions in the data payload
    
            try {
                $messaging->send($message);
                Log::info('Post-session instruction notification sent to user ID: ' . $customer->id);
            } catch (\Exception $e) {
                Log::error('Failed to send instruction notification to user ID ' . $customer->id . ': ' . $e->getMessage());
            }
        }
    
        return response()->json(['message' => 'Reservation marked as completed and instructions sent.']);
    }

    public function setWorkDays(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'days' => 'required|array',
            'days.*.day_of_week' => 'required|string|in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'days.*.from_time' => 'required|string',
            'days.*.from_period' => 'required|in:AM,PM',
            'days.*.to_time' => 'required|string',
            'days.*.to_period' => 'required|in:AM,PM',
        ]);

        $convertTo24Hour = function ($time, $period) {
            $time24 = \DateTime::createFromFormat('h:i A', $time . ' ' . $period);
            return $time24 ? $time24->format('H:i') : null;
        };

        // عشان تضارب الاوقات
        for ($i = 0; $i < count($data['days']); $i++) {
            $from_i = $convertTo24Hour($data['days'][$i]['from_time'], $data['days'][$i]['from_period']);
            $to_i = $convertTo24Hour($data['days'][$i]['to_time'], $data['days'][$i]['to_period']);
            $day_i = $data['days'][$i]['day_of_week'];

            for ($j = $i + 1; $j < count($data['days']); $j++) {
                $from_j = $convertTo24Hour($data['days'][$j]['from_time'], $data['days'][$j]['from_period']);
                $to_j = $convertTo24Hour($data['days'][$j]['to_time'], $data['days'][$j]['to_period']);
                $day_j = $data['days'][$j]['day_of_week'];

                if ($day_i === $day_j) {
                    if (!(($to_i <= $from_j) || ($from_i >= $to_j))) {
                        return response()->json(['message' => "Time conflict between intervals on {$day_i}"], 422);
                    }
                }
            }
        }

        // حذف الأوقات القديمة
        $user->workTimes()->delete();

        foreach ($data['days'] as $day) {
            $from = $convertTo24Hour($day['from_time'], $day['from_period']);
            $to = $convertTo24Hour($day['to_time'], $day['to_period']);

            if (!$from || !$to) {
                return response()->json(['message' => 'Invalid time format'], 422);
            }

            if ($to <= $from) {
                return response()->json(['message' => "End time must be after start time for {$day['day_of_week']}"], 422);
            }

            $user->workTimes()->create([
                'day_of_week' => $day['day_of_week'],
                'from_time' => $from,
                'to_time' => $to,
            ]);
        }

        return response()->json(['message' => 'Work schedule saved successfully.']);
    }



    public function getWorkDays(Request $request)
    {
        $user = $request->user();
        $days = $user->workTimes()->orderBy('day_of_week')->get();
        return response()->json($days);
    }

    public function rejectReservation(Request $request, $id, Messaging $messaging)
    {
        $specialist = $request->user();
        $reservation = Reservation::where('id', $id)
            ->where('specialist_id', $specialist->id)
            ->firstOrFail();
    
        // Notification
        $customer = User::find($reservation->user_id);
        if ($customer && $customer->fcm_token) {
            $notification = Notification::create(
                'Reservation Canceled',
                'Unfortunately, your booking for ' . $reservation->service->name . ' has been canceled by the specialist.'
            );
    
            $message = CloudMessage::withTarget('token', $customer->fcm_token)
                ->withNotification($notification);
    
            try {
                $messaging->send($message);
                // Log success
                Log::info('Rejection notification sent to user ID: ' . $customer->id);
            } catch (\Exception $e) {
                // Log failure
                Log::error('Failed to send rejection notification to user ID ' . $customer->id . ': ' . $e->getMessage());
            }
        }
    
        $reservation->delete();
    
        return response()->json(['message' => 'Reservation rejected and deleted.']);
    }


    public function addMyService(Request $request, $serviceId)
    {
        $specialist = $request->user();

        if ($specialist->role !== 'specialist') {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $service = Service::findOrFail($serviceId);

        if ($specialist->services()->where('service_id', $serviceId)->exists()) {
            $specialist->services()->detach($serviceId);
            $message = 'Service removed successfully.';
        } else {

            $specialist->services()->attach($serviceId);
            $message = 'Service added successfully.';
        }

        return response()->json(['message' => $message]);
    }

    public function getAllServices()
    {
        return response()->json(Service::all());
    }

    public function getMyServices(Request $request)
    {
        $specialist = $request->user();

        if ($specialist->role !== 'specialist') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $services = $specialist->services()->get();

        return response()->json(['services' => $services]);
    }


    //LanaZ
        public function requestCancellation(Request $request, $id, Messaging $messaging)
    {
        $specialist = $request->user();
        $reservation = Reservation::where('id', $id)
            ->where('specialist_id', $specialist->id)
            ->firstOrFail();
    
        // Mark reservation as pending cancellation (wait fro admin acceptance)
        $reservation->update(['cancellation_status' => 'pending']);
    
        // - Notify admin
        $admin = User::where('role', 'admin')->first(); // Assumes one admin
        if ($admin && $admin->fcm_token) {
            $notification = Notification::create(
                'Cancellation Request',
                'Specialist ' . $specialist->name . ' has requested to cancel a booking.'
            );
            $message = CloudMessage::withTarget('token', $admin->fcm_token)->withNotification($notification);
    
            try {
                $messaging->send($message);
                Log::info('Cancellation request notification sent to admin for reservation ID: ' . $id);
            } catch (\Exception $e) {
                Log::error('Failed to send cancellation request to admin: ' . $e->getMessage());
            }
        }
    
        return response()->json(['message' => 'Cancellation request sent to admin for approval.']);
    }
    
}
