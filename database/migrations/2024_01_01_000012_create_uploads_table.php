<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('original_filename');
            $table->string('storage_path');
            $table->enum('status', ['Pending', 'Processing', 'Completed', 'Failed'])->default('Pending');
            $table->json('processed_data')->nullable();
            $table->nullableMorphs('related_model');
            $table->timestamps();
            $table->softDeletes();

            $table->index('business_id');
            $table->index('user_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uploads');
    }
};
