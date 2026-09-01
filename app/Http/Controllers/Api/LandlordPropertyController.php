<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccommodationRequest;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LandlordPropertyController extends Controller
{
    /**
     * All listings belonging to the logged-in landlord (any status).
     */
    public function index(Request $request)
    {
        $properties = $request->user()
            ->properties()
            ->with(['images', 'facilities', 'institution'])
            ->latest()
            ->get();

        return response()->json($properties);
    }

    /**
     * Landlord submits a new property, with photos.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'institution_id' => 'nullable|exists:institutions,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'address' => 'required|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'price' => 'required|numeric|min:0',
            'price_period' => 'required|in:month,semester,year',
            'room_type' => 'required|in:single,double,triple,quadruple,self_contained,shared',
            'number_of_rooms' => 'required|integer|min:1',
            'beds_per_room' => 'required|integer|min:1',
            'available_slots' => 'required|integer|min:0',
            'facility_ids' => 'nullable|array',
            'facility_ids.*' => 'exists:facilities,id',
            'images' => 'nullable|array|max:10',
            'images.*' => 'file|mimes:jpg,jpeg,png|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $property = Property::create([
            'landlord_id' => $request->user()->id,
            'institution_id' => $request->institution_id,
            'title' => $request->title,
            'description' => $request->description,
            'address' => $request->address,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'price' => $request->price,
            'price_period' => $request->price_period,
            'room_type' => $request->room_type,
            'number_of_rooms' => $request->number_of_rooms,
            'beds_per_room' => $request->beds_per_room,
            'total_capacity' => $request->number_of_rooms * $request->beds_per_room,
            'available_slots' => $request->available_slots,
            'status' => 'pending', // needs admin verification before students can see it
            'is_available' => true,
        ]);

        // Auto-calculate distance from campus, if institution + coordinates are set
        if ($property->institution_id && $property->latitude && $property->longitude) {
            $property->update(['distance_from_campus_km' => $property->calculateDistanceFromInstitution()]);
        }

        if ($request->filled('facility_ids')) {
            $property->facilities()->sync($request->facility_ids);
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('properties', 'public');
                PropertyImage::create([
                    'property_id' => $property->id,
                    'path' => $path,
                    'is_primary' => $index === 0,
                    'sort_order' => $index,
                ]);
            }
        }

        $property->load(['images', 'facilities', 'institution']);

        return response()->json([
            'message' => 'Property submitted, awaiting admin verification',
            'property' => $property,
        ], 201);
    }

    /**
     * Landlord updates their own listing. Changing key details (title,
     * description, address, price) sends it back to 'pending' for
     * re-verification by admin.
     */
    public function update(Request $request, Property $property)
    {
        if ($property->landlord_id !== $request->user()->id) {
            return response()->json(['message' => 'You are not allowed to edit this listing'], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'address' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric|min:0',
            'available_slots' => 'sometimes|integer|min:0',
            'is_available' => 'sometimes|boolean',
            'facility_ids' => 'nullable|array',
            'facility_ids.*' => 'exists:facilities,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $needsReVerification = $request->hasAny(['title', 'description', 'address', 'price']);

        $property->update($request->only([
            'title', 'description', 'address', 'price',
            'available_slots', 'is_available',
        ]));

        if ($needsReVerification) {
            $property->update(['status' => 'pending']);
        }

        if ($request->filled('facility_ids')) {
            $property->facilities()->sync($request->facility_ids);
        }

        $property->load(['images', 'facilities', 'institution']);

        return response()->json(['message' => 'Listing updated', 'property' => $property]);
    }

    /**
     * Landlord deletes their own listing.
     */
    public function destroy(Request $request, Property $property)
    {
        if ($property->landlord_id !== $request->user()->id) {
            return response()->json(['message' => 'You are not allowed to delete this listing'], 403);
        }

        $property->delete(); // soft delete - not permanently removed from the database

        return response()->json(['message' => 'Listing deleted']);
    }

    /**
     * All requests sent to this landlord's listings.
     */
    public function requests(Request $request)
    {
        $requests = AccommodationRequest::whereHas('property', function ($q) use ($request) {
            $q->where('landlord_id', $request->user()->id);
        })->with(['student:id,name,email,phone', 'property:id,title'])
            ->latest()
            ->get();

        return response()->json($requests);
    }

    /**
     * Landlord responds to a student's request (accept or reject).
     */
    public function respondToRequest(Request $request, AccommodationRequest $accommodationRequest)
    {
        if ($accommodationRequest->property->landlord_id !== $request->user()->id) {
            return response()->json(['message' => 'You are not allowed to respond to this request'], 403);
        }

        $validator = Validator::make($request->all(), [
            'action' => 'required|in:accept,reject',
            'response' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->action === 'accept') {
            $accommodationRequest->accept($request->response);
        } else {
            $accommodationRequest->reject($request->response);
        }

        return response()->json([
            'message' => 'Response submitted successfully',
            'request' => $accommodationRequest->fresh(),
        ]);
    }
}
