<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBusinessPoliciesDetails extends Model
{
    protected $table = 'car_business_policies_details';
    protected $primaryKey = 'id_policies_detail';
    protected $fillable = ['id_policies_detail','id_car_business','company_name','trading_as','country',
        'language','vat_number','registration_number','soft_delete'];
}