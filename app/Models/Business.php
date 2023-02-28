<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $table = 'business';
    protected $primaryKey = 'id_business';
    protected $fillable = ['id_business','firstname','lastname','email','username','phone','password',
        'status','email_code','phone_code','forgot_password','soft_delete'];
}
