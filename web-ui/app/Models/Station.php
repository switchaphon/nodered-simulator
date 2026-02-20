<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Station extends Model
{
    use HasFactory;
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'stations';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'station_id',
        'station_code',
        'station_name',
        'config_json',
        'is_enabled',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'config_json' => 'array',
        'is_enabled' => 'boolean',
    ];

    /**
     * Get the devices for this station.
     */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class, 'station_id');
    }

    /**
     * Get the full configuration array.
     *
     * @return array
     */
    public function getConfigAttribute(): array
    {
        $config = array_merge([
            'station_id' => $this->station_id,
            'station_code' => $this->station_code,
            'station_name' => $this->station_name,
        ], $this->config_json);

        // Include devices relationship if loaded
        if ($this->relationLoaded('devices')) {
            $config['devices'] = $this->devices->map(function ($device) {
                return $device->config;
            })->toArray();
        }

        return $config;
    }
}
