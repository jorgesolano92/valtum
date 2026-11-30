<?php

namespace App\Imports;

use App\Jobs\EnrichActiveLocationJob;
use App\Models\Active;
use App\Models\Auction;
use App\Models\Archive;
use App\Models\ActiveImages;
use App\Models\Province;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Schema\Blueprint;

use Illuminate\Support\Str;

use PhpOffice\PhpSpreadsheet\Shared\Date;

class AuctionsImport implements ToModel, WithHeadingRow
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    protected $tipo_venta;
    /** @var array<string,int>|null */
    private $provinceNameToId = null;

    public function __construct($type)
    {
        $this->tipo_venta = $type;
    }

    public function model(array $row)
    {
        Schema::table('auctions', function (Blueprint $table) {
            if (!Schema::hasColumn('auctions', 'background')) {
                $table->string('background')->nullable();
            }
        });
        // Un solo XLSX: crea/actualiza el activo desde la misma fila (sin import previo de actives).
        if ($row['nombre'] != null) {

                $activo = null;
                if (!empty($row['activo'])) {
                    $activo = Active::where('name', $row['activo'])->first();
                }
                if (!$activo && !empty($row['referencia_activo'])) {
                    $activo = Active::find($row['referencia_activo']);
                }
                if (!$activo) {
                    $activo = $this->createOrUpdateActiveFromRow($row);
                }

                if (!$activo) {
                    $this->logImport('Sin activo para fila: '.$row['nombre']);
                    return null;
                }

                $this->logImport('Inicio importacion repeticion ventas, activo: '.$activo->id);

                $fechaInicio = $this->transformDate($row['fecha_inicio']).' '.$this->transformTime($row['hora_inicio']);
                // $fechaFin = $this->transformDate($row['fecha_fin']).' '.$this->transformTime($row['hora_fin']);
                $fechaFin = null;
                if (!empty($row['fecha_fin']) && !empty($row['hora_fin'])) {
                    $fechaFin = $this->transformDate($row['fecha_fin']) . ' ' . $this->transformTime($row['hora_fin']);
                }

                $tipo = strtolower(trim((string) $this->tipo_venta));
                if ($tipo === 'subasta') {
                    $auction_type_id = 1;
                } elseif (in_array($tipo, ['venta directa', 'reos okupados', 'reos'], true)) {
                    $auction_type_id = 2;
                } elseif ($tipo === 'cesion') {
                    $auction_type_id = 3;
                } else {
                    // npls | cesion_credito | cualquier otro
                    $auction_type_id = 4;
                }

                Schema::disableForeignKeyConstraints();

                if ($activo) {

                    if (
                        !$activo->street_view_url
                        || str_contains((string) $activo->street_view_url, 'maps.googleapis.com')
                        || !$activo->catastro_url
                    ) {
                        EnrichActiveLocationJob::enqueue($activo->id);
                    }

                    $auctionNew = Auction::where('title',$row['nombre'])->first();

                    // if (!$auctionNew) {
                    //     $auctionNew = new Auction();
                    //     $auctionNew->guid = Str::uuid();
                    //     $auctionNew->title = $row['nombre'];
                    //     $auctionNew->active_id = $activo->id;
                    //     $auctionNew->auction_type_id = $auction_type_id;
                    //     $auctionNew->auction_status_id = 2; // Borrador
                    //     $auctionNew->start_date = $fechaInicio;
                    //     $auctionNew->end_date = $fechaFin;
                    //     $auctionNew->appraisal_value = $row['valor_tasacion'];
                    //     $auctionNew->start_price = $row['precio_venta'];
                    //     $auctionNew->minimum_bid = $row['oferta_minima'];
                    //     $auctionNew->deposit = $row['deposito'];
                    //     $auctionNew->commission = $row['comision'];
                    //     $auctionNew->background = null;
                    //     /*if($auction_type_id ==1){
                    //         $auctionNew->bid_price_interval = $row['intervalo_pujas_subasta'];
                    //         $auctionNew->bid_time_interval = $row['intervalo_tiempo_subasta'];
                    //     }*/

                    //     if ($auction_type_id == 4) {
                    //         /*$auctionNew->debt_amount = $row['deuda'];
                    //         $auctionNew->discount_appraisal_percentage = $row[''];
                    //         $auctionNew->discount_debt_percentage = $row[''];*/

                    //         /*

                    //         cuando el auction_type_id es 4 necesito un campo adicional en el excel que será el monto de la deuda (monto_deuda) pero los campos de discount_appraisal_percentage y discount_debt_percentage se calculan automaticamente en funcion a otros campos los cuales estan en el ts de cesions-credito.component.ts, podrias hacer ese calculo tambien al importar cesiones de crédito?
                    //         aparte de eso en dichas cesiones de credito no es necesario una fecha_fin ni hora_fin, por lo que para dicho type deberia obviarlos

                    //         */
                    //     }

                    //     $auctionNew->description = nl2br($row['descripcion']);
                    //     $auctionNew->technical_specifications = nl2br($row['especificaciones_tecnicas']);
                    //     $auctionNew->land_registry = $row['documentacion'];
                    //     $auctionNew->conditions = nl2br($row['condiciones_especificas']);
                    //     $auctionNew->featured = 0;
                    //     $auctionNew->repercusion = "";//$row['repercusion'];
                    //     $auctionNew->auto = $row['referencia'];
                    //     $auctionNew->juzgado = $row['referencia_cliente'];
                    //     $auctionNew->link_rewrite = str_replace(' ', '-', $row['nombre']);

                    //     /* Recuperamos documentos anteriores si existen */

                    //     /*$auctionNew->technical_archive_id = $auction->technical_archive_id;
                    //     $auctionNew->technical_archive_two_id = $auction->technical_archive_two_id;
                    //     $auctionNew->land_registry_archive_id = $auction->land_registry_archive_id;
                    //     $auctionNew->land_registry_archive_two_id = $auction->land_registry_archive_two_id;
                    //     $auctionNew->description_archive_two_id = $auction->description_archive_two_id;
                    //     $auctionNew->description_archive_id = $auction->description_archive_id;*/

                    //     $auctionNew->save();

                    //     $file = fopen('documents/uploads/importauctions'.date('d-m-y').'.log', 'a');
                    //     fwrite($file, date("d/m/Y H:i:s").'-'.'Venta creada: '.$auctionNew->id.'-'.$auctionNew->title.PHP_EOL);
                    //     fclose($file);
                    //     // import documents
                    //     /*$path = public_path().'/documents/uploads/';
                    //     $descriptions = array('condiciones_doc');

                    //     $auctionDocuments = array('conditions_archive_id','conditions_archive_two_id');
                    //     $x = 0;

                    //     foreach($descriptions as $description){
                    //         for($i=1;$i<=2;$i++){
                    //             if(isset($row[$description.$i]) && $row[$description.$i] != "" ){
                    //                 if(file_exists($path.$row[$description.$i])){
                    //                     $archiveId = Archive::createFromXls($path.$row[$description.$i]);

                    //                     $auctionField = $auctionDocuments[$x];

                    //                     $auctionNew->$auctionField = $archiveId;
                    //                     $auctionNew->save();

                    //                     if(isset($archiveId)){
                    //                         unlink($path.$row[$description.$i]);
                    //                     }
                    //                     $file = fopen('documents/uploads/importauctions'.date('d-m-y').'.log', 'a');
                    //                     fwrite($file, date("d/m/Y H:i:s").'-'.'Documento asignado: '.$archiveId.' a venta: '.$auctionNew->id.'-'.$auctionNew->title.PHP_EOL);
                    //                     fclose($file);
                    //                 }
                    //                 $x++;
                    //             }else{
                    //                 $auctionField = $auctionDocuments[$x];
                    //                 $x++;
                    //             }
                    //         }

                    //     }*/
                    // }
                    if (!$auctionNew) {
                        $auctionNew = new Auction();
                        $auctionNew->guid = Str::uuid();
                        $auctionNew->title = $row['nombre'];
                        $auctionNew->active_id = $activo->id;
                        $auctionNew->auction_type_id = $auction_type_id;
                        $auctionNew->auction_status_id = 2; // Borrador

                        // --- CAMBIO PARA CESIONES DE CRÉDITO ---
                        if ($auction_type_id == 4) {
                            // Para cesiones de crédito, ignorar fecha_fin y hora_fin, usar fecha lejana por defecto
                            $auctionNew->start_date = $fechaInicio;
                            $auctionNew->end_date = '2099-12-31 23:59:59';

                            // Asignar monto de deuda
                            $auctionNew->debt_amount = $row['monto_deuda'] ?? 0;

                            // Calcular discount_appraisal_percentage y discount_debt_percentage
                            $appraisalValue = floatval($row['valor_tasacion'] ?? 0);
                            $debtAmount = floatval($row['monto_deuda'] ?? 0);
                            $minimumBid = floatval($row['oferta_minima'] ?? 0);

                            $discountAppraisalPercentage = null;
                            $discountDebtPercentage = null;

                            if ($appraisalValue > 0 && $debtAmount > 0) {
                                $discountAppraisalPercentage = round((($appraisalValue - $debtAmount) / $appraisalValue) * 100, 2);
                            }

                            if ($debtAmount > 0 && $minimumBid > 0) {
                                $discountDebtPercentage = round((($debtAmount - $minimumBid) / $debtAmount) * 100, 2);
                            }

                            $auctionNew->discount_appraisal_percentage = $discountAppraisalPercentage;
                            $auctionNew->discount_debt_percentage = $discountDebtPercentage;
                        } else {
                            // Para otros tipos, usar fechas del Excel
                            $auctionNew->start_date = $fechaInicio;
                            $auctionNew->end_date = $fechaFin;
                        }
                        // --- FIN CAMBIO CESIONES DE CRÉDITO ---

                        $auctionNew->appraisal_value = $row['valor_tasacion'];
                        $auctionNew->start_price = $row['precio_venta'];
                        $auctionNew->minimum_bid = $row['oferta_minima'];
                        $auctionNew->deposit = $row['deposito'];
                        $auctionNew->commission = $row['comision'];
                        $auctionNew->background = null;

                        $auctionNew->description = nl2br($row['descripcion']);
                        $auctionNew->technical_specifications = nl2br($row['especificaciones_tecnicas']);
                        $auctionNew->land_registry = $row['documentacion'];
                        $auctionNew->conditions = nl2br($row['condiciones_especificas']);
                        $auctionNew->featured = 0;
                        $auctionNew->repercusion = "";
                        $auctionNew->auto = $row['referencia'];
                        $auctionNew->juzgado = $row['referencia_cliente'];
                        $auctionNew->link_rewrite = str_replace(' ', '-', $row['nombre']);

                        $auctionNew->save();

                        $this->logImport('Venta creada: '.$auctionNew->id.'-'.$auctionNew->title);

                        // Documentos omitidos por claridad
                    }
                }



            /*}else{

                $file = fopen('documents/uploads/importauctions'.date('d-m-y').'.log', 'a');

                if(isset($auction)){

                    fwrite($file, date("d/m/Y H:i:s").'-'.'El activo: '.$row['activo_id'].' tiene el status: '.$auction->auction_status_id.', no se puede exportar'.PHP_EOL);

                }else{
                    fwrite($file, date("d/m/Y H:i:s").'-'.'El activo: '.$row['activo_id'].' no existe'.PHP_EOL);
                }

                fclose($file);
            }*/
                $this->logImport('**************************************** Fin de importacion ****************************************');

        }

        Schema::enableForeignKeyConstraints();

    }

    private function transformDate($value)
    {
        try {
            // Convertir el número de serie de Excel a un objeto DateTime
            $date = Date::excelToDateTimeObject($value);
            // Formatear la fecha como 'Y-m-d'
            return Carbon::instance($date)->format('Y-m-d');
        } catch (\Exception $e) {
            // Manejar el error si la conversión falla
            return null;
        }
    }

    private function transformTime($value)
    {
        try {
            // Convertir el número de serie de Excel a un objeto DateTime
            $time = Date::excelToDateTimeObject($value);
            // Formatear la hora como 'H:i:s'
            return Carbon::instance($time)->format('H:i:s');
        } catch (\Exception $e) {
            // Manejar el error si la conversión falla
            return null;
        }
    }

    /**
     * Crea/actualiza activo desde columnas del mismo Excel de inversión.
     * Columnas: categoria, provincia, direccion, referencia_catastral (+ ciudad, lat, lng, referencia_activo opcionales).
     */
    private function createOrUpdateActiveFromRow(array $row): ?Active
    {
        $name = substr((string) ($row['activo'] ?? $row['nombre'] ?? ''), 0, 250);
        if ($name === '') {
            return null;
        }

        $active = null;
        if (!empty($row['referencia_activo'])) {
            $active = Active::find($row['referencia_activo']);
        }
        if (!$active) {
            $active = Active::where('name', $name)->first();
        }
        if (!$active) {
            $active = new Active();
            if (!empty($row['referencia_activo'])) {
                $active->id = $row['referencia_activo'];
            }
        }

        $active->name = $name;
        $active->active_category_id = $this->resolveCategoryId($row['categoria'] ?? null);
        $active->address = substr((string) ($row['direccion'] ?? ''), 0, 250);
        $active->city = substr((string) ($row['ciudad'] ?? ''), 0, 250);
        $active->province_id = $this->resolveProvinceId($row['provincia'] ?? null);
        $active->active_condition_id = $active->active_condition_id ?: 2;
        $active->refund = $active->refund ?? 0;
        if (isset($row['area']) && $row['area'] !== null && $row['area'] !== '') {
            $active->area = $row['area'];
        } elseif (!$active->area) {
            $active->area = 0;
        }

        if (!empty($row['referencia_catastral'] ?? null)) {
            $active->cadastral_reference = substr((string) $row['referencia_catastral'], 0, 50);
        }

        if (!empty($row['lat'] ?? null) && !empty($row['lng'] ?? null)) {
            $active->lat = $row['lat'];
            $active->lng = $row['lng'];
        }

        $active->save();
        EnrichActiveLocationJob::enqueue($active->id);

        $this->logImport('Activo upsert desde import inversion: '.$active->id.'-'.$active->name);

        return $active;
    }

    private function logImport(string $message): void
    {
        $dir = storage_path('logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(
            $dir.'/importauctions'.date('d-m-y').'.log',
            date('d/m/Y H:i:s').'-'.$message.PHP_EOL,
            FILE_APPEND
        );
    }

    private function resolveCategoryId($categoria): int
    {
        $name = strtolower(trim((string) $categoria));
        // IDs alineados con Oportunalia (+ alias de nombres cortos de Valtum).
        $map = [
            'viviendas' => 24,
            'vivienda' => 24,
            'naves industriales' => 25,
            'nave / industrial' => 25,
            'nave industrial' => 25,
            'garajes' => 26,
            'garaje' => 26,
            'garaje / trastero' => 26,
            'trasteros' => 27,
            'trastero' => 27,
            'locales' => 28,
            'local' => 28,
            'local comercial' => 28,
            'lotes de mobiliario' => 29,
            'aplicaciones informáticas' => 30,
            'aplicaciones informaticas' => 30,
            'derechos de cobro y créditos' => 31,
            'derechos de cobro y creditos' => 31,
            'maquinaria' => 32,
            'mobiliario de oficina' => 33,
            'solares' => 34,
            'solar' => 34,
            'solar / terreno' => 34,
            'terreno' => 34,
            'vehículos' => 35,
            'vehiculos' => 35,
            'obras de arte y antigüedades' => 38,
            'obras de arte y antiguedades' => 38,
            'unidad productiva' => 39,
            'oficinas' => 40,
            'oficina' => 40,
            'rústica' => 42,
            'rustica' => 42,
            'edificio' => 43,
            'otro' => 43,
            'otros' => 43,
        ];
        return $map[$name] ?? 43;
    }

    private function resolveProvinceId($provincia): int
    {
        $raw = strtolower(trim((string) $provincia));
        if ($raw === '') {
            return $this->defaultProvinceId();
        }

        // Alias de nombres habituales en Excel hacia el nombre canónico en BD.
        $aliases = [
            'la coruña' => 'a coruña',
            'coruña' => 'a coruña',
            'alava' => 'álava',
            'avila' => 'ávila',
            'caceres' => 'cáceres',
            'cadiz' => 'cádiz',
            'castellon' => 'castellón',
            'cordoba' => 'córdoba',
            'guipuzcoa' => 'guipúzcoa',
            'gipuzkoa' => 'guipúzcoa',
            'jaen' => 'jaén',
            'leon' => 'león',
            'malaga' => 'málaga',
            'almeria' => 'almería',
            'tenerife' => 'santa cruz de tenerife',
            'islas baleares' => 'illes balears',
            'baleares' => 'illes balears',
            'bizkaia' => 'vizcaya',
        ];
        $name = $aliases[$raw] ?? $raw;

        $map = $this->provinceLookup();
        if (isset($map[$name])) {
            return $map[$name];
        }

        // Fallback sin tildes
        $folded = $this->foldAccents($name);
        foreach ($map as $key => $id) {
            if ($this->foldAccents($key) === $folded) {
                return $id;
            }
        }

        return $this->defaultProvinceId();
    }

    /** @return array<string,int> */
    private function provinceLookup(): array
    {
        if ($this->provinceNameToId !== null) {
            return $this->provinceNameToId;
        }
        $this->provinceNameToId = [];
        foreach (Province::query()->get(['id', 'name']) as $p) {
            $key = strtolower(trim((string) $p->name));
            $this->provinceNameToId[$key] = (int) $p->id;
        }
        return $this->provinceNameToId;
    }

    private function defaultProvinceId(): int
    {
        $map = $this->provinceLookup();
        return $map['madrid'] ?? (int) (reset($map) ?: 1);
    }

    private function foldAccents(string $value): string
    {
        $from = ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'];
        $to   = ['a', 'e', 'i', 'o', 'u', 'u', 'n'];
        return str_replace($from, $to, $value);
    }
}
