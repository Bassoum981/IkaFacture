<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('factures', function (Blueprint $table): void {
            // Coordonnées de l'émetteur : une facture sans vendeur identifié n'est pas exploitable.
            $table->string('emetteur_nom')->nullable()->after('date_echeance');
            $table->text('emetteur_adresse')->nullable()->after('emetteur_nom');
            $table->string('emetteur_contact')->nullable()->after('emetteur_adresse');
            $table->string('emetteur_identifiant')->nullable()->after('emetteur_contact');

            $table->text('client_adresse')->nullable()->change();
            $table->date('date_paiement')->nullable()->after('statut');

            $table->index(['user_id', 'statut']);
        });

        Schema::table('lignes_facture', function (Blueprint $table): void {
            // Quantités fractionnées (0,5 jour, 1,5 heure…).
            $table->decimal('quantite', 10, 2)->default(1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('lignes_facture', function (Blueprint $table): void {
            $table->integer('quantite')->default(1)->change();
        });

        Schema::table('factures', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'statut']);
            $table->dropColumn(['emetteur_nom', 'emetteur_adresse', 'emetteur_contact', 'emetteur_identifiant', 'date_paiement']);
            $table->string('client_adresse')->nullable()->change();
        });
    }
};
