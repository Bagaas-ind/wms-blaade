<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outbound_requests', function (Blueprint $table) {
            $table->string('reference')->nullable()->unique();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('dispatched_at')->nullable();
        });

        Schema::create('outbound_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outbound_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['outbound_request_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbound_request_items');

        Schema::table('outbound_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requested_by');
            $table->dropUnique(['reference']);
            $table->dropIndex(['status']);
            $table->dropColumn(['reference', 'status', 'notes', 'dispatched_at']);
        });
    }
};
