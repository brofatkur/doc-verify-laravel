<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('profile_change_requests')) {
            Schema::create('profile_change_requests', function (Blueprint $table) {
                $table->id();
                $table->string('user_id', 64)->index();
                $table->string('old_no_sk_kemenkum')->nullable();
                $table->string('old_tgl_sk')->nullable();
                $table->text('old_language_services')->nullable();
                $table->string('requested_no_sk_kemenkum')->nullable();
                $table->string('requested_tgl_sk')->nullable();
                $table->text('requested_language_services')->nullable();
                $table->string('sk_document_path')->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending, approved, rejected, cancelled
                $table->string('reviewed_by', 64)->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('admin_notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_change_requests');
    }
};
