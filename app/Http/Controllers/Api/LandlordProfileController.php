<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LandlordProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LandlordProfileController extends Controller
{
    /**
     * Landlord anaona hali ya uthibitisho wake wa sasa.
     */
    public function show(Request $request)
    {
        $profile = $request->user()->landlordProfile;

        if (! $profile) {
            return response()->json(['message' => 'Bado hujawasilisha taarifa za KYC'], 404);
        }

        return response()->json($profile);
    }

    /**
     * Landlord anawasilisha (au anasasisha) taarifa zake za KYC.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_name' => 'nullable|string|max:255',
            'national_id_number' => 'required|string|max:50',
            'id_document' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $path = $request->file('id_document')->store('kyc', 'public');

        $profile = LandlordProfile::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'business_name' => $request->business_name,
                'national_id_number' => $request->national_id_number,
                'id_document_path' => $path,
                'verification_status' => 'pending',
                'verified_by' => null,
                'verified_at' => null,
                'rejection_reason' => null,
            ]
        );

        return response()->json([
            'message' => 'Taarifa za KYC zimewasilishwa, unasubiri uthibitisho wa admin',
            'profile' => $profile,
        ], 201);
    }
}
