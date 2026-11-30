<?php

namespace App\Jobs;

use App\Mail\RecommendedProperties;
use App\Models\PropertyEmailLog;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Exception;

class SendRecommendedPropertiesEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $user;
    protected $auctions;

    /**
     * Create a new job instance.
     *
     * @param User $user
     * @param \Illuminate\Support\Collection $auctions
     */
    public function __construct(User $user, $auctions)
    {
        $this->user = $user;
        $this->auctions = $auctions;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        // Verificar que el usuario quiere recibir notificaciones
        if (!$this->user->notification_news) {
            return;
        }

        // Verificar que hay propiedades para enviar
        if ($this->auctions->isEmpty()) {
            return;
        }

        try {
            // Enviar el correo
            Mail::to($this->user->email)
            // Mail::to("jorgesolano92@gmail.com")
                ->send(new RecommendedProperties($this->user, $this->auctions));

            // Registrar cada propiedad como enviada
            foreach ($this->auctions as $auction) {
                PropertyEmailLog::updateOrCreate(
                    [
                        'user_id' => $this->user->id,
                        'auction_id' => $auction->id,
                    ],
                    [
                        'status' => 'sent',
                        'sent_at' => now(),
                    ]
                );
            }
        } catch (Exception $e) {
            // Registrar error para cada propiedad
            foreach ($this->auctions as $auction) {
                PropertyEmailLog::updateOrCreate(
                    [
                        'user_id' => $this->user->id,
                        'auction_id' => $auction->id,
                    ],
                    [
                        'status' => 'failed',
                        'error_message' => $e->getMessage(),
                    ]
                );
            }
            
            // Re-lanzar la excepción para que Laravel maneje el reintento
            throw $e;
        }
    }
}

