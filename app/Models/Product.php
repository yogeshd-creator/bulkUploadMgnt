<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'sku',
        'name',
        'price',
        'primary_image_id',
    ];

    /**
     * Primary image relation
     */
    public function primaryImage()
    {
        return $this->belongsTo(Image::class, 'primary_image_id');
    }

    /**
     * All linked images
     */
    public function images()
    {
        return $this->belongsToMany(Image::class, 'image_product')
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}
