<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class EmailPhotos extends Model
{
    use HasFactory;

    protected $table = 'email_photos';
    protected $primaryKey = 'id_email_photos';
    protected $fillable = [
        'id_email_photos', 'id_email', 'photo', 'soft_delete'
    ];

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
