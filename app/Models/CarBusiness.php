<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class CarBusiness extends Model
{
    protected $table = 'car_business';
    protected $primaryKey = 'id_car_business';
    protected $fillable = [
        'id_car_business', 'firstname', 'lastname', 'email', 'phone', 'password', 'status',
        'profile_photo', 'new_reservation', 'completeness_status', 'email_code', 'phone_code',
        'forgot_password', 'soft_delete'
    ];

    public function CompanyDetail()
    {
        return $this->belongsTo('App\Models\CarBusinessCompanyDetails', 'id_car_business', 'id_car_business');
    }
    public function CarFleet()
    {
        return $this->hasMany('App\Models\CarBusinessFleet', 'id_car_business', 'id_car_business');
    }
    public function CarLocation()
    {
        return $this->belongsTo('App\Models\CarBusinessLocation', 'id_car_business', 'id_car_business');
    }

    protected function ProfilePhoto(): Attribute
    {
        if (property_exists((object) $this->attributes, 'profile_photo')) {
            if ($this->attributes['profile_photo'] && strpos($this->attributes['profile_photo'], 'https') !== false) {
                return Attribute::make(
                    get: fn ($value) => $this->attributes['profile_photo'],
                );
            } elseif ($this->attributes['profile_photo']) {
                return Attribute::make(
                    get: fn ($value) => Storage::disk('public')->url($this->attributes['profile_photo']),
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
