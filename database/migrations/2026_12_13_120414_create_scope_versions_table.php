<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scope_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('status', 30)->default('draft');

            // Set when this version was created from an approved change request.
            // No foreign key on purpose: change_requests also points back to
            // scope_versions, and a circular foreign key makes deleting projects messy.
            $table->unsignedBigInteger('change_request_id')->nullable()->index();

            $table->text('client_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('approved_by_name')->nullable();
            $table->string('approved_by_ip', 45)->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'version_number']);
            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scope_versions');
    }
};
