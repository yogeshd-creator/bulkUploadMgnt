<?php

namespace App\Http\Controllers;

use App\Services\ChunkedUploadService;
use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Services\ImageVariantService;
use App\Models\Image;


class UploadController extends Controller
{
    protected $svc;
    protected $imageSvc;


    public function __construct(ChunkedUploadService $svc, ImageVariantService $imageSvc)
    {
        $this->svc = $svc;
        $this->imageSvc = $imageSvc;
    }


    public function init(Request $r)
    {
        $r->validate(['filename' => 'required|string','total_chunks' => 'required|int','checksum' => 'nullable|string']);
        $upload = $this->svc->init($r->filename, $r->total_chunks, $r->checksum);
        return response()->json($upload);
    }


    public function chunk(Request $r, $uuid)
    {
        // chunk_index and file
        $r->validate(['chunk_index' => 'required|int','file' => 'required|file']);
        $file = $r->file('file');
        $index = $r->chunk_index;


        // idempotent store: overwrites
        $this->svc->storeChunk($uuid, $index, fopen($file->getRealPath(), 'rb'));

        return response()->json(['ok' => true, 'index' => $index]);
    }


    public function complete(Request $r, $uuid)
    {
        $r->validate(['checksum' => 'required|string']);
        $upload = Upload::findOrFail($uuid);
        $assembled = $this->svc->assemble($uuid);

        // verify
        if (! $this->svc->verifyChecksum($uuid, $r->checksum)) {
            $upload->status = 'failed';
            $upload->save();
            return response()->json(['ok' => false, 'reason' => 'checksum_mismatch'], 422);
        }

        // create image record and variants
        $image = $this->imageSvc->createFromUpload($upload, $assembled);

        $upload->status = 'completed';
        $upload->save();
        return response()->json(['ok' => true, 'image' => $image]);
    }
}