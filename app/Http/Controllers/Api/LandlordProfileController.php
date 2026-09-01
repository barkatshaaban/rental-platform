<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LandlordProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LandlordProfileController extends Controller
{
    /**
     * Landlord views their current verification status.
     */
    public function show(Request $request)
    {
        $profile = $request->user()->landlordProfile;

        if (! $profile) {
            return response()->json(['message' => 'You have not submitted KYC details yet'], 404);
        }

        return response()->json($profile);
    }

    /**
     * Landlord submits (or updates) their KYC details.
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
            'message' => 'KYC details submitted, awaiting admin verification',
            'profile' => $profile,
        ], 201);
    }
}
