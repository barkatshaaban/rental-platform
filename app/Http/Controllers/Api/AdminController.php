<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LandlordProfile;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    // ── Landlord verification ──────────────────────────────────

    /**
     * Landlords wote wanaosubiri uthibitisho (KYC pending).
     */
    public function pendingLandlords()
    {
        $landlords = LandlordProfile::where('verification_status', 'pending')
            ->with('user:id,name,email,phone')
            ->latest()
            ->get();

        return response()->json($landlords);
    }

    public function verifyLandlord(Request $request, LandlordProfile $landlordProfile)
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:approve,reject',
            'rejection_reason' => 'required_if:action,reject|nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $admin = $request->user();

        if ($request->action === 'approve') {
            $landlordProfile->update([
                'verification_status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);
            ActivityLog::record($admin->id, 'verified_landlord', $landlordProfile);
        } else {
            $landlordProfile->update([
                'verification_status' => 'rejected',
                'rejection_reason' => $request->rejection_reason,
            ]);
            ActivityLog::record($admin->id, 'rejected_landlord', $landlordProfile, [
                'reason' => $request->rejection_reason,
            ]);
        }

        return response()->json([
            'message' => 'Uamuzi umehifadhiwa',
            'profile' => $landlordProfile->fresh(),
        ]);
    }

    // ── Property verification ──────────────────────────────────

    /**
     * Properties zote zinazosubiri uthibitisho.
     */
    public function pendingProperties()
    {
        $properties = Property::where('status', 'pending')
            ->with(['landlord:id,name,email', 'institution', 'images', 'facilities'])
            ->latest()
            ->get();

        return response()->json($properties);
    }

    public function verifyProperty(Request $request, Property $property)
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:approve,reject',
            'rejection_reason' => 'required_if:action,reject|nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $admin = $request->user();

        if ($request->action === 'approve') {
            $property->update([
                'status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);
            ActivityLog::record($admin->id, 'verified_property', $property);
        } else {
            $property->update([
                'status' => 'rejected',
                'rejection_reason' => $request->rejection_reason,
            ]);
            ActivityLog::record($admin->id, 'rejected_property', $property, [
                'reason' => $request->rejection_reason,
            ]);
        }

        return response()->json([
            'message' => 'Uamuzi umehifadhiwa',
            'property' => $property->fresh(),
        ]);
    }

    /**
     * Admin anaweza kuzima listing yoyote (mfano ripoti ya udanganyifu).
     */
    public function suspendProperty(Request $request, Property $property)
    {
        $property->update(['status' => 'suspended']);
        ActivityLog::record($request->user()->id, 'suspended_property', $property);

        return response()->json(['message' => 'Listing imezimwa', 'property' => $property->fresh()]);
    }
    // ── User management ──────────────────────────────────────

    public function users(Request $request)
    {
        $query = \App\Models\User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->latest()->paginate(20);

        return response()->json($users);
    }

    public function suspendUser(Request $request, \App\Models\User $user)
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Huwezi kujizima mwenyewe'], 422);
        }

        $user->update(['status' => 'suspended']);
        ActivityLog::record($request->user()->id, 'suspended_user', $user);

        return response()->json(['message' => 'Mtumiaji amezimwa', 'user' => $user->fresh()]);
    }

    public function reactivateUser(Request $request, \App\Models\User $user)
    {
        $user->update(['status' => 'active']);
        ActivityLog::record($request->user()->id, 'reactivated_user', $user);

        return response()->json(['message' => 'Mtumiaji amerudishwa active', 'user' => $user->fresh()]);
    }

    // ── Reports ───────────────────────────────────────────────

    public function reports(Request $request)
    {
        $query = \App\Models\Report::with(['reporter:id,name', 'reportable']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $reports = $query->latest()->get();

        return response()->json($reports);
    }

    public function resolveReport(Request $request, \App\Models\Report $report)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:reviewing,resolved,dismissed',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $report->update([
            'status' => $request->status,
            'handled_by' => $request->user()->id,
            'admin_notes' => $request->admin_notes,
        ]);

        ActivityLog::record($request->user()->id, 'resolved_report', $report);

        return response()->json(['message' => 'Report imesasishwa', 'report' => $report->fresh()]);
    }

    // ── Activity log ──────────────────────────────────────────

    public function activityLog()
    {
        $logs = ActivityLog::with('user:id,name,role')->latest()->paginate(30);

        return response()->json($logs);
    }}
