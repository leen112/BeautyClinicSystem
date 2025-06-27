<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Reservation;
use App\Models\Service;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request)// ليقيم المسيو
    {
        $data = $request->validate([
            'reservation_id' => 'required|exists:reservations,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
        ]);

        $reservation = Reservation::with('service')->where('id', $data['reservation_id'])->firstOrFail();


        if ($reservation->status !== 'archived') {
            return response()->json(['message' => 'You can only review after the session is completed.'], 403);
        }


        if ($reservation->review) {
            return response()->json(['message' => 'You already submitted a review for this reservation.'], 422);
        }

        $review = Review::create([
            'user_id' => $reservation->user_id,
            'service_id' => $reservation->service_id,
            'reservation_id' => $reservation->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        return response()->json(['message' => 'Review submitted.', 'review' => $review]);
    }

    public function getServiceReviews($service_id)
    {
        $reviews = Review::where('service_id', $service_id)
            ->with('user:id,name,image')
            ->latest()
            ->get();

        $average = round($reviews->avg('rating'), 1);

        return response()->json([
            'average_rating' => $average,
            'reviews' => $reviews,
        ]);
    }
}
