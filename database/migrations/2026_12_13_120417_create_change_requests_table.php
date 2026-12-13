<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();

            // The approved scope version this request was checked against.
            $table->foreignId('scope_version_id')->constrained()->cascadeOnDelete();

            $table->text('client_message');

            // AI suggestion (the freelancer always makes the final decision).
            $table->string('ai_verdict', 20)->nullable();
            $table->text('ai_reason')->nullable();
            $table->foreignId('ai_matched_item_id')->nullable()->constrained('scope_items')->nullOnDelete();
            $table->string('ai_status', 20)->default('ok');

            $table->string('status', 30)->default('pending_review');

            // Filled when the freelancer decides the request is extra work.
            $table->string('title')->nullable();
            $table->decimal('extra_cost', 12, 2)->nullable();
            $table->unsignedInteger('extra_days')->nullable();
            $table->text('freelancer_note')->nullable();
            $table->timestamp('decided_at')->nullable();

            // Filled when the client answers through the secure link.
            $table->string('client_signed_name')->nullable();
            $table->text('client_note')->nullable();
            $table->timestamp('client_decided_at')->nullable();

            $table->timestamps();

            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('change_requests');
    }
};
