<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Withdraw extends Model
{
    use HasFactory;
    protected $table = 'withdraw';
    protected $primaryKey = 'id_withdraw';
    protected $fillable = [
        'id_withdraw', 'total_value', 'business_type', 'soft_delete', ' status'
    ];
}
