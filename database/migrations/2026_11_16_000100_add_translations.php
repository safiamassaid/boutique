<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Site en plusieurs langues : le français reste dans les colonnes habituelles,
| les traductions (anglais, arabe…) sont rangées dans « translations ».
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('translations')->nullable();
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->json('translations')->nullable();
        });
        // Langue utilisée par le client au moment de commander
        Schema::table('orders', function (Blueprint $table) {
            $table->string('locale', 5)->default('fr');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('locale'));
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('translations'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('translations'));
    }
};
