<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_sources', function (Blueprint $table) {
            $table->string('rights_holder', 255)->nullable();
            $table->string('license_type', 50)->nullable();
            $table->string('territories', 255)->nullable();
            $table->date('valid_until')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('media_sources', function (Blueprint $table) {
            $table->dropIndex(['verified_by']);
            $table->dropColumn(['rights_holder', 'license_type', 'territories', 'valid_until', 'verified_by']);
        });
    }
};
