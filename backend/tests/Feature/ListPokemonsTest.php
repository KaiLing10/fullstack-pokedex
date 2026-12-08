<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ListPokemonsTest extends TestCase
{
    private const LIST_URL = 'pokeapi.co/api/v2/pokemon?*';

    private const ARTWORK = 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/2.png';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * Red without: the route in routes/api.php or the api: line in bootstrap/app.php.
     */
    public function test_returns_the_page_as_the_contract_describes(): void
    {
        Http::fake([
            self::LIST_URL => Http::response(['count' => 1351, 'results' => [
                ['name' => 'ivysaur', 'url' => 'https://pokeapi.co/api/v2/pokemon/2/'],
            ]]),
            'pokeapi.co/api/v2/pokemon/2/' => Http::response([
                'name' => 'ivysaur',
                'height' => 10,
                'weight' => 130,
                'sprites' => ['front_default' => null, 'other' => ['official-artwork' => ['front_default' => self::ARTWORK]]],
                'types' => [
                    ['slot' => 1, 'type' => ['name' => 'grass']],
                    ['slot' => 2, 'type' => ['name' => 'poison']],
                ],
            ]),
        ]);

        $response = $this->getJson('/api/pokemons?page=2&limit=1');

        $response->assertOk()->assertExactJson([[
            'name' => 'ivysaur',
            'image' => self::ARTWORK,
            'types' => ['grass', 'poison'],
            'height' => 10,
            'weight' => 130,
        ]]);
    }

    /**
     * Red without: `?? 1` or `?? 24` in PokemonController, or `nullable` in the rules
     * (an empty value would be a 422).
     */
    #[DataProvider('requestsThatUseTheDefaults')]
    public function test_missing_or_empty_parameters_use_page_1_and_limit_24(string $query): void
    {
        $this->fakeEmptyList();

        $this->getJson('/api/pokemons'.$query)->assertOk()->assertExactJson([]);

        $this->assertSentListQueries(['limit=24&offset=0']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function requestsThatUseTheDefaults(): array
    {
        return ['no parameters' => [''], 'empty parameters' => ['?page=&limit=']];
    }

    /**
     * Red if the controller passes anything but the validated page and limit to the catalog.
     */
    public function test_page_and_limit_set_the_offset(): void
    {
        $this->fakeEmptyList();

        $this->getJson('/api/pokemons?page=3&limit=10')->assertOk();

        $this->assertSentListQueries(['limit=10&offset=20']);
    }

    /**
     * Each case is red without the rule named in its key.
     */
    #[DataProvider('invalidParameters')]
    public function test_rejects_invalid_parameters_without_calling_pokeapi(string $query, string $field): void
    {
        $this->getJson('/api/pokemons?'.$query)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$field]);

        Http::assertNothingSent();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidParameters(): array
    {
        return [
            'page min:1' => ['page=0', 'page'],
            'page max:10000' => ['page=10001', 'page'],
            'page integer: word' => ['page=abc', 'page'],
            'page integer: decimal' => ['page=1.5', 'page'],
            'page integer: array' => ['page[]=1', 'page'],
            'limit min:1' => ['limit=0', 'limit'],
            'limit max:50' => ['limit=51', 'limit'],
            'limit integer: word' => ['limit=ten', 'limit'],
        ];
    }

    /**
     * Red without: shouldRenderJsonWhen() in bootstrap/app.php (Laravel would redirect back).
     */
    public function test_validation_errors_are_json_even_without_an_accept_header(): void
    {
        $this->get('/api/pokemons?limit=51')
            ->assertStatus(422)
            ->assertJson(['message' => 'The limit field must not be greater than 50.']);
    }

    /**
     * Red without: render() in UpstreamUnavailableException (it would be a 500).
     */
    public function test_returns_502_when_pokeapi_fails(): void
    {
        Http::fake([self::LIST_URL => Http::response('', 503)]);

        $this->getJson('/api/pokemons')
            ->assertStatus(502)
            ->assertExactJson(['message' => 'Could not load Pokémon data from PokeAPI. Please try again later.']);

        // The 503 was retried once; nothing else was requested.
        $this->assertSentListQueries(['limit=24&offset=0', 'limit=24&offset=0']);
    }

    private function fakeEmptyList(): void
    {
        Http::fake([self::LIST_URL => Http::response(['count' => 0, 'results' => []])]);
    }

    /**
     * @param  list<string>  $queries
     */
    private function assertSentListQueries(array $queries): void
    {
        $sent = Http::recorded()
            ->map(fn (array $pair) => str_replace('https://pokeapi.co/api/v2/pokemon?', '', $pair[0]->url()))
            ->all();

        $this->assertSame($queries, $sent);
    }
}
