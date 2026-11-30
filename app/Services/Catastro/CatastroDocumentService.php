<?php

namespace App\Services\Catastro;

use App\Models\Active;

/**
 * Punto de extensión para fases futuras (PDF, extracción de datos, enriquecimiento).
 * No implementado en este encargo; reservado para no acoplar lógica en CatastroLinkService.
 */
class CatastroDocumentService
{
    public function downloadPropertySheet(Active $active): ?string
    {
        // Fase futura: descargar PDF de la ficha del bien inmueble desde la sede del Catastro.
        return null;
    }

    public function extractPropertyData(Active $active): ?array
    {
        // Fase futura: parsear datos estructurados (superficie, uso, año...) desde PDF o API.
        return null;
    }
}
