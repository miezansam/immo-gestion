<?php

namespace App\Console\Commands;

use App\Models\Contrat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ActualiserContrats extends Command
{
    protected $signature = 'contrats:actualiser {--dry-run : Affiche les changements sans les appliquer}';

    protected $description = 'Renouvelle les baux à tacite reconduction et clôture les baux arrivés à terme.';

    public function handle(): int
    {
        $echus = Contrat::actifs()
            ->whereDate('date_fin', '<', now()->toDateString())
            ->with('bien')
            ->get();

        if ($echus->isEmpty()) {
            $this->info('Aucun bail arrivé à échéance.');

            return self::SUCCESS;
        }

        $renouveles = $expires = 0;

        foreach ($echus as $contrat) {
            if ($this->option('dry-run')) {
                $this->line(sprintf('%s → %s', $contrat->numero, $contrat->renouvellement_automatique ? 'renouvelé' : 'expiré'));
                continue;
            }

            DB::transaction(function () use ($contrat, &$renouveles, &$expires) {
                if ($contrat->renouvellement_automatique) {
                    $duree = max(1, (int) $contrat->duree_mois);
                    $nouvelleFin = $contrat->date_fin->copy();
                    while ($nouvelleFin->lt(now()->startOfDay())) {
                        $nouvelleFin = $nouvelleFin->addMonthsNoOverflow($duree);
                    }
                    $contrat->date_fin = $nouvelleFin;
                    $contrat->saveQuietly();
                    $renouveles++;

                    return;
                }

                $contrat->statut = 'expire';
                $contrat->saveQuietly();
                $contrat->bien?->update(['statut' => 'disponible']);
                $expires++;
            });
        }

        $this->info("{$renouveles} bail(s) renouvelé(s), {$expires} bail(s) expiré(s).");

        return self::SUCCESS;
    }
}
