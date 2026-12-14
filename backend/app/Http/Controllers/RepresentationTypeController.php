<?php

namespace App\Http\Controllers;

use App\Models\Province;
use App\Models\RepresentationType;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class RepresentationTypeController extends ApiController
{
    public function list(Request $request)
    {
        $this->ensureDefaultRepresentationTypes();
        $this->code = ResponseAlias::HTTP_OK;
        $representationType=RepresentationType::all();
        $this->response=$representationType;
        $this->total=$representationType->count();
        return $this->sendResponse();
    }

    /**
     * Valtum / fresh DBs may not seed lookup rows; align with Oportunalia (1 = Individual, 2 = Empresa).
     */
    private function ensureDefaultRepresentationTypes(): void
    {
        foreach ([1 => 'Individual', 2 => 'Empresa'] as $id => $name) {
            $row = RepresentationType::query()->find($id);
            if (!$row) {
                $row = new RepresentationType();
                $row->id = $id;
                $row->name = $name;
                $row->save();
                continue;
            }
            if ($row->name !== $name) {
                $row->name = $name;
                $row->save();
            }
        }
    }
}
