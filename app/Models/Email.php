<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Email extends Model
{
    use HasFactory;

    protected $table = 'email';
    protected $primaryKey = 'id_email';
    protected $fillable = [
        'id_email', 'firstname', 'lastname', 'email_address', 'subject', 'email_body', 'status', 'email_type',
        'soft_delete'
    ];

    public function Photos()
    {
        return $this->hasMany(EmailPhotos::class, 'id_email', 'id_email');
    }

    public function EmailReply()
    {
        return $this->hasMany(EmailReply::class, 'id_email', 'id_email');
    }
}
