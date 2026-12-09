<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bureaux de livraison (« stop desk ») où le client peut retirer son colis
        Schema::create('delivery_offices', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('wilaya')->index(); // code de la wilaya (1 à 58)
            $table->string('name');
            $table->string('address', 500)->nullable();
            $table->string('phone', 40)->nullable();
            $table->decimal('fee', 12, 2)->nullable(); // vide = frais « bureau » par défaut
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_mode', 10)->default('home')->after('city'); // home | office
            $table->string('delivery_office', 600)->nullable()->after('delivery_mode'); // copie du bureau choisi
            $table->string('daira', 120)->nullable()->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['delivery_mode', 'delivery_office', 'daira']));
        Schema::dropIfExists('delivery_offices');
    }
};
