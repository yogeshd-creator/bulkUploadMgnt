<?php
namespace App\Services;


use App\Models\Upload;
use App\Models\Image;


class ImageVariantService
{
    protected $variants = [256, 512, 1024];

    public function createFromUpload(Upload $upload, string $assembledPath)
    {
        // Create image record first (no variants yet)
        $image = Image::create([
        'upload_uuid' => $upload->uuid,
        'original_path' => $assembledPath,
        'variants' => []
        ]);

        // Dispatch queued job to generate variants
        \App\Jobs\ProcessImageVariants::dispatch($image->id, $this->variants);

        return $image;
    }
}