<?php

namespace App\Pokedex;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The only class that talks to PokeAPI.
 *
 * Every request goes through configure(), so all of them share the same compression,
 * timeouts and retry rule; every answer is checked before it leaves this class.
 */
class PokeApiClient
{
    /**
     * Above PokeAPI's total, so one request returns every name (1351 entries, ~12 KB gzipped,
     * checked live 2026-12-08).
     */
    private const INDEX_LIMIT = 100000;

    /**
     * Every Pokémon's name and URL, for searching by name (PokeAPI has only exact lookup).
     *
     * @return list<array{name: string, url: string}>
     *
     * @throws UpstreamUnavailableException
     */
    public function index(): array
    {
        // listPage()'s completeness check then means "every entry PokeAPI counts".
        return $this->listPage(self::INDEX_LIMIT, 0);
    }

    /**
     * One page of PokeAPI's Pokémon list.
     *
     * @return list<array{name: string, url: string}>
     *
     * @throws UpstreamUnavailableException
     */
    public function listPage(int $limit, int $offset): array
    {
        [$count, $entries] = $this->fetchList($limit, $offset);

        // A short page in the middle of the list would read as "end of list" to the client.
        $expected = min($limit, max(0, $count - $offset));
        if (count($entries) !== $expected) {
            throw new UpstreamUnavailableException(sprintf(
                'List page at offset %d has %d entries, expected %d.', $offset, count($entries), $expected,
            ));
        }

        return $entries;
    }

    /**
     * Fetches the details of many Pokémon at once.
     *
     * One failure does not throw: each name maps to its decoded payload or to the exception
     * that says why it failed, so the caller can still keep the ones that worked.
     *
     * @param  list<array{name: string, url: string}>  $entries
     * @return array<string, array<mixed>|UpstreamUnavailableException>
     */
    public function details(array $entries): array
    {
        $results = Http::pool(function (Pool $pool) use ($entries): void {
            foreach ($entries as $entry) {
                $this->configure($pool->as($entry['name']))->get($entry['url']);
            }
        }, config('services.pokeapi.concurrency'));

        $details = [];
        foreach ($entries as $entry) {
            $details[$entry['name']] = $this->decodeDetail($entry['name'], $results[$entry['name']] ?? null);
        }

        return $details;
    }

    /**
     * @return array{int, list<array{name: string, url: string}>}
     *
     * @throws UpstreamUnavailableException
     */
    private function fetchList(int $limit, int $offset): array
    {
        $body = $this->getJson('pokemon', ['limit' => $limit, 'offset' => $offset]);

        $count = $body['count'] ?? null;
        $results = $body['results'] ?? null;
        if (! is_int($count) || ! is_array($results) || ! array_is_list($results)) {
            throw new UpstreamUnavailableException('List response has no count or no results list.');
        }

        return [$count, array_map($this->checkedEntry(...), $results)];
    }

    /**
     * Only names and URLs shaped like PokeAPI's own pass, so a bad payload cannot make us
     * request an arbitrary URL.
     *
     * @return array{name: string, url: string}
     *
     * @throws UpstreamUnavailableException
     */
    private function checkedEntry(mixed $entry): array
    {
        $name = is_array($entry) ? ($entry['name'] ?? null) : null;
        $url = is_array($entry) ? ($entry['url'] ?? null) : null;

        // \z, not $: $ would also accept a trailing newline.
        $validName = is_string($name) && preg_match('/\A[a-z0-9-]+\z/', $name) === 1;
        $validUrl = is_string($url) && str_starts_with($url, $this->baseUrl().'/pokemon/');
        if (! $validName || ! $validUrl) {
            throw new UpstreamUnavailableException('List entry has an unexpected name or URL.');
        }

        return ['name' => $name, 'url' => $url];
    }

    /**
     * @param  array<string, int>  $query
     * @return array<mixed>
     *
     * @throws UpstreamUnavailableException
     */
    private function getJson(string $path, array $query): array
    {
        try {
            $response = $this->configure(Http::baseUrl($this->baseUrl()))->get($path, $query);
        } catch (HttpClientException $e) {
            throw new UpstreamUnavailableException("Request to {$path} failed: {$e->getMessage()}", previous: $e);
        }

        // A 2xx body can still be an HTML page or cut off; json() gives null for both.
        $body = $response->successful() ? $response->json() : null;
        if (! is_array($body)) {
            throw new UpstreamUnavailableException("{$path} returned status {$response->status()} without a JSON body.");
        }

        return $body;
    }

    /**
     * @return array<mixed>|UpstreamUnavailableException
     */
    private function decodeDetail(string $name, mixed $result): array|UpstreamUnavailableException
    {
        if ($result instanceof HttpClientException) {
            return new UpstreamUnavailableException("Detail for {$name} failed: {$result->getMessage()}", previous: $result);
        }

        // Anything else is a bug (or an unfaked request in a test), not PokeAPI failing: let it surface.
        if ($result instanceof Throwable) {
            throw $result;
        }

        // A timeout or broken transfer after the headers arrived comes back from the pool as a
        // 2xx Response with a cut-off body (and is not retried), so the body has to decode too.
        $body = $result instanceof Response && $result->successful() ? $result->json() : null;
        if (! is_array($body)) {
            // null is what the pool returns for a final redirect.
            $status = $result instanceof Response ? "status {$result->status()}" : 'a redirect or no response';

            return new UpstreamUnavailableException("Detail for {$name} returned {$status} without a JSON body.");
        }

        return $body;
    }

    private function configure(PendingRequest $request): PendingRequest
    {
        $settings = config('services.pokeapi');

        return $request
            // Without this header Guzzle sends no Accept-Encoding at all and PokeAPI answers
            // uncompressed: about 284 KB per detail instead of about 7 KB.
            ->withHeaders(['Accept-Encoding' => 'gzip'])
            ->connectTimeout($settings['connect_timeout'])
            ->timeout($settings['timeout'])
            // throw: true makes the final failure an exception, never a failed Response.
            ->retry($settings['attempts'], $settings['retry_delay_ms'], $this->isWorthRetrying(...), throw: true);
    }

    /**
     * Retry only what a second attempt can fix: no connection or no answer in time, or a
     * PokeAPI server error. A 4xx (429 included) or a bad body would come back the same.
     */
    private function isWorthRetrying(?Throwable $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return true;
        }

        return $exception instanceof RequestException
            && in_array($exception->response->status(), [500, 502, 503, 504], true);
    }

    private function baseUrl(): string
    {
        return rtrim(config('services.pokeapi.base_url'), '/');
    }
}
