<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerPayment extends Model
{
    protected $table = 'customer_payment';
    protected $primaryKey = 'id_customer_payment';
    protected $fillable = ['id_customer_payment','id_customer','card_name','card_number','card_type','expired_date','cvv',
        'soft_delete'];
}
