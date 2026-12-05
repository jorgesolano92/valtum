<?php

namespace App\Console\Commands;

use App\Jobs\EnrichActiveLocationJob;
use App\Models\Active;
use App\Models\AuctionStatus;
use App\Services\ActiveLocationEnrichmentService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class EnrichActivesLocationCommand extends Command
{
    protected $signature = 'actives:enrich-location
                            {--id= : ID de un activo concreto}
                            {--missing-only : Solo activos sin enriquecer, con subasta vigente o futura}
                            {--all-missing : Todos los activos sin enriquecer (incluye histórico)}
                            {--force : Reprocesar aunque ya tengan Street View o Catastro}
                            {--sync : Ejecutar en proceso (sin cola)}
                            {--limit= : Máximo de activos a procesar (útil para QA por lotes)}';

    protected $description = 'Geocodifica activos y genera Street View + enlace Catastro';

    public function handle(ActiveLocationEnrichmentService $enrichment): int
    {
        if (!config('services.google_maps.api_key')) {
            $this->error('Falta GOOGLE_MAPS_API_KEY en .env');
            return self::FAILURE;
        }

        $query = Active::query()->with('province');

        if ($id = $this->option('id')) {
            $query->where('id', $id);
        }

        if (!$this->option('force')) {
            if ($this->option('all-missing')) {
                $this->applyMissingEnrichmentFilter($query);
            } elseif ($this->option('missing-only')) {
                $this->applyMissingEnrichmentFilter($query);
                $this->applyUpcomingAuctionFilter($query);
            }
        } elseif ($this->option('missing-only')) {
            $this->applyUpcomingAuctionFilter($query);
        }

        if ($limit = $this->option('limit')) {
            $query->limit(max(1, (int) $limit));
        }

        $actives = $query->get();
        $this->info('Procesando ' . $actives->count() . ' activos...');

        $ok = 0;
        $failed = 0;
        $skipped = 0;

        foreach ($actives as $active) {
            if ($this->option('sync')) {
                try {
                    if (!$this->option('force') && $this->isAlreadyEnriched($active)) {
                        $skipped++;
                        continue;
                    }

                    $enrichment->enrich($active, (bool) $this->option('force'));
                    $this->line("OK activo {$active->id} → {$active->street_view_status}");
                    $ok++;
                } catch (Throwable $e) {
                    $failed++;
                    $this->warn("Error activo {$active->id}: {$e->getMessage()}");
                    Log::warning('Enriquecimiento fallido, se continúa', [
                        'active_id' => $active->id,
                        'message' => $e->getMessage(),
                    ]);
                    $active->street_view_status = 'error';
                    $active->street_view_checked_at = now();
                    $active->save();
                }
            } else {
                EnrichActiveLocationJob::enqueue($active->id);
                $this->line("Encolado activo {$active->id}");
                $ok++;
            }
        }

        $this->info("Finalizado: {$ok} procesados/encolados, {$failed} errores, {$skipped} omitidos (ya enriquecidos).");

        return self::SUCCESS;
    }

    private function isAlreadyEnriched(Active $active): bool
    {
        $hasCatastroFoto = !\Illuminate\Support\Facades\Schema::hasColumn('actives', 'catastro_foto_status')
            || in_array($active->catastro_foto_status, ['ok', 'unavailable', 'missing_rc'], true);

        return $active->street_view_status === 'ok'
            && $active->street_view_url
            && !str_contains($active->street_view_url, 'maps.googleapis.com')
            && $active->catastro_url
            && $hasCatastroFoto;
    }

    private function applyMissingEnrichmentFilter($query): void
    {
        $query->where(function ($q) {
            $q->whereNull('street_view_url')
                ->orWhere('street_view_url', 'like', '%maps.googleapis.com%')
                ->orWhereNull('catastro_url')
                ->orWhereNull('cadastral_reference');

            if (\Illuminate\Support\Facades\Schema::hasColumn('actives', 'catastro_foto_status')) {
                $q->orWhereNull('catastro_foto_status')
                    ->orWhereNull('catastro_foto_url');
            }
        })->where(function ($q) {
            $q->whereNull('street_view_status')
                ->orWhere('street_view_status', '!=', 'error');
        });
    }

    /**
     * Solo activos con al menos una subasta no finalizada (vigente o por empezar).
     */
    private function applyUpcomingAuctionFilter($query): void
    {
        $now = Carbon::now();

        $query->whereExists(function ($sub) use ($now) {
            $sub->selectRaw('1')
                ->from('auctions')
                ->whereColumn('auctions.active_id', 'actives.id')
                ->whereIn('auctions.auction_status_id', [
                    AuctionStatus::DRAFT,
                    AuctionStatus::ONGOING,
                    AuctionStatus::SOON,
                ])
                ->where(function ($dates) use ($now) {
                    $dates->where('auctions.end_date', '>', $now)
                        ->orWhere('auctions.start_date', '>=', $now);
                });
        });
    }
}
