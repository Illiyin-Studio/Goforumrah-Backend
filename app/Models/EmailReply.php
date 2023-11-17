<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailReply extends Model
{
    use HasFactory;

    protected $table = 'email_reply';
    protected $primaryKey = 'id_email_reply';
    protected $fillable = [
        'id_email_reply', 'id_email', 'id_admin', 'email_body', 'soft_delete'
    ];
}
