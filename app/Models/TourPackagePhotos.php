<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Model;

class TourPackagePhotos extends Model
{
    use HasFactory;
    protected $table = 'tour_package_photos';
    protected $primaryKey = 'id_tour_photos';
    protected $fillable = ['id_tour_photo', 'id_tour_package', 'photo', 'soft_delete'];

    protected function Photo(): Attribute
    {
        if (property_exists((object)$this->attributes, 'photo')) {
            if ($this->attributes['photo']) {
                return Attribute::make(
                    get: fn ($value) => Storage::disk('public')->url($this->attributes['photo']),
                );
            } else return Attribute::make(
                get: fn ($value) => null,
            );
        } else return Attribute::make(
            get: fn ($value) => null,
        );
    }
}
