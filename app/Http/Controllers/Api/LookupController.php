<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Institution;
use App\Models\LandlordProfile;
use App\Models\Property;

class LookupController extends Controller
{
    /**
     * Simple read-only lists used to populate dropdowns/checkboxes
     * on the frontend (register form, add-listing form, filters).
     */
    public function institutions()
    {
        return response()->json(Institution::orderBy('name')->get());
    }

    public function facilities()
    {
        return response()->json(Facility::orderBy('name')->get());
    }

    /**
     * Public platform stats shown on the homepage hero section.
     */
    public function stats()
    {
        return response()->json([
            'rooms_listed' => Property::verifiedAndAvailable()->count(),
            'verified_landlords' => LandlordProfile::where('verification_status', 'verified')->count(),
            'campus_areas' => Institution::count(),
        ]);
    }
}
