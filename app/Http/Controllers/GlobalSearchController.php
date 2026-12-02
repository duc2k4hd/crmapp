<?php

namespace App\Http\Controllers;

use App\Domains\System\Services\GlobalSearchService;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function __construct(private readonly GlobalSearchService $searchService) {}

    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $query = (string) $request->query('q', '');

        return response()->json([
            'query' => $query,
            'groups' => $this->searchService->search($query, $user),
        ]);
    }
}
