<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scope_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scope_version_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('deliverable');
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['scope_version_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scope_items');
    }
};
