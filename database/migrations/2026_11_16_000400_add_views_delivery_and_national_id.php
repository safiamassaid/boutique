<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Nombre de vues affiché sur la fiche produit (commence à 20)
            $table->unsignedInteger('views')->default(20)->after('stock');
            // Frais de livraison propres au produit (vide = frais généraux) et livraison incluse
            $table->decimal('delivery_fee', 12, 2)->nullable()->after('views');
            $table->boolean('delivery_included')->default(false)->after('delivery_fee');
        });

        Schema::table('orders', function (Blueprint $table) {
            // Numéro d'identification nationale du client (18 chiffres)
            $table->string('national_id', 30)->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('national_id'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['views', 'delivery_fee', 'delivery_included']));
    }
};
