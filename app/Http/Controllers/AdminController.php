<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Service;

use App\Models\Reservation;
use App\Models\Setting;

use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Contract\Messaging;
use Illuminate\Support\Facades\Log;

// use Maatwebsite\Excel\Facades\Excel; 
// use App\Exports\ReservationsExport;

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


    // lanaZ
    public function approveCancellation($id, Messaging $messaging)
    {
        $reservation = Reservation::with(['user', 'specialist', 'service'])->find($id);
    
        if (!$reservation || $reservation->cancellation_status !== 'pending') {
            return response()->json(['message' => 'Reservation not found or no pending cancellation request.'], 404);
        }
    
        $customer = $reservation->user;
        $specialist = $reservation->specialist;
    
        // -Notify Customer 
        if ($customer && $customer->fcm_token) {
            $customerNotification = Notification::create('Booking Canceled', 'Your booking for ' . $reservation->service->name . ' has been canceled by the admin.');
            $customerMessage = CloudMessage::withTarget('token', $customer->fcm_token)->withNotification($customerNotification);
            try { $messaging->send($customerMessage); Log::info('Cancellation approval sent to user ID: ' . $customer->id); } catch (\Exception $e) { Log::error('Failed to send cancellation approval to user ID ' . $customer->id . ': ' . $e->getMessage()); }
        }
    
        // -Notify Specialist 
        if ($specialist && $specialist->fcm_token) {
            $specialistNotification = Notification::create('Cancellation Approved', 'Your request to cancel the booking for ' . $customer->name . ' has been approved.');
            $specialistMessage = CloudMessage::withTarget('token', $specialist->fcm_token)->withNotification($specialistNotification);
            try { $messaging->send($specialistMessage); Log::info('Cancellation approval sent to specialist ID: ' . $specialist->id); } catch (\Exception $e) { Log::error('Failed to send cancellation approval to specialist ID ' . $specialist->id . ': ' . $e->getMessage()); }
        }
    
        $reservation->delete();
    
        return response()->json(['message' => 'Cancellation approved. Customer and specialist have been notified.']);
    }    

    public function rejectCancellation(Request $request, $id, Messaging $messaging)
    {
        $reservation = Reservation::with(['user', 'specialist'])->find($id);
    
        if (!$reservation || $reservation->cancellation_status !== 'pending') {
            return response()->json(['message' => 'Reservation not found or no pending cancellation request.'], 404);
        }
    
        // Reset the cancellation status
        $reservation->update(['cancellation_status' => null]);
    
        $specialist = $reservation->specialist;
    
        // - Notify Specialist Only 
        if ($specialist && $specialist->fcm_token) {
            $notification = Notification::create('Cancellation Rejected', 'Your request to cancel the booking for ' . $reservation->user->name . ' has been rejected by the admin.');
            $message = CloudMessage::withTarget('token', $specialist->fcm_token)->withNotification($notification);
            try {
                $messaging->send($message);
                Log::info('Cancellation rejection sent to specialist ID: ' . $specialist->id);
            } catch (\Exception $e) {
                Log::error('Failed to send cancellation rejection to specialist ID ' . $specialist->id . ': ' . $e->getMessage());
            }
        }
    
        return response()->json(['message' => 'Cancellation request rejected. Specialist has been notified.']);
    }

    public function updatePointSettings(Request $request)
    {
        $data = $request->validate([
            'earn_rate' => 'required|numeric|min:0', // points earned per dollar
            'redeem_value' => 'required|numeric|min:0', // dollar value of 1 point
        ]);
    
        // Use updateOrCreate to either create the setting or update it if it already exists.
        Setting::updateOrCreate(
            ['key' => 'points_earn_rate'],
            ['value' => $data['earn_rate']]
        );
    
        Setting::updateOrCreate(
            ['key' => 'points_redeem_value'],
            ['value' => $data['redeem_value']]
        );
    
        return response()->json(['message' => 'Point system settings have been updated.']);
    }

    // public function exportReservations()
    // {
    //     return Excel::download(new ReservationsExport, 'reservations.csv');
    // }
    
}
