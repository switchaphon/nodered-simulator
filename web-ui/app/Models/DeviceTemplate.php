<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeviceTemplate extends Model
{
    use HasFactory;
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'device_templates';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'template_id',
        'template_name',
        'measurement',
        'type',
        'config_json',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'config_json' => 'array',
    ];

    /**
     * Get the devices that use this template.
     */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class, 'device_template_id');
    }

    /**
     * Get the full configuration array.
     *
     * @return array
     */
    public function getConfigAttribute(): array
    {
        return array_merge([
            'template_id' => $this->template_id,
            'template_name' => $this->template_name,
        ], $this->config_json);
    }
}
