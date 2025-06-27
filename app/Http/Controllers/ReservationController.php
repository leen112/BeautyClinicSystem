<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReservationController extends Controller
{
    public function book(Request $request)
    {
        $data = $request->validate([
            'service_id' => 'required|exists:services,id',
            'specialist_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'time' => 'required|string',
            'payment_method' => 'required|in:wallet,points',
        ]);

        $user = $request->user();

        if (Carbon::parse($data['date'])->lt(Carbon::today())) {
            return response()->json(['message' => 'You cannot book in the past.'], 422);
        }

        $service = Service::with('specialists')->findOrFail($data['service_id']);
        $specialist = $service->specialists->where('id', $data['specialist_id'])->first();
        if (!$specialist) {
            return response()->json(['message' => 'This specialist does not provide the selected service.'], 422);
        }

        $price_wallet = $service->price;
        $price_points = $service->points_price;

        if ($data['payment_method'] == 'wallet') {
            if ($user->wallet < $price_wallet) {
                return response()->json(['message' => 'Insufficient wallet balance.'], 422);
            }
            $user->wallet -= $price_wallet;
            $total_price = $price_wallet;
        } else {
            if (!$price_points || $user->points < $price_points) {
                return response()->json(['message' => 'Insufficient points or points payment not supported.'], 422);
            }
            $user->points -= $price_points;
            $total_price = $price_points;
        }


        DB::transaction(function () use ($user, $data, $total_price) {
            $user->save();
            Reservation::create([
                'user_id' => $user->id,
                'service_id' => $data['service_id'],
                'specialist_id' => $data['specialist_id'],
                'date' => $data['date'],
                'time' => $data['time'],
                'status' => 'current',
                'payment_method' => $data['payment_method'],
                'total_price' => $total_price,
            ]);
        });

        return response()->json(['message' => 'Reservation created successfully.']);
    }


    public function current(Request $request)
    {
        $user = $request->user();
        $reservations = Reservation::where('user_id', $request->input('user_id'))
            ->with('service')
            ->where('status', 'current')
            ->get();

        return response()->json($reservations);
    }

    public function archived(Request $request)
    {
        $user = $request->user();
        $reservations = Reservation::where('user_id', $request->input('user_id'))
            ->with('service')
            ->where('status', 'archived')
            ->get();

        return response()->json($reservations);
    }

    public function cancel(Request $request, $id)
    {
        $user = $request->user();

        $reservation = Reservation::where('id', $id)
            ->where('user_id', $user->id)
            ->where('status', 'current')
            ->first();

        if (!$reservation) {
            return response()->json(['message' => 'No reservation found to cancel.'], 404);
        }

        $bookingDate = $reservation->date->format('Y-m-d');
        $today = now()->format('Y-m-d');

        if ($bookingDate === $today) {
            $price = $reservation->total_price ?? 0;

            $refundAmount = $price * 0.8;

            $user->wallet += $refundAmount;
            $user->save();

            // تذكري لنوشة هون حنعمل الدفع

            $message = 'Reservation cancelled on the same day. 20% fee deducted. Refund amount: ' . $refundAmount;
        } else {
            $message = 'Reservation cancelled successfully.';
        }

        $reservation->delete();

        return response()->json(['message' => $message]);
    }
}
