<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_sources', function (Blueprint $table) {
            $table->unsignedSmallInteger('priority')->default(0);
            $table->timestamp('last_tested_at')->nullable();
            $table->text('last_test_error')->nullable();
            $table->text('last_test_warning')->nullable();
            $table->unsignedSmallInteger('consecutive_failures')->default(0);
            $table->boolean('auto_disabled')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('media_sources', function (Blueprint $table) {
            $table->dropColumn([
                'priority',
                'last_tested_at',
                'last_test_error',
                'last_test_warning',
                'consecutive_failures',
                'auto_disabled',
            ]);
        });
    }
};
