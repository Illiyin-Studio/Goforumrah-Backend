<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Model;

class CarBusinessFleetPhoto extends Model
{
    protected $table = 'car_business_fleet_photo';
    protected $primaryKey = 'id_fleet_photo';
    protected $fillable = ['id_fleet_photo', 'id_car_business_fleet', 'photo', 'soft_delete'];

    protected function Photo(): Attribute
    {
        if (property_exists((object) $this->attributes, 'photo')) {
            if ($this->attributes['photo'] && strpos($this->attributes['photo'], 'https') !== false) {
                return Attribute::make(
                    get: fn ($value) => $this->attributes['photo'],
                );
            } elseif ($this->attributes['photo']) {
                return Attribute::make(
                    get: fn ($value) => Storage::disk('public')->url($this->attributes['photo']),
                );
            } else {
                return Attribute::make(
                    get: fn ($value) => null,
                );
            }
        } else {
            return Attribute::make(
                get: fn ($value) => null,
            );
        }
    }
}
