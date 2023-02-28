<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelBookingInvoice extends Model
{
    protected $table = 'hotel_booking_invoice';
    protected $primaryKey = 'id_hotel_booking_invoice';
    protected $fillable = ['id_hotel_booking_invoice','id_hotel_booking','id_customer','invoice_code','soft_delete'];
}
