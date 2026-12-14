<?php

namespace App\Console\Commands;

use App\Jobs\SendRecommendedPropertiesEmail;
use App\Models\Auction;
use App\Models\AuctionStatus;
use App\Models\PropertyEmailLog;
use App\Models\User;
use Illuminate\Console\Command;

class SendAuctionsMonthlyCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'news:auctions {--force : Reenviar aunque ya conste como enviado en property_email_logs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send recommended properties emails to users based on their preferences';

    /**
     * Número de usuarios a procesar por lote
     *
     * @var int
     */
    protected $batchSize = 5;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        date_default_timezone_set('Europe/Madrid');
        
        $dateNow = new \DateTime();
        $force = (bool) $this->option('force');
        $this->info('Iniciando envío de correos: ' . $dateNow->format('Y-m-d H:i:s') . ($force ? ' [FORCE]' : ''));

        // Obtener usuarios con notificaciones activas y que tengan preferencias
        $users = User::whereNull('deleted_at')
            ->where('notification_news', 1)
            ->whereNotNull('interests')
            ->get();

        $this->info('Usuarios encontrados: ' . $users->count());

        // Procesar usuarios en lotes pequeños
        $users->chunk($this->batchSize)->each(function ($userBatch) use ($dateNow, $force) {
            foreach ($userBatch as $user) {
                $this->processUser($user, $dateNow, $force);
            }
            
            // Pequeña pausa entre lotes para no sobrecargar el sistema
            sleep(2);
        });

        $this->info('Proceso completado');
        return 0;
    }

    /**
     * Procesa un usuario y envía correo con propiedades recomendadas
     *
     * @param User $user
     * @param \DateTime $dateNow
     * @param bool $force
     * @return void
     */
    protected function processUser(User $user, \DateTime $dateNow, bool $force = false)
    {
        $interests = $user->interests;
        
        // Si no tiene preferencias, saltar
        if (empty($interests) || !is_array($interests)) {
            return;
        }

        // Obtener subastas activas que coincidan con las preferencias
        $matchingAuctions = $this->getMatchingAuctions($interests, $dateNow, $user);

        if ($force) {
            $auctionsToSend = $matchingAuctions;
        } else {
            // Filtrar propiedades que ya se han enviado a este usuario
            $auctionsToSend = $matchingAuctions->filter(function ($auction) use ($user) {
                $alreadySent = PropertyEmailLog::where('user_id', $user->id)
                    ->where('auction_id', $auction->id)
                    ->where('status', 'sent')
                    ->exists();

                return !$alreadySent;
            });
        }

        // Si hay propiedades que coinciden, enviar correo a la cola
        if ($auctionsToSend->isNotEmpty()) {
            // Registrar como pendientes antes de encolar
            foreach ($auctionsToSend as $auction) {
                PropertyEmailLog::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'auction_id' => $auction->id,
                    ],
                    [
                        'status' => 'pending',
                    ]
                );
            }

            SendRecommendedPropertiesEmail::dispatch($user, $auctionsToSend);
            $label = $force ? 'reenvío forzado' : 'propiedades nuevas';
            $this->info("Correo encolado para usuario ID: {$user->id} ({$auctionsToSend->count()} {$label})");
        } else {
            $this->line("Usuario ID: {$user->id} - No hay propiedades para enviar");
        }
    }

    /**
     * Obtiene las subastas que coinciden con las preferencias del usuario
     *
     * @param array $interests
     * @param \DateTime $dateNow
     * @param User $user
     * @return \Illuminate\Support\Collection
     */
    protected function getMatchingAuctions(array $interests, \DateTime $dateNow, User $user = null)
    {
        // Construir query base para subastas activas
        $query = Auction::with(['activo.province', 'activo.active_category'])
            ->whereIn('auction_status_id', [AuctionStatus::SOON, AuctionStatus::ONGOING])
            ->where('start_date', '<=', $dateNow)
            ->where('end_date', '>=', $dateNow);

        // Las inversiones privadas (solo por enlace) nunca se envian en el boletin
        if (Auction::hasPrivateColumns()) {
            $query->where('is_private', false);
        }

        // Filtrar por ubicación (provincias)
        if (!empty($interests['ubicacion']) && is_array($interests['ubicacion'])) {
            $provinceIds = array_map('intval', $interests['ubicacion']);
            $query->whereHas('activo', function ($q) use ($provinceIds) {
                $q->whereIn('province_id', $provinceIds);
            });
        }

        // Filtrar por tipo de propiedad (activos)
        if (isset($interests['activos']) && $interests['activos'] != '0' && $interests['activos'] != 0) {
            $auctionTypeId = (int) $interests['activos'];
            // Mapeo: 1 = Subasta, 2 = Venta directa, 3 = Cesión de remate
            // Pero en la BD: 1 = Subasta, 2 = Venta directa, 3 = Cesión
            $query->where('auction_type_id', $auctionTypeId);
        }
        // Si activos = 0, no filtrar por tipo (enviar todos)

        // Filtrar por presupuesto (rango: presupuesto = mínimo, presupuesto1 = máximo)
        $minBudget = !empty($interests['presupuesto']) ? (float) $interests['presupuesto'] : null;
        $maxBudget = !empty($interests['presupuesto1']) ? (float) $interests['presupuesto1'] : null;
        
        if ($minBudget !== null && $minBudget > 0) {
            $query->where('start_price', '>=', $minBudget);
        }
        
        if ($maxBudget !== null && $maxBudget > 0) {
            $query->where('start_price', '<=', $maxBudget);
        }

        // Limitar resultados (máximo 10 propiedades por correo)
        return $query->orderBy('start_date', 'asc')
            ->limit(10)
            ->get();
    }
}
