<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SearchPokemonsTest extends TestCase
{
    /** A slice of PokeAPI's index, in PokeAPI's order. */
    private const INDEX = ['pikachu', 'raichu', 'mr-mime', 'farfetchd', 'mime-jr', 'pikachu-rock-star', 'type-null', 'mr-rime'];

    private const INDEX_QUERY = 'pokemon?limit=100000&offset=0';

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
     * The same cases as the frontend's search test (decision D22), except that each side checks
     * its own trim with a no-break space in its own way.
     * Each key names what it guards: a step of ListPokemonsRequest::normaliseSearch(), the
     * catalog's substring match, or (for "no match") an empty result.
     *
     * @param  list<string>  $expected
     */
    #[DataProvider('searches')]
    public function test_search_input_is_normalised_then_matched_as_a_substring(string $input, array $expected): void
    {
        $this->fakePokeApi();

        $response = $this->getJson('/api/pokemons?search='.rawurlencode($input));

        $response->assertOk();
        $this->assertSame($expected, array_column($response->json(), 'name'));
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function searches(): array
    {
        return [
            'period removed: Mr. Mime' => ['Mr. Mime', ['mr-mime']],
            'apostrophe removed: Farfetch\'d' => ["Farfetch'd", ['farfetchd']],
            'curly apostrophe removed: Farfetch’d' => ['Farfetch’d', ['farfetchd']],
            'colon removed: Type: Null' => ['Type: Null', ['type-null']],
            'lowercase, whitespace run to one hyphen (edges trimmed by middleware)' => ['  MR   Mime ', ['mr-mime']],
            'trim after punctuation removal: . mime' => ['. mime', ['mr-mime', 'mime-jr']],
            'Str::trim: no-break space exposed by punctuation removal' => [".\u{00A0}mime", ['mr-mime', 'mime-jr']],
            '/u: a no-break space inside becomes a hyphen' => ["mr\u{00A0}mime", ['mr-mime']],
            'lowercase: partial and mixed case' => ['PiKa', ['pikachu', 'pikachu-rock-star']],
            'hyphen typed directly' => ['mr-mime', ['mr-mime']],
            'substring match keeps PokeAPI order' => ['chu', ['pikachu', 'raichu', 'pikachu-rock-star']],
            'no match' => ['zzz', []],
        ];
    }

    /**
     * Red without: `$search === '' ? null` in normaliseSearch() (it would search for "").
     */
    public function test_input_that_normalises_to_nothing_lists_everything(): void
    {
        $this->fakePokeApi();

        $this->getJson('/api/pokemons?limit=2&search='.rawurlencode(' .:\' '))->assertOk();

        $this->assertSame(['pokemon/1/', 'pokemon/2/', 'pokemon?limit=2&offset=0'], $this->sent());
    }

    /**
     * Each case is red without the rule named in its key.
     */
    #[DataProvider('invalidSearches')]
    public function test_rejects_invalid_searches_without_calling_pokeapi(string $query): void
    {
        $this->getJson('/api/pokemons?'.$query)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['search']);

        Http::assertNothingSent();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSearches(): array
    {
        return [
            'regex: other punctuation' => ['search=pika%21'],
            'regex: accented letter' => ['search=flab%C3%A9b%C3%A9'],
            'max:30 after normalising' => ['search='.str_repeat('a', 31)],
            'is_string guard: array (else a 500)' => ['search[]=pika'],
        ];
    }

    /**
     * Red without: array_slice($this->matching($search), $offset, $limit) in page().
     */
    public function test_pages_through_the_matches(): void
    {
        $this->fakePokeApi();

        $pages = array_map(
            fn (int $page) => array_column($this->getJson("/api/pokemons?search=i&limit=3&page={$page}")->json(), 'name'),
            [1, 2, 3],
        );

        $this->assertSame([
            ['pikachu', 'raichu', 'mr-mime'],
            ['mime-jr', 'pikachu-rock-star', 'mr-rime'],
            [],
        ], $pages);
    }

    /**
     * Red without: the Cache::put() in rememberUnlessEmpty() for the index.
     */
    public function test_the_index_is_fetched_once_for_many_searches(): void
    {
        $this->fakePokeApi();

        $this->getJson('/api/pokemons?search=zzz')->assertOk();
        $this->getJson('/api/pokemons?search=yyy')->assertOk();

        $this->assertSame([self::INDEX_QUERY], $this->sent());
    }

    /**
     * Red without: the completeness check in PokeApiClient::listPage(), which index() reuses.
     */
    public function test_an_incomplete_index_is_a_502_and_is_not_cached(): void
    {
        $this->fakePokeApi(count: count(self::INDEX) + 1);

        $this->getJson('/api/pokemons?search=pika')->assertStatus(502);
        $this->getJson('/api/pokemons?search=pika')->assertStatus(502);

        $this->assertSame([self::INDEX_QUERY, self::INDEX_QUERY], $this->sent());
    }

    /**
     * A fake PokeAPI serving self::INDEX; $count overrides the total it reports.
     */
    private function fakePokeApi(?int $count = null): void
    {
        Http::fake(function (Request $request) use ($count) {
            $url = $request->url();
            $this->requested[] = str_replace('https://pokeapi.co/api/v2/', '', $url);

            if (str_contains($url, '/pokemon?')) {
                $results = [];
                foreach (array_slice(self::INDEX, (int) $request['offset'], (int) $request['limit'], preserve_keys: true) as $i => $name) {
                    $results[] = ['name' => $name, 'url' => 'https://pokeapi.co/api/v2/pokemon/'.($i + 1).'/'];
                }

                return Http::response(['count' => $count ?? count(self::INDEX), 'results' => $results]);
            }

            $name = self::INDEX[(int) basename($url) - 1];

            return Http::response([
                'name' => $name,
                'height' => 1,
                'weight' => 1,
                'sprites' => ['front_default' => null],
                'types' => [['slot' => 1, 'type' => ['name' => 'normal']]],
            ]);
        });
    }

    /**
     * @return list<string>
     */
    private function sent(): array
    {
        $paths = $this->requested;
        sort($paths);

        return $paths;
    }
}
