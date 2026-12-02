<?php

namespace App\Services\Ffbb;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Thin wrapper around the FFBB data API (https://ffbb-api.desimone.fr).
 */
class FfbbClient
{
    protected function http(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('ffbb.base_url'), '/'))
            ->acceptJson()
            ->timeout(config('ffbb.timeout'))
            ->retry(2, 500, throw: false);
    }

    /**
     * Search clubs by name.
     *
     * @return array<int, array{id: string, name: string, code: ?string, city: ?string, logo_id: ?string, color: ?string}>
     */
    public function searchClubs(string $query): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return [];
        }

        $indexes = $this->http()->get('/api/v1/search', ['query' => $query])->throw()->json() ?? [];

        $hits = collect($indexes)->firstWhere('index_uid', 'ffbbserver_organismes')['hits'] ?? [];

        return collect($hits)
            ->map(fn (array $hit) => [
                'id' => (string) $hit['id'],
                'name' => $hit['nom'] ?? '',
                'code' => $hit['code'] ?? null,
                'city' => $hit['commune']['libelle'] ?? null,
                'logo_id' => $hit['logo']['id'] ?? null,
                'color' => $hit['logo']['gradient_color'] ?? null,
            ])
            ->values()
            ->all();
    }

    /** Full club sheet. */
    public function club(string $clubId): array
    {
        return $this->http()->get("/api/v1/club/{$clubId}")->throw()->json();
    }

    /** Teams the club has entered in competitions. */
    public function teams(string $clubId): array
    {
        return $this->http()->get("/api/v1/club/{$clubId}/teams")->throw()->json('teams') ?? [];
    }

    /**
     * Every match the API currently exposes for the club (all pages).
     * The API only keeps a short sliding window, so callers must store results.
     */
    public function matches(string $clubId): array
    {
        $limit = config('ffbb.page_size');
        $offset = 0;
        $all = [];

        do {
            $page = $this->http()
                ->get("/api/v1/club/{$clubId}/matches", ['limit' => $limit, 'offset' => $offset])
                ->throw()
                ->json();

            $batch = $page['matches'] ?? [];
            array_push($all, ...$batch);
            $offset += $limit;
            $hasMore = ($page['pagination']['has_more'] ?? false) && count($batch) > 0;
        } while ($hasMore && $offset < 5000);

        return $all;
    }

    /** Raw bytes of a logo/asset, or null when unavailable. */
    public function asset(string $assetId): ?string
    {
        $response = $this->http()->get("/api/v1/assets/{$assetId}");

        return $response->successful() ? $response->body() : null;
    }
}
