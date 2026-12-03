<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ces colonnes ont depuis été intégrées à la migration de création de `paiements`.
 * La migration reste idempotente pour les bases déjà déployées.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            if (! Schema::hasColumn('paiements', 'type_selection')) {
                $table->enum('type_selection', ['simple', 'multiple'])->default('simple')->after('mois_annee');
            }
            if (! Schema::hasColumn('paiements', 'mois_concernes')) {
                $table->json('mois_concernes')->nullable()->after('type_selection');
            }
        });
    }

    public function down(): void
    {
        // Colonnes gérées par la migration de création : rien à annuler ici.
    }
};
