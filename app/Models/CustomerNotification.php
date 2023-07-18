<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerNotification extends Model
{
    protected $table = 'customer_notification';
    protected $primaryKey = 'id_customer_notification';
    protected $fillable = ['id_customer_notification','id_customer','pad_deal','pad_reward','pad_refer','pad_search',
        'pad_direct','pas_business','pas_feedback','pas_product','pas_mission','gt_transport','gt_taxi','gt_cars',
        'res_email','res_upcoming','res_review','res_offer','res_booking','soft_delete'];
}
