<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PriceCalculation extends Model
{
    use HasFactory;
    protected $table = 'price_calculation';
    protected $primaryKey = 'id_price_calculation';
    protected $fillable = [
        'id_price_calculation', 'wholesale_cost', 'commission_rate', 'processing_fee_rate', 'sales_marketing_cost_rate', 'profit_margin_rate', 'selling_rate_discount', 'soft_delete'
    ];
}
