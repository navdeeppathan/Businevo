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

        if (! $profile) {
            return response()->json(['message' => 'Company not found in Companies House.'], 404);
        }

        if (! empty($profile['error'])) {
            return response()->json(['message' => $profile['error']], $profile['status_code'] ?? 502);
        }

        return response()->json($profile);
    }
}
