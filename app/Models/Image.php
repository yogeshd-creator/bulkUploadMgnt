<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Image extends Model
{
    use HasFactory;

    protected $fillable = [
        'upload_id',
        'path',
        'variant',
        'width',
        'height',
        'size',
    ];

    /**
     * The upload this image belongs to
     */
    public function upload()
    {
        return $this->belongsTo(Upload::class);
    }

    /**
     * Products linked to this image
     */
    public function products()
    {
        return $this->belongsToMany(Product::class, 'image_product')
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}
