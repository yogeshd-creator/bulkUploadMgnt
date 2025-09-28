<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CsvImportController;
use App\Http\Controllers\ChunkUploadController;
use App\Models\Product;


// Home page → redirect to CSV import form
Route::get('/', function () {
    return redirect()->route('import.index');
});

// CSV Import
Route::get('/import', [CsvImportController::class, 'index'])->name('import.index');
Route::post('/import', [CsvImportController::class, 'import'])->name('import.store');

// Chunked Upload
Route::post('/upload/chunk', [ChunkUploadController::class, 'receiveChunk'])->name('upload.chunk');
Route::post('/upload/complete', [ChunkUploadController::class, 'complete'])->name('upload.complete');


Route::get('/products', function () {
    $products = Product::with('primaryImage')->paginate(20);
    return view('products.index', compact('products'));
});