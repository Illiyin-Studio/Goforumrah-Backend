<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBusinessPoliciesIndividual extends Model
{
    protected $table = 'car_business_policies_individual';
    protected $primaryKey = 'id_policies_individual';
    protected $fillable = ['id_policies_individual','id_car_business','file','soft_delete'];
}