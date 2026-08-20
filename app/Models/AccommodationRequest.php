<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccommodationRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id', 'property_id', 'message', 'status',
        'landlord_response', 'responded_at',
    ];

    protected $casts = ['responded_at' => 'datetime'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function accept(?string $response = null): void
    {
        $this->update([
            'status' => 'accepted',
            'landlord_response' => $response,
            'responded_at' => now(),
        ]);
    }

    public function reject(?string $response = null): void
    {
        $this->update([
            'status' => 'rejected',
            'landlord_response' => $response,
            'responded_at' => now(),
        ]);
    }
}
