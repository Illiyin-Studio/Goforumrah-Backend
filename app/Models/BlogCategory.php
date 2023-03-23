<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlogCategory extends Model
{
    protected $table = 'blog_category';
    protected $primaryKey = 'id_blog_category';
    protected $fillable = ['id_blog_category','name','soft_delete'];
}
