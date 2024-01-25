<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class FeaturedCity extends Model
{
    // use HasFactory;
    protected $table = 'featured_city';
    protected $primaryKey = 'id_featured_city';
    protected $fillable = ['id_featured_city','city','icon','soft_delete'];

    protected function Icon(): Attribute
    {
        if(property_exists((object)$this->attributes, 'icon')){
            if($this->attributes['icon'] && !(\str_contains($this->attributes['icon'], 'https') || \str_contains($this->attributes['icon'], 'http'))){
                return Attribute::make(
                    get: fn ($value) => Storage::disk('public')->url($this->attributes['icon']),
                );
            }else return Attribute::make(
                get: fn ($value) => $this->attributes['icon'],
            );
        }else return Attribute::make(
            get: fn ($value) => null,
        );
    }
}
