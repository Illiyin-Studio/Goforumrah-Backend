<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class CustomerPersonal extends Model
{
    protected $table = 'customer_personal';
    protected $primaryKey = 'id_customer_personal';
    protected $fillable = [
        'id_customer_personal', 'id_customer', 'title', 'fullname', 'email', 'email_status', 'phone',
        'profile_photo', 'nationality', 'birth', 'country', 'gender', 'address', 'city', 'postcode', 'soft_delete'
    ];

    protected function ProfilePhoto(): Attribute
    {
        if (property_exists((object)$this->attributes, 'profile_photo')) {
            if ($this->attributes['profile_photo']) {
                return Attribute::make(
                    get: fn ($value) => Storage::disk('public')->url($this->attributes['profile_photo']),
                );
            } else return Attribute::make(
                get: fn ($value) => null,
            );
        } else return Attribute::make(
            get: fn ($value) => null,
        );
    }
}
