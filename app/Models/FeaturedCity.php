<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeaturedCity extends Model
{
    // use HasFactory;
    protected $table = 'featured_city';
    protected $primaryKey = 'id_featured_city';
    protected $fillable = ['id_featured_city','city','icon','soft_delete'];
}
