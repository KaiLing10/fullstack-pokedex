<?php

namespace Tests\Feature;

use App\Pokedex\PokemonCatalog;
use App\Pokedex\UpstreamUnavailableException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PokemonCatalogTest extends TestCase
{
    private const NAMES = ['bulbasaur', 'ivysaur', 'venusaur', 'charmander', 'charmeleon'];

    /**
     * Paths requested from the fake PokeAPI. Kept by hand: Laravel does not record a pool
     * request that fails without a response (e.g. a failed connection).
     *
     * @var list<string>
     */
    private array $requested = [];

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * Red without: the final array_map() in summaries() (keys would be names, not a list).
     */
    public function test_returns_the_page_as_a_list_of_summaries(): void
    {
        $this->fakePokeApi();

        $page = app(PokemonCatalog::class)->page(1, 2);

        $this->assertSame([$this->summary('bulbasaur', 1), $this->summary('ivysaur', 2)], $page);
    }

    /**
     * Red without: $offset = ($page - 1) * $limit in page().
     */
    public function test_asks_for_the_offset_of_the_requested_page(): void
    {
        $this->fakePokeApi();

        app(PokemonCatalog::class)->page(2, 2);

        $this->assertContains('pokemon?limit=2&offset=2', $this->sent());
    }

    /**
     * Red without: either Cache::put() (list page or summary).
     */
    public function test_a_repeated_page_is_served_from_the_cache(): void
    {
        $this->fakePokeApi();
        $catalog = app(PokemonCatalog::class);

        $first = $catalog->page(1, 2);
        $second = $catalog->page(1, 2);

        $this->assertSame($first, $second);
        $this->assertSame(['pokemon/1/', 'pokemon/2/', 'pokemon?limit=2&offset=0'], $this->sent());
    }

    /**
     * Red without: the `$entries !== []` guard in rememberUnlessEmpty().
     */
    public function test_an_empty_page_past_the_end_is_not_cached(): void
    {
        $this->fakePokeApi();
        $catalog = app(PokemonCatalog::class);

        $this->assertSame([], $catalog->page(10, 2));
        $this->assertSame([], $catalog->page(10, 2));

        $this->assertSame(['pokemon?limit=2&offset=18', 'pokemon?limit=2&offset=18'], $this->sent());
    }

    /**
     * Red without: rebuilding the result from the list order at the end of summaries().
     */
    public function test_keeps_list_order_when_some_items_were_cached(): void
    {
        $this->fakePokeApi();
        Cache::put('pokeapi:v1:pokemon:ivysaur', $this->summary('ivysaur', 2), 60);
        Cache::put('pokeapi:v1:pokemon:charmander', $this->summary('charmander', 4), 60);

        $page = app(PokemonCatalog::class)->page(1, 5);

        $this->assertSame(self::NAMES, array_column($page, 'name'));
        $this->assertSame(['pokemon/1/', 'pokemon/3/', 'pokemon/5/', 'pokemon?limit=5&offset=0'], $this->sent());
    }

    /**
     * Red without: the $failures check before the return in summaries(), or the Cache::put()
     * of each success before it (the retry would fetch bulbasaur again).
     */
    public function test_one_failed_detail_fails_the_page_but_keeps_the_others_cached(): void
    {
        $ivysaur = Http::sequence()->pushStatus(404)->push($this->detail('ivysaur', 2));
        $this->fakePokeApi(['ivysaur' => $ivysaur]);
        $catalog = app(PokemonCatalog::class);

        $this->assertUpstreamFailure(fn () => $catalog->page(1, 2));
        $this->assertSame(['pokemon/1/', 'pokemon/2/', 'pokemon?limit=2&offset=0'], $this->sent());

        $page = $catalog->page(1, 2);

        $this->assertSame(['bulbasaur', 'ivysaur'], array_column($page, 'name'));
        // Only the failed detail was fetched again; the list page and bulbasaur came from the cache.
        $this->assertSame(['pokemon/1/', 'pokemon/2/', 'pokemon/2/', 'pokemon?limit=2&offset=0'], $this->sent());
    }

    /**
     * Red without: the UnexpectedValueException catch in summarise() (it would escape as a 500).
     */
    public function test_a_payload_the_mapper_rejects_fails_the_page_and_is_not_cached(): void
    {
        $this->fakePokeApi(['bulbasaur' => fn () => Http::response(['name' => 'bulbasaur'])]);
        $catalog = app(PokemonCatalog::class);

        $this->assertUpstreamFailure(fn () => $catalog->page(1, 1));
        $this->assertUpstreamFailure(fn () => $catalog->page(1, 1));

        $this->assertSame(['pokemon/1/', 'pokemon/1/', 'pokemon?limit=1&offset=0'], $this->sent());
        $this->assertNull(Cache::get('pokeapi:v1:pokemon:bulbasaur'));
    }

    /**
     * Red without: the `$summary['name'] !== $name` check in summarise().
     */
    public function test_a_detail_for_another_pokemon_fails_the_page_and_is_not_cached(): void
    {
        $this->fakePokeApi(['bulbasaur' => fn () => Http::response($this->detail('ivysaur', 2))]);

        $this->assertUpstreamFailure(fn () => app(PokemonCatalog::class)->page(1, 1));

        $this->assertNull(Cache::get('pokeapi:v1:pokemon:bulbasaur'));
    }

    /**
     * A fake PokeAPI serving self::NAMES; $details overrides the response for a name.
     *
     * @param  array<string, callable(Request): mixed>  $details
     */
    private function fakePokeApi(array $details = []): void
    {
        Http::fake(function (Request $request) use ($details) {
            $url = $request->url();
            $this->requested[] = str_replace('https://pokeapi.co/api/v2/', '', $url);
            if (str_contains($url, '/pokemon?')) {
                return Http::response($this->listBody((int) $request['limit'], (int) $request['offset']));
            }

            $id = (int) basename($url);
            $name = self::NAMES[$id - 1];

            return isset($details[$name]) ? $details[$name]($request) : Http::response($this->detail($name, $id));
        });
    }

    /**
     * Requests sent so far, sorted (the pool's order is not part of the contract).
     *
     * @return list<string>
     */
    private function sent(): array
    {
        $paths = $this->requested;
        sort($paths);

        return $paths;
    }

    private function assertUpstreamFailure(callable $call): void
    {
        try {
            $call();
        } catch (UpstreamUnavailableException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Expected an UpstreamUnavailableException.');
    }

    /**
     * @return array<string, mixed>
     */
    private function listBody(int $limit, int $offset): array
    {
        $results = [];
        foreach (array_slice(self::NAMES, $offset, $limit, preserve_keys: true) as $index => $name) {
            $results[] = ['name' => $name, 'url' => 'https://pokeapi.co/api/v2/pokemon/'.($index + 1).'/'];
        }

        return ['count' => count(self::NAMES), 'next' => null, 'previous' => null, 'results' => $results];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(string $name, int $id): array
    {
        return [
            'name' => $name,
            'height' => $id * 10,
            'weight' => $id * 100,
            'sprites' => [
                'front_default' => null,
                'other' => ['official-artwork' => ['front_default' => $this->artwork($id)]],
            ],
            'types' => [['slot' => 1, 'type' => ['name' => 'grass']]],
        ];
    }

    /**
     * @return array{name: string, image: string, types: list<string>, height: int, weight: int}
     */
    private function summary(string $name, int $id): array
    {
        return ['name' => $name, 'image' => $this->artwork($id), 'types' => ['grass'], 'height' => $id * 10, 'weight' => $id * 100];
    }

    private function artwork(int $id): string
    {
        return "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$id}.png";
    }
}
