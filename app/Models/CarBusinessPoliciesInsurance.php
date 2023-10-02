<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBusinessPoliciesInsurance extends Model
{
    protected $table = 'car_business_policies_insurance';
    protected $primaryKey = 'id_policies_insurance';
    protected $fillable = ['id_policies_insurance','id_car_business','file','soft_delete'];
}