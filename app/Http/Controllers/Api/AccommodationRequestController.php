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
     * All requests sent by the logged-in student.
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
     * Student sends a new request for a property.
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
            return response()->json(['message' => 'You already have a pending request for this property'], 409);
        }

        $accommodationRequest = AccommodationRequest::create([
            'student_id' => $request->user()->id,
            'property_id' => $property->id,
            'message' => $request->message,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Request sent successfully',
            'request' => $accommodationRequest,
        ], 201);
    }

    /**
     * Student cancels their own request (still unanswered).
     */
    public function destroy(Request $request, AccommodationRequest $accommodationRequest)
    {
        if ($accommodationRequest->student_id !== $request->user()->id) {
            return response()->json(['message' => 'You are not allowed to cancel this request'], 403);
        }

        $accommodationRequest->update(['status' => 'cancelled']);

        return response()->json(['message' => 'Request cancelled']);
    }
}
