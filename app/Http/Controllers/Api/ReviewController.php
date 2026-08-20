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
     * Mwanafunzi anaandika review kwenye property fulani.
     * Kanuni: review moja tu kwa kila mwanafunzi kwa kila property
     * (imelindwa pia na "unique" kwenye database migration).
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
            return response()->json(['message' => 'Umeshaandika review kwenye nyumba hii tayari'], 409);
        }

        $review = Review::create([
            'user_id' => $request->user()->id,
            'property_id' => $property->id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return response()->json([
            'message' => 'Review imetumwa kikamilifu',
            'review' => $review,
            'average_rating' => $property->averageRating(),
        ], 201);
    }

    /**
     * Reviews zote za property fulani (mtu yeyote anaweza kuona).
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
