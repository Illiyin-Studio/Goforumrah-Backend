<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobDescriptionsModel extends Model
{
    use HasFactory;
    protected $table = 'job_descriptions';
    protected $primaryKey = 'id_description';
    protected $fillable = ['id_description', 'title', 'description', 'column', 'id_job', 'soft_delete'];
}
