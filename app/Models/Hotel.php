<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Model;

class Hotel extends Model
{
    protected $table = 'hotel';
    protected $primaryKey = 'id_hotel';
    protected $appends = ['profile_icon'];
    protected $fillable = [
        'id_hotel', 'id_hotel_business', 'id_hotel_category', 'type_hotel', 'property_name', 'profile_icon',
        'description', 'star_rating', 'contact_name', 'phone', 'alternative_phone', 'multiple_hotel', 'street_address',
        'street_address2', 'country', 'city', 'postcode', 'viewed', 'draft', 'status', 'soft_delete'
    ];

    public function HotelLayout()
    {
        return $this->hasMany('App\Models\HotelLayout', 'id_hotel', 'id_hotel');
    }
    public function HotelFacilities()
    {
        return $this->hasOne('App\Models\HotelFacilities', 'id_hotel', 'id_hotel');
    }
    public function HotelCategory()
    {
        return $this->hasOne('App\Models\HotelCategory', 'id_hotel_category', 'id_hotel_category');
    }
    public function HotelPhoto()
    {
        return $this->hasMany('App\Models\HotelPhoto', 'id_hotel', 'id_hotel')->where('soft_delete', 0);
    }
    public function HotelAmenities()
    {
        return $this->hasMany('App\Models\HotelAmenities', 'id_hotel', 'id_hotel');
    }
    public function HotelBooking()
    {
        return $this->hasMany('App\Models\HotelBooking', 'id_hotel', 'id_hotel');
    }
    public function HotelBusiness()
    {
        return $this->hasOne('App\Models\HotelBusiness', 'id_hotel_business', 'id_hotel_business');
    }

    public function Reviews()
    {
        return $this->hasManyThrough(
            HotelReview::class,
            HotelBooking::class,
            'id_hotel',
            'id_hotel_booking',
            'id_hotel',
            'id_hotel_booking'
        );
    }

    protected function ProfileIcon(): Attribute
{
    return Attribute::make(
        get: function ($value) {
            if (!$value) return "https://picsum.photos/400/300?random=1";

            if (Storage::disk('public')->exists($value)) {
                return Storage::disk('public')->url($value);
            }

            return "https://picsum.photos/seed/" . $this->id_hotel . "/400/300";
        },
    );
}
}
