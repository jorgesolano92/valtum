<?php

namespace App\Jobs;

use App\Models\Active;
use App\Services\ActiveLocationEnrichmentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EnrichActiveLocationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [30, 120, 300];

    public function __construct(public int $activeId)
    {
        if (config('services.enrich_location.queue_enabled')) {
            $this->onConnection(config('services.enrich_location.queue_connection'));
        }
    }

    /**
     * Encola o ejecuta el enriquecimiento según ENRICH_LOCATION_QUEUE.
     * false (defecto): dispatchSync durante import/guardado.
     * true: job en segundo plano (requiere queue:work).
     */
    public static function enqueue(int $activeId): void
    {
        if (config('services.enrich_location.queue_enabled')) {
            self::dispatch($activeId);

            return;
        }

        self::dispatchSync($activeId);
    }

    public function middleware(): array
    {
        return [new RateLimited('google-maps-enrichment')];
    }

    public function handle(ActiveLocationEnrichmentService $enrichment): void
    {
        $active = Active::find($this->activeId);
        if (!$active) {
            return;
        }

        try {
            $enrichment->enrich($active);
        } catch (\Throwable $e) {
            Log::error('Error enriqueciendo activo (se continúa con el siguiente en cola)', [
                'active_id' => $this->activeId,
                'message' => $e->getMessage(),
            ]);

            $active->street_view_status = 'error';
            $active->street_view_checked_at = now();
            $active->save();
        }
    }
}
