<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::create('inventions', function (Blueprint $table) {
        $table->unsignedInteger('id')->primary();
        $table->string('name');
        $table->string('domain');
        $table->unsignedSmallInteger('year');
        $table->string('origin');       // collectif | inventeur
        $table->string('rarity');       // commune | rare | légendaire
        $table->unsignedTinyInteger('difficulty'); // 1 à 3
        $table->string('serial');       // sert au "tic du croupier"
        $table->text('story');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventions');
    }
};
