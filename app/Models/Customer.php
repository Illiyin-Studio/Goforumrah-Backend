<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'customer';
    protected $primaryKey = 'id_customer';
    protected $fillable = ['id_customer','social_ids','type_login','type_customer','email','phone','password','status',
        'email_code','phone_code','forgot_password','soft_delete'];
}
