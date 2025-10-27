<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Device extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'devices';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'station_id',
        'device_template_id',
        'device_id',
        'commu_id',
        'device_name',
        'is_offline',
        'overrides_json',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_offline' => 'boolean',
        'overrides_json' => 'array',
    ];

    /**
     * Get the station that owns the device.
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id');
    }

    /**
     * Get the device template that this device uses.
     */
    public function deviceTemplate(): BelongsTo
    {
        return $this->belongsTo(DeviceTemplate::class, 'device_template_id');
    }

    /**
     * Get the full configuration array for this device.
     * Merges template configuration with device overrides.
     *
     * @return array
     */
    public function getConfigAttribute(): array
    {
        $config = [
            'template' => $this->deviceTemplate->template_id,
            'id' => $this->device_id,
            'commu_id' => $this->commu_id,
        ];

        // Add overrides if they exist
        if (!empty($this->overrides_json)) {
            $config = array_merge($config, $this->overrides_json);
        }

        // Add offline status if true
        if ($this->is_offline) {
            $config['offline'] = true;
        }

        return $config;
    }

    /**
     * Get offline sensors list from overrides.
     *
     * @return array
     */
    public function getOfflineSensorsAttribute(): array
    {
        return $this->overrides_json['offline_sensors'] ?? [];
    }

    /**
     * Get sensor overrides from overrides_json.
     *
     * @return array|null
     */
    public function getOverrideSensorsAttribute(): ?array
    {
        return $this->overrides_json['override_sensors'] ?? null;
    }

    /**
     * Get bias factor from overrides.
     *
     * @return float|null
     */
    public function getBiasFactorAttribute(): ?float
    {
        return $this->overrides_json['bias_factor'] ?? null;
    }
}
