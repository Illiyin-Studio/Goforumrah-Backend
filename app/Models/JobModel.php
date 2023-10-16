<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobModel extends Model
{
    use HasFactory;
    protected $table = 'job';
    protected $primaryKey = 'id_job';
    protected $fillable = ['id_job', 'name', 'location', 'id_job_category', 'soft_delete'];

    public function category()
    {
        return $this->belongsTo(JobCategoriesModel::class, 'id_job_category', 'id_category');
    }

    public function descriptions()
    {
        return $this->hasMany(JobDescriptionsModel::class, 'id_job', 'id_job');
    }
}
