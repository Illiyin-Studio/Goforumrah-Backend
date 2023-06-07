<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AirlinePartners extends Model
{
    // use HasFactory;
    protected $table = 'airline_partners';
    protected $primaryKey = 'id_airline_partners';
    protected $fillable = ['id_airline_partners','name_partner','icon','soft_delete'];
}
