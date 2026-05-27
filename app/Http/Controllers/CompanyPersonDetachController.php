<?php

namespace App\Http\Controllers;

use App\Models\CompanyPerson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyPersonDetachController extends Controller
{
    public function __invoke(Request $request, CompanyPerson $companyPerson): JsonResponse
    {
        $companyPerson->delete();

        return response()->json([
            'message' => 'Participante desvinculado da empresa com sucesso.',
            'company_person_id' => $companyPerson->id,
            'person_id' => $companyPerson->person_id,
            'company_id' => $companyPerson->company_id,
        ]);
    }
}
