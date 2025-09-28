<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Upload extends Model
{
    use HasFactory;

    protected $fillable = [
        'upload_hash',
        'filename',
        'status',
        'checksum',
        'size',
        'mimetype',
    ];

    /**
     * Images linked to this upload
     */
    public function images()
    {
        return $this->hasMany(Image::class);
    }
}
