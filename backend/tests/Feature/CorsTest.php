<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CorsTest extends TestCase
{
    private const FRONTEND = 'http://localhost:3000';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * The browser hides a response without this header, so the frontend would see a network
     * error instead of the 422 or 502 body. Red without the allowed_origins line in config/cors.php.
     */
    #[DataProvider('responsesTheFrontendMustRead')]
    public function test_the_frontend_origin_may_read_every_response(string $query, int $upstreamStatus, int $status): void
    {
        Http::fake(['pokeapi.co/*' => Http::response(['count' => 0, 'results' => []], $upstreamStatus)]);

        $this->getJson('/api/pokemons'.$query, ['Origin' => self::FRONTEND])
            ->assertStatus($status)
            ->assertHeader('Access-Control-Allow-Origin', self::FRONTEND);
    }

    /**
     * @return array<string, array{string, int, int}>
     */
    public static function responsesTheFrontendMustRead(): array
    {
        return [
            '200' => ['', 200, 200],
            '422' => ['?limit=51', 200, 422],
            '502' => ['', 503, 502],
        ];
    }

    /**
     * The app must work whether it is opened as localhost or 127.0.0.1.
     * Red without splitting FRONTEND_ORIGINS on commas in config/cors.php.
     */
    public function test_the_frontend_on_127_0_0_1_is_allowed_too(): void
    {
        Http::fake(['pokeapi.co/*' => Http::response(['count' => 0, 'results' => []])]);

        $this->getJson('/api/pokemons', ['Origin' => 'http://127.0.0.1:3000'])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:3000');
    }

    /**
     * Without the header a browser on any other site cannot read the response.
     * Red if allowed_origins goes back to '*'.
     */
    public function test_another_origin_is_not_allowed(): void
    {
        Http::fake(['pokeapi.co/*' => Http::response(['count' => 0, 'results' => []])]);

        $this->getJson('/api/pokemons', ['Origin' => 'https://example.com'])
            ->assertOk()
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    /**
     * Red without: 'allowed_methods' => ['GET'] in config/cors.php.
     */
    public function test_preflight_allows_only_get(): void
    {
        $response = $this->call('OPTIONS', '/api/pokemons', server: [
            'HTTP_ORIGIN' => self::FRONTEND,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'DELETE',
        ]);

        $response->assertNoContent();
        $this->assertSame('GET', $response->headers->get('Access-Control-Allow-Methods'));
    }
}
