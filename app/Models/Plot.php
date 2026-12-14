<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Plot extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'project_id',
        'block_id',
        'governorate_id',
        'region_id',
        'category',
        'building_type',
        'images',
        'status',
        'geometry',
        'plot_number',
        'usage_type',
        'direction',
        'declared_area',
        'calculated_area',
        'price',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'declared_area' => 'decimal:2',
        'calculated_area' => 'decimal:2',
        'images' => 'array',
    ];

    // Status Enums
    public const STATUS_DRAFT = 'draft';
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_PENDING = 'pending';
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_SOLD = 'sold';
    public const STATUS_ARCHIVED = 'archived';
    public const STATUS_CANCELLED = 'cancelled';

    protected static function booted()
    {
        static::saving(function (Plot $plot) {
            if ($plot->isDirty('geometry') && $plot->geometry) {
                // 1. Spatial Topology Check (Prevent Self-Intersection & Malformed Geometry)
                $validity = DB::selectOne(
                    "SELECT ST_IsValid(ST_GeomFromText(?, 4326)) as is_valid, 
                            ST_IsValidReason(ST_GeomFromText(?, 4326)) as reason",
                    [$plot->geometry, $plot->geometry]
                );

                if (!$validity->is_valid) {
                    throw new \InvalidArgumentException("Invalid geometry topology: " . $validity->reason);
                }

                // 2. Prevent Overlapping plots in the same project using ST_Intersects & ST_Overlaps
                $overlapExists = DB::selectOne(
                    "SELECT EXISTS (
                        SELECT 1 FROM plots 
                        WHERE project_id = ? 
                          AND id != ? 
                          AND ST_Intersects(geometry, ST_GeomFromText(?, 4326))
                          AND ST_Area(ST_Intersection(geometry, ST_GeomFromText(?, 4326))) > 0.0001
                    ) as overlaps",
                    [$plot->project_id, $plot->id ?? 0, $plot->geometry, $plot->geometry]
                );

                if ($overlapExists->overlaps) {
                    throw new \InvalidArgumentException("The polygon overlaps with an existing plot in this project.");
                }

                // 3. Automatic accurate area calculation (EPSG:3857 / Web Mercator)
                $areaCalc = DB::selectOne(
                    "SELECT ST_Area(ST_Transform(ST_GeomFromText(?, 4326), 3857)) as area",
                    [$plot->geometry]
                );
                
                $plot->calculated_area = $areaCalc->area;

                // User requested manual area input without strict validation
                // If they leave it blank, we will still fallback to the calculated area
                if (!$plot->declared_area || $plot->declared_area <= 0) {
                    $plot->declared_area = $plot->calculated_area;
                }
                
                // Finally, convert the WKT string into a raw DB expression for actual insertion/update
                $plot->geometry = DB::raw("ST_GeomFromText('{$plot->geometry}', 4326)");
            }
        });
    }

    /**
     * Bounding Box Query for Viewport Lazy Loading (Highly Optimized)
     */
    public function scopeWithinBoundingBox($query, float $minLon, float $minLat, float $maxLon, float $maxLat)
    {
        return $query->whereRaw(
            "ST_Intersects(geometry, ST_MakeEnvelope(?, ?, ?, ?, 4326))",
            [$minLon, $minLat, $maxLon, $maxLat]
        );
    }

    /**
     * Select geometry directly as GeoJSON
     */
    public function scopeWithGeoJson($query)
    {
        return $query->addSelect([
            'plots.*',
            'geometry_geojson' => DB::raw('ST_AsGeoJSON(geometry) as geometry_geojson')
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(PlotReservation::class);
    }

    /*
    |--------------------------------------------------------------------------
    | State Machine Helpers
    |--------------------------------------------------------------------------
    */

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    public function isReserved(): bool
    {
        return $this->status === self::STATUS_RESERVED;
    }

    public function isSold(): bool
    {
        return $this->status === self::STATUS_SOLD;
    }
}
