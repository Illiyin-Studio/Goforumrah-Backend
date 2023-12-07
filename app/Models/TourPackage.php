<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TourPackage extends Model
{
    use HasFactory;

    protected $table = 'tour_package';
    protected $primaryKey = 'id_tour_package';
    protected $fillable = ['id_tour_package', 'package_name', 'address', 'city', 'description', 'soft_delete'];

    public function tourPhotos()
    {
        return $this->hasMany(TourPackagePhotos::class, 'id_tour_package');
    }

    public function reviews()
    {
        return $this->hasManyThrough(
            TourReview::class,
            TourBooking::class,
            'id_tour_package',
            'id_tour_booking',
            'id_tour_package',
            'id_tour_booking'
        );
    }
}
