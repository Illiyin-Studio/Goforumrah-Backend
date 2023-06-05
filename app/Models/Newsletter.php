<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Newsletter extends Model
{
    // use HasFactory;
    protected $table = 'newsletter';
    protected $primaryKey = 'id_newsletter';
    protected $fillable = ['id_newsletter','id_blog','broadcasted','soft_delete'];
}
