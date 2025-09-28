<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CsvImportController extends Controller
{
    /**
     * Show upload form (view)
     */
    public function index()
    {
        return view('import.csv');
    }

    /**
     * Handle CSV import
     */
    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt',
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();

        $handle = fopen($path, 'r');
        if (! $handle) {
            return back()->with('error', 'Unable to open file');
        }

        // Read header
        $header = fgetcsv($handle, 0, ',');
        if (! $header || ! in_array('sku', $header)) {
            return back()->with('error', 'Missing required "sku" column');
        }

        $requiredColumns = ['sku', 'name', 'price'];
        $missing = array_diff($requiredColumns, $header);
        if ($missing) {
            return back()->with('error', 'Missing columns: ' . implode(', ', $missing));
        }

        $total = $imported = $updated = $invalid = $duplicates = 0;
        $skuSeen = [];

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                $total++;

                $rowData = array_combine($header, $row);

                // Validate row
                $validator = Validator::make($rowData, [
                    'sku'   => 'required|string',
                    'name'  => 'required|string',
                    'price' => 'required|numeric',
                ]);

                if ($validator->fails()) {
                    $invalid++;
                    continue;
                }

                $sku = $rowData['sku'];

                if (in_array($sku, $skuSeen)) {
                    $duplicates++;
                    continue;
                }
                $skuSeen[] = $sku;

                // Upsert product
                $product = Product::where('sku', $sku)->first();
                if ($product) {
                    $product->update([
                        'name'  => $rowData['name'],
                        'price' => $rowData['price'],
                    ]);
                    $updated++;
                } else {
                    Product::create([
                        'sku'   => $rowData['sku'],
                        'name'  => $rowData['name'],
                        'price' => $rowData['price'],
                    ]);
                    $imported++;
                }

                // If CSV has an "image_upload_hash" column, link upload → product
                if (isset($rowData['image_upload_hash'])) {
                    $upload = Upload::where('upload_hash', $rowData['image_upload_hash'])
                        ->where('status', 'completed')
                        ->first();

                    if ($upload) {
                        $image = $upload->images()->where('variant', 'original')->first();
                        if ($image && ! $product->images()->where('id', $image->id)->exists()) {
                            $product->images()->attach($image->id, ['is_primary' => true]);
                        }
                    }
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        } finally {
            fclose($handle);
        }

        return back()->with('success', 'Import complete')->with('summary', [
            'total'      => $total,
            'imported'   => $imported,
            'updated'    => $updated,
            'invalid'    => $invalid,
            'duplicates' => $duplicates,
        ]);
    }
}
