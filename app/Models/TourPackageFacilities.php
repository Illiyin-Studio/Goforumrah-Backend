<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TourPackageFacilities extends Model
{
    use HasFactory;
    protected $table = 'tour_package_facilities';
    protected $primaryKey = 'id_tour_facility';
    protected $fillable = ['id_tour_facility', 'id_tour_package', 'facility_name', 'include_status', 'soft_delete'];
}
