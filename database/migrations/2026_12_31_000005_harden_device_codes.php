<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('device_codes', function (Blueprint $table) {
            $table->renameColumn('code', 'user_code');
        });

        Schema::table('device_codes', function (Blueprint $table) {
            $table->string('device_code_hash', 64)->nullable();
            $table->unsignedInteger('poll_attempts')->default(0);
        });

        Schema::table('device_codes', function (Blueprint $table) {
            $table->unique('device_code_hash');
        });

        DB::table('device_codes')->where('status', 'pending')->update(['status' => 'expired']);
    }

    public function down(): void
    {
        Schema::table('device_codes', function (Blueprint $table) {
            $table->dropUnique(['device_code_hash']);
            $table->dropColumn(['device_code_hash', 'poll_attempts']);
        });

        Schema::table('device_codes', function (Blueprint $table) {
            $table->renameColumn('user_code', 'code');
        });
    }
};
