<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccommodationRequest;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AccommodationRequestController extends Controller
{
    /**
     * Maombi yote aliyotuma mwanafunzi aliyelogin.
     */
    public function index(Request $request)
    {
        $requests = $request->user()
            ->accommodationRequests()
            ->with(['property.landlord', 'property.images'])
            ->latest()
            ->get();

        return response()->json($requests);
    }

    /**
     * Mwanafunzi anatuma ombi jipya kwa property fulani.
     */
    public function store(Request $request, Property $property)
    {
        $validator = Validator::make($request->all(), [
            'message' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $existing = AccommodationRequest::where('student_id', $request->user()->id)
            ->where('property_id', $property->id)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Una ombi lililopo tayari kwa nyumba hii'], 409);
        }

        $accommodationRequest = AccommodationRequest::create([
            'student_id' => $request->user()->id,
            'property_id' => $property->id,
            'message' => $request->message,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Ombi limetumwa kikamilifu',
            'request' => $accommodationRequest,
        ], 201);
    }

    /**
     * Mwanafunzi anafuta ombi lake mwenyewe (bado halijajibiwa).
     */
    public function destroy(Request $request, AccommodationRequest $accommodationRequest)
    {
        if ($accommodationRequest->student_id !== $request->user()->id) {
            return response()->json(['message' => 'Huna ruhusa ya kufuta ombi hili'], 403);
        }

        $accommodationRequest->update(['status' => 'cancelled']);

        return response()->json(['message' => 'Ombi limefutwa']);
    }
}
