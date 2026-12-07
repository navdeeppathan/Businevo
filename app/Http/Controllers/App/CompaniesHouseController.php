<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Services\CompaniesHouseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompaniesHouseController extends Controller
{
    public function __construct(private readonly CompaniesHouseService $ch) {}

    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->get('q', ''));
        if ($query === '') {
            return response()->json(['mode' => 'demo', 'dissolved_count' => 0, 'items' => []]);
        }

        return response()->json(
            $this->ch->search($query, $request->boolean('show_dissolved'))
        );
    }

    public function show(string $companyNumber): JsonResponse
    {
        $profile = $this->ch->getCompanyProfile($companyNumber);
        abort_if(! $profile, 404, 'Company not found in Companies House.');

        return response()->json($profile);
    }
}
