<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TourPackagePlan extends Model
{
    use HasFactory;
    protected $table = 'tour_package_plan';
    protected $primaryKey = 'id_tour_plan';
    protected $fillable = ['id_tour_plan', 'id_tour_package', 'type_plan', 'plan_name', 'price', 'total_day', 'soft_delete'];

    public function PlanLocation()
    {
        return $this->hasMany(TourPackagePlanLocation::class, 'id_tour_plan', 'id_tour_plan');
    }
}
