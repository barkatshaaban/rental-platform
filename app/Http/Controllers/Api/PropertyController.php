<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    /**
     * List verified, available properties, with search + filters.
     */
    public function index(Request $request)
    {
        $query = Property::verifiedAndAvailable()
            ->with(['images', 'facilities', 'institution', 'landlord'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        // Search: ?search=mabibo
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        // Filter: price (?min_price=50000&max_price=150000)
        $query->priceBetween($request->min_price, $request->max_price);

        // Filter: room type (?room_type=double)
        $query->roomType($request->room_type);

        // Filter: distance from campus (?max_distance_km=5)
        $query->withinDistance($request->max_distance_km);

        // Filter: facilities (?facilities=1,2,3)
        if ($request->filled('facilities')) {
            $facilityIds = explode(',', $request->facilities);
            $query->hasFacilities($facilityIds);
        }

        // Filter: institution (?institution_id=4)
        if ($request->filled('institution_id')) {
            $query->where('institution_id', $request->institution_id);
        }

        $properties = $query->latest()->paginate(12);

        return response()->json($properties);
    }

    /**
     * Show a single property in full detail (student "view accommodation").
     */
    public function show(Property $property)
    {
        $property->load(['images', 'facilities', 'institution', 'landlord', 'reviews.user']);
        $property->increment('views_count');

        return response()->json($property);
    }
}
