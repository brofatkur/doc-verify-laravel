<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('documents')) {
            Schema::table('documents', function (Blueprint $table) {
                if (!Schema::hasColumn('documents', 'edit_count')) {
                    $table->unsignedTinyInteger('edit_count')->default(0)->after('is_qr_generated');
                }
                if (!Schema::hasColumn('documents', 'last_edited_at')) {
                    $table->timestamp('last_edited_at')->nullable()->after('edit_count');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('documents')) {
            Schema::table('documents', function (Blueprint $table) {
                if (Schema::hasColumn('documents', 'last_edited_at')) {
                    $table->dropColumn('last_edited_at');
                }
                if (Schema::hasColumn('documents', 'edit_count')) {
                    $table->dropColumn('edit_count');
                }
            });
        }
    }
};
