<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('object_versions', function (Blueprint $table) {
            $table->id();
            $table->string('object_key');
            $table->json('value');
            $table->unsignedBigInteger('timestamp'); // UTC UNIX timestamp
        
            $table->index(['object_key', 'timestamp']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('object_versions');
    }
};
