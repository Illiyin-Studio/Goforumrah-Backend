<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBusinessPoliciesCompany extends Model
{
    protected $table = 'car_business_policies_company';
    protected $primaryKey = 'id_policies_company';
    protected $fillable = ['id_policies_company','id_car_business','file','soft_delete'];
}