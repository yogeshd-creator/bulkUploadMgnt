<?php
namespace App\Jobs;


use App\Models\Image;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image as InterventionImage;


class ProcessImageVariants implements ShouldQueue
{
use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


protected $imageId;
protected $variants;


    public function __construct(int $imageId, array $variants)
    {
        $this->imageId = $imageId;
        $this->variants = $variants;
    }


    public function handle()
    {
        $image = Image::findOrFail($this->imageId);
        $local = storage_path('app/' . $image->original_path);
        $img = InterventionImage::make($local);


        $variants = [];
        foreach ($this->variants as $size) {
            $copy = $img->resize($size, null, function ($constraint) {
            $constraint->aspectRatio();
            $constraint->upsize();
            });


            $dir = "public/images/{$image->id}";
            Storage::makeDirectory($dir);


            $variantPath = "{$dir}/{$size}.jpg";
            Storage::put($variantPath, (string)$copy->encode('jpg', 85));


            $variants[$size] = 'storage/images/' . $image->id . "/{$size}.jpg";
        }


        $image->variants = $variants;
        $image->save();
    }
}