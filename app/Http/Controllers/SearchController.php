<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Service;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $keyword = $request->query('q');

        if (!$keyword) {
            return response()->json(['message' => 'Search keyword is required.'], 400);
        }

        $specialists = User::where('role', 'specialist')
            ->where('name', 'like', '%' . $keyword . '%')
            ->with('services')
            ->get();

        $services = Service::where('name', 'like', '%' . $keyword . '%')
            ->with(['specialists' => function ($query) {
                $query->where('role', 'specialist');
            }])
            ->get();

        return response()->json([
            'specialists' => $specialists,
            'services' => $services,
        ]);
    }
}
