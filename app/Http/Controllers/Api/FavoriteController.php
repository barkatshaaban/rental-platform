<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /**
     * List of favourites for the logged-in user.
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
     * Add a property to favourites (does nothing if already saved).
     */
    public function store(Request $request, Property $property)
    {
        $request->user()->favoriteProperties()->syncWithoutDetaching([$property->id]);

        return response()->json(['message' => 'Added to favourites']);
    }

    /**
     * Remove a property from favourites.
     */
    public function destroy(Request $request, Property $property)
    {
        $request->user()->favoriteProperties()->detach($property->id);

        return response()->json(['message' => 'Removed from favourites']);
    }
}
