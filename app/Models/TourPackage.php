<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TourPackage extends Model
{
    use HasFactory;

    protected $table = 'tour_package';
    protected $primaryKey = 'id_tour_package';
    protected $fillable = ['id_tour_package', 'package_name', 'address', 'description', 'soft_delete'];

    public function tourPhotos()
    {
        return $this->hasMany(TourPackagePhotos::class, 'id_tour_package');
    }

    public function Price()
    {
        return $this->hasMany(TourPackagePlan::class, 'id_tour_package');
    }
}
