<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('engagement_id')->unique();
            $table->string('club_id')->index();
            $table->string('competition_id');
            $table->string('competition');
            $table->string('poule_id')->nullable()->index();
            $table->unsignedTinyInteger('team_number')->default(1);
            $table->string('category', 8);           // U11, SE, VE
            $table->unsignedSmallInteger('category_rank'); // youngest first
            $table->char('gender', 1)->nullable();   // F, M
            $table->string('level')->nullable();     // Départementale, Régionale…
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
