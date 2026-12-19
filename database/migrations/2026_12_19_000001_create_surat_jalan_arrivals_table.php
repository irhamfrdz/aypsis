<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_jalan_arrivals', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 30);
            $table->unsignedBigInteger('document_id');
            $table->string('location', 30);
            $table->dateTime('arrived_at');
            $table->unsignedBigInteger('recorded_by');
            $table->string('recorder_name');
            $table->timestamps();
            $table->unique(['document_type', 'document_id', 'location'], 'sj_arrivals_document_location_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_jalan_arrivals');
    }
};
