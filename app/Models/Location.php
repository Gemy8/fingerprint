<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = [
        'company_id',
        'name',
        'latitude',
        'longitude',
        'radius_meters',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meters' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'employee_location')->withTimestamps();
    }

    protected static function booted(): void
    {
        static::deleted(function (Location $location): void {
            // حذف موقع بيشيل صفوفه من employee_location، فأي موظف فضل مقيد
            // بصفر مواقع بيتشال عنه التقييد عشان بصماته ما تروحش للمراجعة.
            app(\App\Services\LocationAssignmentService::class)
                ->releaseEmployeesWithoutLocations((int) $location->company_id);
        });
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Distance in metres between this location and the given point, or null when coordinates are missing. */
    public function distanceFrom(?float $latitude, ?float $longitude): ?float
    {
        if (! $this->hasCoordinates() || $latitude === null || $longitude === null) {
            return null;
        }

        return self::distanceInMeters((float) $this->latitude, (float) $this->longitude, $latitude, $longitude);
    }

    public function covers(?float $latitude, ?float $longitude): bool
    {
        $distance = $this->distanceFrom($latitude, $longitude);

        return $distance !== null && $distance <= max(1, (int) $this->radius_meters);
    }

    /** Haversine distance between two points, in metres. */
    public static function distanceInMeters(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $earthRadius = 6371000.0;
        $latDelta = deg2rad($toLat - $fromLat);
        $lngDelta = deg2rad($toLng - $fromLng);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($lngDelta / 2) ** 2;
        $a = min(1.0, max(0.0, $a));

        return round($earthRadius * 2 * asin(sqrt($a)), 1);
    }

    /**
     * Pull latitude/longitude out of a pasted Google Maps link or a plain "lat, lng" text.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public static function parseCoordinates(?string $text): ?array
    {
        return \App\Support\MapsLink::parse($text);
    }

    public function radiusLabel(): string
    {
        return (int) $this->radius_meters . ' متر';
    }
}
