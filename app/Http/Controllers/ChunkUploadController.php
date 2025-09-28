<?php

namespace App\Http\Controllers;

use App\Jobs\AssembleUploadJob;
use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ChunkUploadController extends Controller
{
    /**
     * Receive a single chunk and store it in temporary folder
     */
    public function receiveChunk(Request $request)
    {
        $hash = $request->input('upload_hash');
        $index = (int) $request->input('chunk_index');
        $total = (int) $request->input('total_chunks');
        $filename = $request->input('filename');

        if (! $request->hasFile('chunk')) {
            return response()->json(['error' => 'no chunk provided'], 422);
        }

        // create or fetch Upload record
        $upload = Upload::firstOrCreate(
            ['upload_hash' => $hash],
            ['filename' => $filename, 'status' => 'pending']
        );

        $tmpDir = storage_path("app/tmp/uploads/{$hash}");
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $chunkFile = $request->file('chunk');
        $chunkFile->move($tmpDir, "chunk_{$index}");

        return response()->json([
            'ok' => true,
            'received_chunk' => $index,
            'total_chunks' => $total,
        ]);
    }

    /**
     * Assemble all chunks, validate checksum, store final file, and dispatch job
     */
    public function complete(Request $request)
    {
        $hash = $request->input('upload_hash');
        $expectedChecksum = $request->input('checksum'); // SHA-256 hex
        $total = (int) $request->input('total_chunks');

        $upload = Upload::where('upload_hash', $hash)->firstOrFail();
        $tmpDir = storage_path("app/tmp/uploads/{$hash}");
        $assembledPath = storage_path("app/tmp/uploads/{$hash}_assembled");

        if (! is_dir($tmpDir)) {
            return response()->json(['error' => 'no_chunks_found'], 422);
        }

        // merge chunks
        $out = fopen($assembledPath, 'wb');
        for ($i = 1; $i <= $total; $i++) {
            $part = "{$tmpDir}/chunk_{$i}";
            if (! file_exists($part)) {
                fclose($out);
                return response()->json(['error' => 'missing_chunk', 'index' => $i], 422);
            }
            $in = fopen($part, 'rb');
            stream_copy_to_stream($in, $out);
            fclose($in);
        }
        fclose($out);

        // verify checksum
        $actual = hash_file('sha256', $assembledPath);
        if ($expectedChecksum && $actual !== $expectedChecksum) {
            $upload->update(['status' => 'failed', 'checksum' => $expectedChecksum]);
            return response()->json([
                'error' => 'checksum_mismatch',
                'expected' => $expectedChecksum,
                'actual' => $actual,
            ], 422);
        }

        // move final file to disk storage
        $finalName = "{$hash}-" . basename($upload->filename);
        $diskPath = "uploads/originals/{$finalName}";
        Storage::put($diskPath, fopen($assembledPath, 'rb'));

        $upload->update([
            'status'   => 'completed',
            'checksum' => $actual,
            'size'     => filesize($assembledPath),
            'mimetype' => mime_content_type($assembledPath),
        ]);

        // create image record for the original file
        $image = $upload->images()->create([
            'path'    => $diskPath,
            'variant' => 'original',
            'width'   => null,
            'height'  => null,
            'size'    => filesize($assembledPath),
        ]);

        // dispatch background job to generate variants
        AssembleUploadJob::dispatch($upload->id, $image->id);

        // cleanup temp files
        foreach (glob("{$tmpDir}/*") as $f) {
            @unlink($f);
        }
        @rmdir($tmpDir);
        if (file_exists($assembledPath)) {
            @unlink($assembledPath);
        }

        return response()->json([
            'ok'        => true,
            'upload_id' => $upload->id,
            'image_id'  => $image->id,
        ]);
    }
}
