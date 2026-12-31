<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('avatar_path')->nullable();
            $table->boolean('is_kids')->default(false);
            $table->boolean('is_main')->default(false);
            $table->string('pin_hash')->nullable();
            $table->unsignedSmallInteger('pin_attempts')->default(0);
            $table->timestamp('pin_locked_until')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'is_main']);
        });

        $now = now();
        foreach (DB::table('users')->select('id', 'name')->orderBy('id')->get() as $user) {
            DB::table('profiles')->insert([
                'user_id' => $user->id,
                'name' => mb_substr($user->name ?: 'Principal', 0, 60),
                'is_kids' => false,
                'is_main' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('favorites', function (Blueprint $table) {
            $table->foreignId('profile_id')->nullable()->after('user_id')->constrained('profiles')->cascadeOnDelete();
            $table->index('user_id');
        });
        Schema::table('watch_histories', function (Blueprint $table) {
            $table->foreignId('profile_id')->nullable()->after('user_id')->constrained('profiles')->cascadeOnDelete();
            $table->index('user_id');
        });

        $profiles = DB::table('profiles')->where('is_main', true)->pluck('id', 'user_id');
        foreach ($profiles as $userId => $profileId) {
            DB::table('favorites')->where('user_id', $userId)->update(['profile_id' => $profileId]);
            DB::table('watch_histories')->where('user_id', $userId)->update(['profile_id' => $profileId]);
        }

        Schema::table('favorites', function (Blueprint $table) {
            $table->dropUnique('favorites_user_id_watchable_type_watchable_id_unique');
            $table->unique(['profile_id', 'watchable_type', 'watchable_id'], 'favorites_profile_watchable_unique');
        });
        Schema::table('watch_histories', function (Blueprint $table) {
            $table->dropUnique('watch_histories_user_id_watchable_type_watchable_id_unique');
            $table->unique(['profile_id', 'watchable_type', 'watchable_id'], 'watch_histories_profile_watchable_unique');
        });
    }

    public function down(): void
    {
        foreach (['favorites', 'watch_histories'] as $table) {
            $seen = [];
            foreach (DB::table($table)->orderBy('id')->get(['id', 'user_id', 'watchable_type', 'watchable_id']) as $row) {
                $key = $row->user_id.'|'.$row->watchable_type.'|'.$row->watchable_id;
                if (isset($seen[$key])) {
                    DB::table($table)->where('id', $row->id)->delete();
                } else {
                    $seen[$key] = true;
                }
            }
        }

        Schema::table('favorites', function (Blueprint $table) {
            $table->dropForeign(['profile_id']);
            $table->dropUnique('favorites_profile_watchable_unique');
            $table->dropColumn('profile_id');
            $table->unique(['user_id', 'watchable_type', 'watchable_id']);
        });
        Schema::table('favorites', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });
        Schema::table('watch_histories', function (Blueprint $table) {
            $table->dropForeign(['profile_id']);
            $table->dropUnique('watch_histories_profile_watchable_unique');
            $table->dropColumn('profile_id');
            $table->unique(['user_id', 'watchable_type', 'watchable_id']);
        });
        Schema::table('watch_histories', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });
        Schema::dropIfExists('profiles');
    }
};
