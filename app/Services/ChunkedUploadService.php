<?php
namespace App\Services;

use App\Models\Upload;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class ChunkedUploadService
{
    public function init(string $filename, int $totalChunks, string $checksum = null): Upload
    {
        $uuid = Str::uuid()->toString();
        $upload = Upload::create([
        'uuid' => $uuid,
        'filename' => $filename,
        'status' => 'initiated',
        'checksum' => $checksum,
        'meta' => ['total_chunks' => $totalChunks]
        ]);

        // ensure directory
        Storage::makeDirectory("uploads/{$uuid}/chunks");

        return $upload;
    }

    public function storeChunk(string $uuid, int $index, $streamOrFile)
    {
        $path = "uploads/{$uuid}/chunks/{$index}";
        // Use put for idempotence — overwrite if exists
        Storage::put($path, $streamOrFile);
        return $path;
    }


    public function assemble(string $uuid)
    {
        $upload = Upload::findOrFail($uuid);
        $upload->status = 'assembling';
        $upload->save();


        $chunks = Storage::files("uploads/{$uuid}/chunks");
        // ensure sorted by index
        usort($chunks, function($a, $b){
        $ai = (int)basename($a);
        $bi = (int)basename($b);
        return $ai - $bi;
        });


        $assembledPath = "uploads/{$uuid}/assembled/" . $upload->filename;
        Storage::ensureDirectoryExists("uploads/{$uuid}/assembled");
        $handle = fopen(storage_path('app/' . $assembledPath), 'wb');
        foreach ($chunks as $chunkPath) {
        $chunkStream = Storage::readStream($chunkPath);
        stream_copy_to_stream($chunkStream, $handle);
        if (is_resource($chunkStream)) fclose($chunkStream);
        }
        fclose($handle);

        $bytes = Storage::size($assembledPath);
        $upload->bytes = $bytes;
        $upload->save();

        return $assembledPath;
    }

    public function verifyChecksum(string $uuid, string $expected)
    {
        $upload = Upload::findOrFail($uuid);
        $assembledPath = "uploads/{$uuid}/assembled/" . $upload->filename;
        $full = storage_path('app/' . $assembledPath);
        $hash = hash_file('sha256', $full);
        return hash_equals($expected, $hash);
    }
}