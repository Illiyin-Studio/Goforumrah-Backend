<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Model;

class HotelLayoutPhoto extends Model
{
    protected $table = 'hotel_layout_photo';
    protected $primaryKey = 'id_hotel_layout_photo';
    protected $fillable = ['id_hotel_layout_photo','id_hotel_layout','photo','soft_delete'];

    protected function Photo(): Attribute
    {
        if(property_exists((object)$this->attributes, 'photo')){
            if($this->attributes['photo']){
                return Attribute::make(
                    get: fn ($value) => Storage::disk('public')->url($this->attributes['photo']),
                );
            }else return Attribute::make(
                get: fn ($value) => null,
            );
        }else return Attribute::make(
            get: fn ($value) => null,
        );
    }
}
