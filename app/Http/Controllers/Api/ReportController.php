<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    /**
     * Mtumiaji yeyote aliyelogin anaripoti property au mtumiaji mwingine
     * anayeshukiwa (mfano listing bandia, landlord asiye na uhalali).
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:property,user',
            'id' => 'required|integer',
            'reason' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $reportable = $request->type === 'property'
            ? Property::find($request->id)
            : User::find($request->id);

        if (! $reportable) {
            return response()->json(['message' => 'Kitu ulichokiripoti hakipatikani'], 404);
        }

        $report = Report::create([
            'reporter_id' => $request->user()->id,
            'reportable_type' => get_class($reportable),
            'reportable_id' => $reportable->id,
            'reason' => $request->reason,
            'status' => 'open',
        ]);

        return response()->json(['message' => 'Ripoti imetumwa, admin atapitia hivi karibuni', 'report' => $report], 201);
    }
}
