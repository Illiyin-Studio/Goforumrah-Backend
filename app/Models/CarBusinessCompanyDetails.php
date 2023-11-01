<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBusinessCompanyDetails extends Model
{
    protected $table = 'car_business_company_details';
    protected $primaryKey = 'id_car_business_company_details';
    protected $fillable = [
        'id_car_business_company_details', 'id_car_business', 'company_name', 'trading_as', 'country',
        'currency', 'language', 'vat_number', 'registration_number', 'soft_delete'
    ];
}
