<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Upload extends Model
{
    // Added 'file_hash' to the fillable properties for the duplicate check feature
    protected $fillable = ['file_name', 'status', 'file_path', 'file_hash'];
}