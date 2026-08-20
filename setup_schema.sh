#!/usr/bin/env bash
# Setup script: rental-platform schema (Awamu 2)
# Endesha hii ndani ya folder ya mradi: ~/Projects/rental-platform
set -e
echo ">>> Kuunda migrations, models, na seeders..."

mkdir -p "$(dirname "database/migrations/2024_01_01_000001_create_institutions_table.php")"
cat > database/migrations/2024_01_01_000001_create_institutions_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Higher Education Institutions (HEIs) that students belong to and
     * that properties are measured against for "distance from campus".
     */
    public function up(): void
    {
        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institutions');
    }
};
PHP_EOF

mkdir -p "$(dirname "database/migrations/2024_01_01_000003_create_landlord_profiles_table.php")"
cat > database/migrations/2024_01_01_000003_create_landlord_profiles_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extra data that only landlords need, kept out of the main users
     * table so students/admins don't carry unused columns.
     * This is what the Admin "Verify landlords" feature operates on.
     */
    public function up(): void
    {
        Schema::create('landlord_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('business_name')->nullable();
            $table->string('national_id_number')->nullable();
            $table->string('id_document_path')->nullable(); // uploaded ID/business license
            $table->enum('verification_status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landlord_profiles');
    }
};
PHP_EOF

mkdir -p "$(dirname "database/migrations/2024_01_01_000004_create_properties_table.php")"
cat > database/migrations/2024_01_01_000004_create_properties_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Accommodation listings submitted by landlords.
     * Covers: search/filter by price, room type, distance, availability;
     * admin verification workflow; suspicious-listing suspension.
     */
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();

            $table->string('title');
            $table->text('description')->nullable();
            $table->string('address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Pricing
            $table->decimal('price', 12, 2);
            $table->enum('price_period', ['month', 'semester', 'year'])->default('month');

            // Room details
            $table->enum('room_type', ['single', 'double', 'triple', 'quadruple', 'self_contained', 'shared'])->default('single');
            $table->unsignedInteger('number_of_rooms')->default(1);
            $table->unsignedInteger('beds_per_room')->default(1);
            $table->unsignedInteger('total_capacity')->default(1);
            $table->unsignedInteger('available_slots')->default(1);

            // Distance can be pre-computed from lat/lng vs institution, cached here for fast filtering
            $table->decimal('distance_from_campus_km', 6, 2)->nullable();

            // Moderation / lifecycle
            $table->enum('status', ['draft', 'pending', 'verified', 'rejected', 'suspended'])->default('pending');
            $table->boolean('is_available')->default(true);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->unsignedInteger('views_count')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_available']);
            $table->index(['price', 'room_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
PHP_EOF

mkdir -p "$(dirname "database/migrations/2024_01_01_000005_create_property_images_table.php")"
cat > database/migrations/2024_01_01_000005_create_property_images_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('path');
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_images');
    }
};
PHP_EOF

mkdir -p "$(dirname "database/migrations/2024_01_01_000006_create_facilities_table.php")"
cat > database/migrations/2024_01_01_000006_create_facilities_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lookup table of facilities students filter by, e.g. WiFi, water,
     * electricity, security guard, parking, furnished, kitchen.
     */
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('icon')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facilities');
    }
};
PHP_EOF

mkdir -p "$(dirname "database/migrations/2024_01_01_000007_create_facility_property_table.php")"
cat > database/migrations/2024_01_01_000007_create_facility_property_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_property', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete();
            $table->unique(['property_id', 'facility_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_property');
    }
};
PHP_EOF

mkdir -p "$(dirname "database/migrations/2024_01_01_000008_create_favorites_table.php")"
cat > database/migrations/2024_01_01_000008_create_favorites_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'property_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
PHP_EOF

mkdir -p "$(dirname "database/migrations/2024_01_01_000009_create_accommodation_requests_table.php")"
cat > database/migrations/2024_01_01_000009_create_accommodation_requests_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A student's inquiry/booking request for a property, and the
     * landlord's response. This is the "send request" <-> "receive
     * request / respond" link between the two sides.
     */
    public function up(): void
    {
        Schema::create('accommodation_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->text('message')->nullable();
            $table->enum('status', ['pending', 'accepted', 'rejected', 'cancelled'])->default('pending');
            $table->text('landlord_response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accommodation_requests');
    }
};
PHP_EOF

mkdir -p "$(dirname "database/migrations/2024_01_01_000010_create_reviews_table.php")"
cat > database/migrations/2024_01_01_000010_create_reviews_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1-5, validated in the model/request
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'property_id']); // one review per student per property
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
PHP_EOF

mkdir -p "$(dirname "database/migrations/2024_01_01_000011_create_reports_table.php")"
cat > database/migrations/2024_01_01_000011_create_reports_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Polymorphic reports so a report can target either a property
     * (suspicious listing) or a user (suspicious landlord/student).
     * Backs the Admin "handle reports / remove suspicious listings".
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->string('reportable_type'); // App\Models\Property or App\Models\User
            $table->unsignedBigInteger('reportable_id');
            $table->text('reason');
            $table->enum('status', ['open', 'reviewing', 'resolved', 'dismissed'])->default('open');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index(['reportable_type', 'reportable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
PHP_EOF

mkdir -p "$(dirname "database/migrations/2024_01_01_000012_create_activity_logs_table.php")"
cat > database/migrations/2024_01_01_000012_create_activity_logs_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simple audit trail: who did what, and to which record, so
     * admins can monitor platform activity (logins, listing edits,
     * verifications, deletions, etc).
     */
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action'); // e.g. "verified_property", "deleted_listing", "login"
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
PHP_EOF

mkdir -p "$(dirname "app/Models/Institution.php")"
cat > app/Models/Institution.php << 'PHP_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institution extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'address', 'latitude', 'longitude'];

    public function students(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }
}
PHP_EOF

mkdir -p "$(dirname "app/Models/LandlordProfile.php")"
cat > app/Models/LandlordProfile.php << 'PHP_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandlordProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'business_name', 'national_id_number', 'id_document_path',
        'verification_status', 'verified_by', 'verified_at', 'rejection_reason',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }
}
PHP_EOF

mkdir -p "$(dirname "app/Models/Property.php")"
cat > app/Models/Property.php << 'PHP_EOF'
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
PHP_EOF

mkdir -p "$(dirname "app/Models/PropertyImage.php")"
cat > app/Models/PropertyImage.php << 'PHP_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyImage extends Model
{
    use HasFactory;

    protected $fillable = ['property_id', 'path', 'is_primary', 'sort_order'];

    protected $casts = ['is_primary' => 'boolean'];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
PHP_EOF

mkdir -p "$(dirname "app/Models/Facility.php")"
cat > app/Models/Facility.php << 'PHP_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Facility extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'icon'];

    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'facility_property');
    }
}
PHP_EOF

mkdir -p "$(dirname "app/Models/Favorite.php")"
cat > app/Models/Favorite.php << 'PHP_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Favorite extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'property_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
PHP_EOF

mkdir -p "$(dirname "app/Models/AccommodationRequest.php")"
cat > app/Models/AccommodationRequest.php << 'PHP_EOF'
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
PHP_EOF

mkdir -p "$(dirname "app/Models/Review.php")"
cat > app/Models/Review.php << 'PHP_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'property_id', 'rating', 'comment'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
PHP_EOF

mkdir -p "$(dirname "app/Models/Report.php")"
cat > app/Models/Report.php << 'PHP_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'reporter_id', 'reportable_type', 'reportable_id',
        'reason', 'status', 'handled_by', 'admin_notes',
    ];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }
}
PHP_EOF

mkdir -p "$(dirname "app/Models/ActivityLog.php")"
cat > app/Models/ActivityLog.php << 'PHP_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'meta', 'created_at'];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(?int $userId, string $action, ?Model $subject = null, array $meta = []): self
    {
        return static::create([
            'user_id' => $userId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }
}
PHP_EOF

mkdir -p "$(dirname "database/seeders/FacilitySeeder.php")"
cat > database/seeders/FacilitySeeder.php << 'PHP_EOF'
<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $facilities = [
            ['name' => 'WiFi / Internet', 'icon' => 'ti-wifi'],
            ['name' => 'Running water', 'icon' => 'ti-droplet'],
            ['name' => '24hr Electricity', 'icon' => 'ti-bolt'],
            ['name' => 'Security guard', 'icon' => 'ti-shield'],
            ['name' => 'Furnished room', 'icon' => 'ti-sofa'],
            ['name' => 'Private bathroom', 'icon' => 'ti-bath'],
            ['name' => 'Shared kitchen', 'icon' => 'ti-tools-kitchen'],
            ['name' => 'Parking space', 'icon' => 'ti-car'],
            ['name' => 'Study room', 'icon' => 'ti-book'],
            ['name' => 'Fenced compound', 'icon' => 'ti-fence'],
        ];

        foreach ($facilities as $facility) {
            Facility::firstOrCreate(['name' => $facility['name']], $facility);
        }
    }
}
PHP_EOF

mkdir -p "$(dirname "database/seeders/InstitutionSeeder.php")"
cat > database/seeders/InstitutionSeeder.php << 'PHP_EOF'
<?php

namespace Database\Seeders;

use App\Models\Institution;
use Illuminate\Database\Seeder;

class InstitutionSeeder extends Seeder
{
    public function run(): void
    {
        $institutions = [
            ['name' => 'University of Dar es Salaam (UDSM)', 'address' => 'Mlimani, Dar es Salaam', 'latitude' => -6.7735, 'longitude' => 39.2088],
            ['name' => 'Ardhi University (ARU)', 'address' => 'Observation Hill, Dar es Salaam', 'latitude' => -6.7773, 'longitude' => 39.2103],
            ['name' => 'Muhimbili University of Health and Allied Sciences (MUHAS)', 'address' => 'Upanga, Dar es Salaam', 'latitude' => -6.8078, 'longitude' => 39.2775],
            ['name' => 'Dar es Salaam Institute of Technology (DIT)', 'address' => 'Chang\'ombe, Dar es Salaam', 'latitude' => -6.8481, 'longitude' => 39.2731],
            ['name' => 'State University of Zanzibar (SUZA)', 'address' => 'Tunguu, Zanzibar', 'latitude' => -6.1859, 'longitude' => 39.2436],
        ];

        foreach ($institutions as $institution) {
            Institution::firstOrCreate(['name' => $institution['name']], $institution);
        }
    }
}
PHP_EOF
mkdir -p "$(dirname "database/migrations/2024_01_01_000002_add_profile_fields_to_users_table.php")"
cat > database/migrations/2024_01_01_000002_add_profile_fields_to_users_table.php << 'PHP_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Laravel already created a basic `users` table for us (name, email,
     * password). Instead of re-creating it, we ADD the extra columns our
     * platform needs: phone, gender, role, institution, avatar, status.
     * This is the normal way to evolve an existing table over time.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->after('phone');
            $table->enum('role', ['student', 'landlord', 'admin'])->default('student')->after('gender');
            $table->foreignId('institution_id')->nullable()->after('role')
                ->constrained('institutions')->nullOnDelete();
            $table->string('avatar_path')->nullable()->after('institution_id');
            $table->boolean('is_verified')->default(false)->after('avatar_path');
            $table->enum('status', ['active', 'suspended'])->default('active')->after('is_verified');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
            $table->dropColumn(['phone', 'gender', 'role', 'avatar_path', 'is_verified', 'status']);
        });
    }
};
PHP_EOF

mkdir -p "$(dirname "app/Models/User.php")"
cat > app/Models/User.php << 'PHP_EOF'
<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'gender',
        'role', 'institution_id', 'avatar_path', 'is_verified', 'status',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_verified' => 'boolean',
    ];

    // ── Relationships ─────────────────────────────────────────

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function landlordProfile(): HasOne
    {
        return $this->hasOne(LandlordProfile::class);
    }

    /** Properties owned by this user, when role = landlord */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'landlord_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function favoriteProperties()
    {
        return $this->belongsToMany(Property::class, 'favorites')->withTimestamps();
    }

    /** Requests sent by this user, when role = student */
    public function accommodationRequests(): HasMany
    {
        return $this->hasMany(AccommodationRequest::class, 'student_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function reportsFiled(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    // ── Role helpers ──────────────────────────────────────────

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isLandlord(): bool
    {
        return $this->role === 'landlord';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
PHP_EOF

mkdir -p "$(dirname "database/seeders/DatabaseSeeder.php")"
cat > database/seeders/DatabaseSeeder.php << 'PHP_EOF'
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            InstitutionSeeder::class,
            FacilitySeeder::class,
        ]);

        // Default admin account so the Admin panel is reachable immediately.
        User::firstOrCreate(
            ['email' => 'admin@rentalhub.test'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_verified' => true,
                'status' => 'active',
            ]
        );
    }
}
PHP_EOF

echo ">>> Faili zote zimeundwa. Sasa endesha: php artisan migrate && php artisan db:seed"
