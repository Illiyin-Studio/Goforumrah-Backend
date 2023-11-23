<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TourPackageInformation extends Model
{
    use HasFactory;

    protected $table = 'tour_package_information';
    protected $primaryKey = 'id_tour_information';
    protected $fillable = ['id_tour_information', 'id_tour_package', 'title', 'description',  'soft_delete'];
}
