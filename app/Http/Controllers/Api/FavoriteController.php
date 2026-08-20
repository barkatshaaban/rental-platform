<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /**
     * Orodha ya favourites za mtumiaji aliyelogin.
     */
    public function index(Request $request)
    {
        $favorites = $request->user()
            ->favoriteProperties()
            ->with(['images', 'institution'])
            ->get();

        return response()->json($favorites);
    }

    /**
     * Ongeza property kwenye favourites (au usifanye chochote kama tayari ipo).
     */
    public function store(Request $request, Property $property)
    {
        $request->user()->favoriteProperties()->syncWithoutDetaching([$property->id]);

        return response()->json(['message' => 'Imeongezwa kwenye favourites']);
    }

    /**
     * Ondoa property kwenye favourites.
     */
    public function destroy(Request $request, Property $property)
    {
        $request->user()->favoriteProperties()->detach($property->id);

        return response()->json(['message' => 'Imeondolewa kwenye favourites']);
    }
}
