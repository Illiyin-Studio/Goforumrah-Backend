<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerPersonal extends Model
{
    protected $table = 'customer_personal';
    protected $primaryKey = 'id_customer_personal';
    protected $fillable = ['id_customer_personal','id_customer','title','fullname','email','email_status','phone',
        'nationality','birth','country','gender','address','city','postcode','soft_delete'];
}
