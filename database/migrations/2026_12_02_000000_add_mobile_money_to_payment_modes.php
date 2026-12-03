<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajout du Mobile Money (Orange, MTN, Moov, Wave) aux modes de paiement,
 * moyen d'encaissement majoritaire en Côte d'Ivoire.
 */
return new class extends Migration
{
    private array $modes = ['especes', 'virement', 'cheque', 'mobile_money', 'autre'];

    public function up(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->enum('mode_paiement', $this->modes)->nullable()->change();
        });

        Schema::table('contrats', function (Blueprint $table) {
            $table->enum('mode_paiement', $this->modes)->default('especes')->change();
        });
    }

    public function down(): void
    {
        $legacy = ['especes', 'virement', 'cheque', 'autre'];

        Schema::table('paiements', fn (Blueprint $table) => $table->enum('mode_paiement', $legacy)->nullable()->change());
        Schema::table('contrats', fn (Blueprint $table) => $table->enum('mode_paiement', $legacy)->default('especes')->change());
    }
};
