<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    /**
     * Student writes a review for a property.
     * Rule: one review per student per property (also enforced by a
     * unique constraint on the database migration).
     */
    public function store(Request $request, Property $property)
    {
        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $existing = Review::where('user_id', $request->user()->id)
            ->where('property_id', $property->id)
            ->first();

        if ($existing) {
            return response()->json(['message' => 'You have already reviewed this property'], 409);
        }

        $review = Review::create([
            'user_id' => $request->user()->id,
            'property_id' => $property->id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return response()->json([
            'message' => 'Review submitted successfully',
            'review' => $review,
            'average_rating' => $property->averageRating(),
        ], 201);
    }

    /**
     * All reviews for a given property (anyone can view).
     */
    public function index(Property $property)
    {
        $reviews = $property->reviews()->with('user:id,name')->latest()->get();

        return response()->json([
            'reviews' => $reviews,
            'average_rating' => $property->averageRating(),
        ]);
    }
}
