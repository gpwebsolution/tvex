<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['roles', 'permissions'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id(); $t->string('name')->unique(); $t->string('label');
            });
        }
        Schema::create('permission_role', function (Blueprint $t) {
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->primary(['permission_id', 'role_id']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('role_id')->nullable()->constrained()->nullOnDelete();
            $t->string('avatar_path')->nullable();
            $t->timestamp('blocked_at')->nullable();
        });
        foreach (['categories', 'genres', 'channel_categories'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id(); $t->string('name'); $t->string('slug')->unique(); $t->timestamps();
            });
        }
        foreach (['movies', 'series'] as $name) {
            Schema::create($name, function (Blueprint $t) use ($name) {
                $t->id();
                $t->unsignedBigInteger('tmdb_id')->nullable()->unique();
                if ($name === 'series') $t->unsignedBigInteger('tvmaze_id')->nullable()->unique();
                $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
                $t->string('kind', 20)->default('standard')->index(); // standard|cartoon|documentary
                $t->string('title')->index(); $t->string('original_title')->nullable();
                $t->string('slug')->unique(); $t->text('overview')->nullable();
                $t->date('released_on')->nullable()->index();
                if ($name === 'movies') $t->unsignedSmallInteger('runtime')->nullable();
                $t->decimal('rating', 3, 1)->nullable()->index();
                $t->string('age_rating', 10)->nullable();
                $t->string('poster_url')->nullable(); $t->string('backdrop_url')->nullable();
                $t->string('trailer_url')->nullable(); $t->json('credits')->nullable();
                $t->timestamps();
            });
        }
        Schema::create('genreables', function (Blueprint $t) {
            $t->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $t->morphs('genreable');
            $t->primary(['genre_id', 'genreable_type', 'genreable_id']);
        });
        Schema::create('seasons', function (Blueprint $t) {
            $t->id(); $t->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $t->unsignedSmallInteger('number'); $t->string('title')->nullable();
            $t->timestamps(); $t->unique(['series_id', 'number']);
        });
        Schema::create('episodes', function (Blueprint $t) {
            $t->id(); $t->foreignId('season_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('number'); $t->string('title');
            $t->text('overview')->nullable(); $t->unsignedSmallInteger('runtime')->nullable();
            $t->string('image_url')->nullable();
            $t->timestamps(); $t->unique(['season_id', 'number']);
        });
        Schema::create('channels', function (Blueprint $t) {
            $t->id(); $t->foreignId('channel_category_id')->constrained()->restrictOnDelete();
            $t->string('name'); $t->string('slug')->unique(); $t->string('logo_url')->nullable();
            $t->text('description')->nullable();
            $t->char('country', 2)->default('BR'); $t->string('language', 10)->default('pt-BR');
            $t->boolean('active')->default(true); $t->string('status', 20)->default('unknown');
            $t->timestamps();
        });
        // Única origem de reprodução (filme, episódio ou canal).
        Schema::create('media_sources', function (Blueprint $t) {
            $t->id(); $t->morphs('playable');
            $t->string('url', 2048); $t->string('format', 10); // hls|mp4|webm
            $t->string('license'); $t->string('rights_url', 2048)->nullable();
            $t->timestamp('verified_at')->nullable(); $t->boolean('active')->default(true);
            $t->json('subtitles')->nullable(); $t->timestamps();
        });
        foreach (['favorites', 'watch_histories'] as $name) {
            Schema::create($name, function (Blueprint $t) use ($name) {
                $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->morphs('watchable');
                if ($name === 'watch_histories') {
                    $t->unsignedInteger('position')->default(0);
                    $t->unsignedInteger('duration')->default(0);
                    $t->timestamp('watched_at')->index();
                }
                $t->timestamps(); $t->unique(['user_id', 'watchable_type', 'watchable_id']);
            });
        }
        Schema::create('banners', function (Blueprint $t) {
            $t->id(); $t->nullableMorphs('bannerable'); $t->string('title');
            $t->text('description')->nullable(); $t->string('image_url', 2048)->nullable();
            $t->unsignedSmallInteger('position')->default(0); $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('api_providers', function (Blueprint $t) {
            $t->id(); $t->string('name')->unique(); $t->string('base_url');
            $t->boolean('active')->default(true); $t->timestamps();
        });
        Schema::create('api_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('api_provider_id')->constrained()->cascadeOnDelete();
            $t->string('endpoint', 2048); $t->unsignedSmallInteger('status')->nullable();
            $t->unsignedInteger('duration_ms')->nullable(); $t->text('error')->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary(); $t->text('value')->nullable(); $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings','api_logs','api_providers','banners','watch_histories','favorites','media_sources','channels','episodes','seasons','genreables','series','movies','channel_categories','genres','categories','permission_role'] as $n) {
            Schema::dropIfExists($n);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('role_id');
            $t->dropColumn(['avatar_path', 'blocked_at']);
        });
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
