<?php

namespace App\Pokedex;

use Illuminate\Support\Facades\Cache;
use UnexpectedValueException;

/**
 * Builds one page of Pokémon summaries, using the cache where it can and PokeAPI where it must.
 *
 * Only complete, valid data is cached; a failure is never cached, so the next request tries again.
 */
class PokemonCatalog
{
    public function __construct(
        private readonly PokeApiClient $client,
        private readonly PokemonMapper $mapper,
    ) {}

    /**
     * @param  string|null  $search  Already normalised to PokeAPI's name format; null = no search.
     * @return list<array{name: string, image: string|null, types: list<string>, height: int, weight: int}>
     *
     * @throws UpstreamUnavailableException
     */
    public function page(int $page, int $limit, ?string $search = null): array
    {
        $offset = ($page - 1) * $limit;

        $entries = $search === null
            ? $this->rememberUnlessEmpty(
                "pokeapi:v1:list:{$limit}:{$offset}",
                fn () => $this->client->listPage($limit, $offset),
            )
            : array_slice($this->matching($search), $offset, $limit);

        return $this->summaries($entries);
    }

    /**
     * Index entries whose name contains the search term, in PokeAPI's order.
     *
     * @return list<array{name: string, url: string}>
     *
     * @throws UpstreamUnavailableException
     */
    private function matching(string $search): array
    {
        $index = $this->rememberUnlessEmpty('pokeapi:v1:index', fn () => $this->client->index());

        return array_values(array_filter($index, fn (array $entry) => str_contains($entry['name'], $search)));
    }

    /**
     * Like Cache::remember(), except that an empty result is not stored: empty results are
     * never cached (an empty list page just means past the end).
     *
     * @param  callable(): list<array{name: string, url: string}>  $fetch
     * @return list<array{name: string, url: string}>
     *
     * @throws UpstreamUnavailableException
     */
    private function rememberUnlessEmpty(string $key, callable $fetch): array
    {
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $entries = $fetch();
        if ($entries !== []) {
            Cache::put($key, $entries, $this->ttl());
        }

        return $entries;
    }

    /**
     * @param  list<array{name: string, url: string}>  $entries
     * @return list<array{name: string, image: string|null, types: list<string>, height: int, weight: int}>
     *
     * @throws UpstreamUnavailableException
     */
    private function summaries(array $entries): array
    {
        if ($entries === []) {
            return [];
        }

        $summaries = [];
        foreach ($entries as $entry) {
            $cached = Cache::get($this->summaryKey($entry['name']));
            if (is_array($cached)) {
                $summaries[$entry['name']] = $cached;
            }
        }

        $missing = array_values(array_filter($entries, fn (array $entry) => ! isset($summaries[$entry['name']])));
        $failures = [];

        if ($missing !== []) {
            foreach ($this->client->details($missing) as $name => $detail) {
                $summary = $this->summarise($name, $detail);
                if ($summary instanceof UpstreamUnavailableException) {
                    $failures[] = $summary;

                    continue;
                }

                // Cached before the page fails as a whole, so a retry only fetches what failed.
                Cache::put($this->summaryKey($name), $summary, $this->ttl());
                $summaries[$name] = $summary;
            }
        }

        if ($failures !== []) {
            throw new UpstreamUnavailableException(sprintf(
                '%d of %d details failed. First: %s', count($failures), count($missing), $failures[0]->getMessage(),
            ), previous: $failures[0]);
        }

        // Rebuilt from the list, so cached and freshly fetched items keep PokeAPI's order.
        return array_map(fn (array $entry) => $summaries[$entry['name']], $entries);
    }

    /**
     * @param  array<mixed>|UpstreamUnavailableException  $detail
     * @return array{name: string, image: string|null, types: list<string>, height: int, weight: int}|UpstreamUnavailableException
     */
    private function summarise(string $name, array|UpstreamUnavailableException $detail): array|UpstreamUnavailableException
    {
        if ($detail instanceof UpstreamUnavailableException) {
            return $detail;
        }

        try {
            $summary = $this->mapper->toSummary($detail);
        } catch (UnexpectedValueException $e) {
            return new UpstreamUnavailableException("Detail for {$name} is invalid: {$e->getMessage()}", previous: $e);
        }

        // The summary is cached under the list name; another Pokémon's payload would show
        // a wrong card under that name for 24 h.
        if ($summary['name'] !== $name) {
            return new UpstreamUnavailableException("Detail for {$name} is for {$summary['name']}.");
        }

        return $summary;
    }

    private function summaryKey(string $name): string
    {
        return "pokeapi:v1:pokemon:{$name}";
    }

    private function ttl(): int
    {
        return config('services.pokeapi.cache_ttl');
    }
}
