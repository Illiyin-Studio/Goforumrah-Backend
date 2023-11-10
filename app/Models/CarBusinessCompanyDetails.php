<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;


class CarBusinessCompanyDetails extends Model
{
    protected $table = 'car_business_company_details';
    protected $primaryKey = 'id_car_business_company_details';
    protected $fillable = [
        'id_car_business_company_details', 'id_car_business', 'company_name', 'profile_icon', 'trading_as', 'country',
        'currency', 'language', 'vat_number', 'registration_number', 'soft_delete'
    ];

    protected function ProfileIcon(): Attribute
    {
        if (property_exists((object)$this->attributes, 'profile_icon')) {
            if ($this->attributes['profile_icon']) {
                return Attribute::make(
                    get: fn ($value) => Storage::disk('public')->url($this->attributes['profile_icon']),
                );
            } else return Attribute::make(
                get: fn ($value) => null,
            );
        } else return Attribute::make(
            get: fn ($value) => null,
        );
    }
}
