<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = ['judul', 'isi', 'published_at'];
    protected $casts = ['published_at' => 'datetime'];
}
