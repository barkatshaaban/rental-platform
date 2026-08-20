<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'landlord_id', 'institution_id', 'title', 'description', 'address',
        'latitude', 'longitude', 'price', 'price_period', 'room_type',
        'number_of_rooms', 'beds_per_room', 'total_capacity', 'available_slots',
        'distance_from_campus_km', 'status', 'is_available',
'verified_by', 'verified_at', 'rejection_reason',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'price' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'verified_at' => 'datetime',
    ];

    // ── Relationships ─────────────────────────────────────────

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class);
    }

    public function primaryImage()
    {
        return $this->hasOne(PropertyImage::class)->where('is_primary', true);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'facility_property');
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function requests(): HasMany
    {
        return $this->hasMany(AccommodationRequest::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function reports()
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    // ── Search / filter scopes (student side) ────────────────

    public function scopeVerifiedAndAvailable(Builder $query): Builder
    {
        return $query->where('status', 'verified')->where('is_available', true);
    }

    public function scopePriceBetween(Builder $query, ?float $min, ?float $max): Builder
    {
        return $query
            ->when($min !== null, fn ($q) => $q->where('price', '>=', $min))
            ->when($max !== null, fn ($q) => $q->where('price', '<=', $max));
    }

    public function scopeRoomType(Builder $query, ?string $type): Builder
    {
        return $query->when($type, fn ($q) => $q->where('room_type', $type));
    }

    public function scopeWithinDistance(Builder $query, ?float $km): Builder
    {
        return $query->when($km !== null, fn ($q) => $q->where('distance_from_campus_km', '<=', $km));
    }

    public function scopeHasFacilities(Builder $query, array $facilityIds): Builder
    {
        if (empty($facilityIds)) {
            return $query;
        }

        return $query->whereHas('facilities', function ($q) use ($facilityIds) {
            $q->whereIn('facilities.id', $facilityIds);
        }, '=', count($facilityIds));
    }

    // ── Helpers ───────────────────────────────────────────────

    /**
     * Haversine distance (km) between this property and its institution,
     * used to populate `distance_from_campus_km` when lat/lng are saved.
     */
    public function calculateDistanceFromInstitution(): ?float
    {
        if (! $this->institution || ! $this->latitude || ! $this->longitude
            || ! $this->institution->latitude || ! $this->institution->longitude) {
            return null;
        }

        $earthRadiusKm = 6371;

        $latDelta = deg2rad($this->institution->latitude - $this->latitude);
        $lngDelta = deg2rad($this->institution->longitude - $this->longitude);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($this->latitude)) * cos(deg2rad($this->institution->latitude))
            * sin($lngDelta / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadiusKm * $c, 2);
    }

    public function averageRating(): float
    {
        return round((float) $this->reviews()->avg('rating'), 1);
    }
}
