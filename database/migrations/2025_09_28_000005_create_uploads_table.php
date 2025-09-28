<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('uploads', function (Blueprint $table) {
            $table->id();
            $table->string('upload_hash')->unique();
            $table->string('filename');
            $table->string('status')->default('pending'); // pending, completed, failed
            $table->string('checksum')->nullable();
            $table->bigInteger('size')->nullable();
            $table->string('mimetype')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uploads');
    }
};
