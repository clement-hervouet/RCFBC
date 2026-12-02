<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "games" because "match" is a reserved word in PHP.
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('ffbb_id')->unique();
            $table->string('club_id')->index();
            $table->dateTime('starts_at')->index();   // local time (Europe/Paris)
            $table->string('competition');
            $table->string('poule')->nullable();
            $table->string('poule_id')->nullable()->index();
            $table->string('round')->nullable();
            $table->string('location')->nullable();

            // The club's own team in this match.
            $table->string('club_team');
            $table->boolean('club_is_home');
            $table->string('category', 8);
            $table->unsignedSmallInteger('category_rank');
            $table->char('gender', 1)->nullable();
            $table->string('level')->nullable();

            // Home team is always shown on the left, away team on the right.
            $table->string('home_name');
            $table->string('away_name');
            $table->string('home_logo_id')->nullable();
            $table->string('away_logo_id')->nullable();
            $table->unsignedSmallInteger('home_score')->nullable();
            $table->unsignedSmallInteger('away_score')->nullable();
            $table->boolean('is_played')->default(false);

            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['category_rank', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
