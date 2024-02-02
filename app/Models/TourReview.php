<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TourReview extends Model
{
    use HasFactory;
    protected $table = 'tour_review';
    protected $primaryKey = 'id_tour_review';
    protected $fillable = [
        'id_tour_review', 'id_customer', 'id_tour_booking', 'star', 'description', 'soft_delete'
    ];

    public function Customer()
    {
        return $this->hasOne('App\Models\Customer','id_customer','id_customer')->select([
            'id_customer','email','phone'
        ]);
    }
}
