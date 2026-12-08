<?php

namespace Tests\Feature;

use App\Pokedex\PokeApiClient;
use App\Pokedex\UpstreamUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PokeApiClientTest extends TestCase
{
    private const LIST_URL = 'pokeapi.co/api/v2/pokemon?*';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        // Retries in the list request wait with Sleep, so the tests need not really wait.
        Sleep::fake();
    }

    /**
     * Red without: withHeaders(), connectTimeout() or timeout() in configure(), or the
     * configure() call inside details()' pool.
     */
    public function test_every_request_asks_for_gzip_and_has_timeouts(): void
    {
        $seen = [];
        Http::fake(function (Request $request, array $options) use (&$seen) {
            $seen[] = [$request->header('Accept-Encoding'), $options['timeout'] ?? null, $options['connect_timeout'] ?? null];

            return str_contains($request->url(), '?')
                ? Http::response($this->listBody(2, ['bulbasaur', 'ivysaur']))
                : Http::response(['name' => 'x']);
        });

        $client = new PokeApiClient;
        $client->details($client->listPage(2, 0));

        $this->assertCount(3, $seen);
        foreach ($seen as $request) {
            $this->assertSame([['gzip'], 4, 2], $request);
        }
    }

    /**
     * Red without: the limit/offset query in fetchList().
     */
    public function test_requests_the_list_page_with_limit_and_offset(): void
    {
        Http::fake([self::LIST_URL => Http::response($this->listBody(100, $this->names(10), 20))]);

        (new PokeApiClient)->listPage(10, 20);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://pokeapi.co/api/v2/pokemon?limit=10&offset=20');
    }

    /**
     * Red without: retry() in configure().
     */
    public function test_retries_a_server_error_once(): void
    {
        Http::fake([self::LIST_URL => Http::sequence()->pushStatus(503)->push($this->listBody(1, ['bulbasaur']))]);

        $entries = (new PokeApiClient)->listPage(1, 0);

        $this->assertSame('bulbasaur', $entries[0]['name']);
        Http::assertSentCount(2);
    }

    /**
     * Red without: 'retry_delay_ms' => 200 in config/services.php.
     */
    public function test_waits_200_ms_before_retrying(): void
    {
        $delays = [];
        Http::fake([
            self::LIST_URL => Http::sequence()->pushStatus(503)->push($this->listBody(1, ['bulbasaur'])),
            'pokeapi.co/api/v2/pokemon/1/' => function (Request $request, array $options) use (&$delays) {
                $delays[] = $options['delay'] ?? 0;

                return count($delays) === 1 ? Http::response('', 503) : Http::response(['name' => 'bulbasaur']);
            },
        ]);

        $client = new PokeApiClient;
        $client->details($client->listPage(1, 0));

        // The list request waits with Sleep; detail requests in the pool pass the wait to Guzzle.
        Sleep::assertSequence([Sleep::usleep(200_000)]);
        $this->assertSame([0, 200], $delays);
    }

    /**
     * Red without: 'attempts' => 2 in config/services.php (more attempts = more requests).
     */
    public function test_gives_up_after_the_second_server_error(): void
    {
        Http::fake([self::LIST_URL => Http::response('', 500)]);

        $this->assertUpstreamFailure(fn () => (new PokeApiClient)->listPage(1, 0));

        Http::assertSentCount(2);
    }

    /**
     * Red without: the ConnectionException branch in isWorthRetrying().
     */
    public function test_retries_a_failed_connection(): void
    {
        Http::fake([self::LIST_URL => Http::sequence()->pushFailedConnection()->pushFailedConnection()]);

        $this->assertUpstreamFailure(fn () => (new PokeApiClient)->listPage(1, 0));

        Http::assertSentCount(2);
    }

    /**
     * Red without: the 500/502/503/504 list in isWorthRetrying().
     */
    #[DataProvider('statusesNotWorthRetrying')]
    public function test_does_not_retry_client_errors(int $status): void
    {
        Http::fake([self::LIST_URL => Http::response('<html>blocked</html>', $status)]);

        $this->assertUpstreamFailure(fn () => (new PokeApiClient)->listPage(1, 0));

        Http::assertSentCount(1);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function statusesNotWorthRetrying(): array
    {
        return ['400' => [400], '403 (Cloudflare block)' => [403], '404' => [404], '429' => [429]];
    }

    /**
     * Red without: the is_array($body) check in getJson().
     */
    public function test_rejects_a_successful_response_that_is_not_json(): void
    {
        Http::fake([self::LIST_URL => Http::response('<html>Just a moment...</html>', 200)]);

        $this->assertUpstreamFailure(fn () => (new PokeApiClient)->listPage(1, 0));

        Http::assertSentCount(1);
    }

    /**
     * Each case is red without the check named in its key, in fetchList().
     *
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('listsWithTheWrongShape')]
    public function test_rejects_a_list_with_the_wrong_shape(array $body): void
    {
        Http::fake([self::LIST_URL => Http::response($body)]);

        $this->assertUpstreamFailure(fn () => (new PokeApiClient)->listPage(1, 0));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function listsWithTheWrongShape(): array
    {
        $entry = ['name' => 'bulbasaur', 'url' => 'https://pokeapi.co/api/v2/pokemon/1/'];

        return [
            'is_int($count): count as a string' => [['count' => '1', 'results' => [$entry]]],
            'is_array($results): results missing (else a 500)' => [['count' => 1]],
            // A keyed results object would be cached and later returned as a JSON object.
            'array_is_list($results): results keyed' => [['count' => 1, 'results' => ['x' => $entry]]],
        ];
    }

    /**
     * Red without: the count($entries) !== $expected check in listPage().
     */
    public function test_rejects_a_short_page_in_the_middle_of_the_list(): void
    {
        Http::fake([self::LIST_URL => Http::response($this->listBody(1351, $this->names(23)))]);

        $this->assertUpstreamFailure(fn () => (new PokeApiClient)->listPage(24, 0));
    }

    /**
     * Red without: min($limit, ...) in listPage().
     */
    public function test_accepts_a_full_page_in_the_middle_of_the_list(): void
    {
        Http::fake([self::LIST_URL => Http::response($this->listBody(1351, $this->names(24)))]);

        $this->assertCount(24, (new PokeApiClient)->listPage(24, 0));
    }

    /**
     * Red if the expected size ignores the total (`$count - $offset`) in listPage().
     */
    public function test_accepts_the_short_last_page(): void
    {
        Http::fake([self::LIST_URL => Http::response($this->listBody(30, $this->names(6), 24))]);

        $this->assertCount(6, (new PokeApiClient)->listPage(24, 24));
    }

    /**
     * Red without: max(0, ...) in listPage().
     */
    public function test_accepts_an_empty_page_past_the_end(): void
    {
        Http::fake([self::LIST_URL => Http::response($this->listBody(30, [], 48))]);

        $this->assertSame([], (new PokeApiClient)->listPage(24, 48));
    }

    /**
     * Each case is red without the check named in its key, in checkedEntry().
     *
     * @param  array<string, mixed>  $entry
     */
    #[DataProvider('entriesOutsidePokeApi')]
    public function test_rejects_list_entries_that_do_not_look_like_pokeapi(array $entry): void
    {
        Http::fake([self::LIST_URL => Http::response(['count' => 1, 'results' => [$entry]])]);

        $this->assertUpstreamFailure(fn () => (new PokeApiClient)->listPage(1, 0));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function entriesOutsidePokeApi(): array
    {
        $url = 'https://pokeapi.co/api/v2/pokemon/1/';

        return [
            'url prefix: other host' => [['name' => 'bulbasaur', 'url' => 'https://example.com/api/v2/pokemon/1/']],
            'url prefix: not a pokemon URL' => [['name' => 'bulbasaur', 'url' => 'https://pokeapi.co/api/v2/item/1/']],
            'name pattern: uppercase' => [['name' => 'Bulbasaur', 'url' => $url]],
            'name pattern \z: trailing newline' => [['name' => "bulbasaur\n", 'url' => $url]],
            'is_string($name): integer name' => [['name' => 25, 'url' => $url]],
        ];
    }

    /**
     * Red without: rtrim() in baseUrl().
     */
    public function test_accepts_a_base_url_with_a_trailing_slash(): void
    {
        config(['services.pokeapi.base_url' => 'https://pokeapi.co/api/v2/']);
        Http::fake([self::LIST_URL => Http::response($this->listBody(1, ['bulbasaur']))]);

        $this->assertCount(1, (new PokeApiClient)->listPage(1, 0));
    }

    /**
     * Red without: the is_array($body) check in decodeDetail() (a TypeError otherwise), or
     * the HttpClientException branch (the failed connection would be thrown, not reported).
     */
    public function test_details_keeps_successes_and_reports_each_failure(): void
    {
        // Counted by hand: Laravel does not record failed connections made inside a pool.
        $sent = [];
        Http::fake(function (Request $request) use (&$sent) {
            $id = (int) basename($request->url());
            $sent[$id] = ($sent[$id] ?? 0) + 1;

            return match ($id) {
                1 => Http::response(['name' => 'bulbasaur']),
                2 => Http::response('', 404),
                3 => Http::response('{"name": "venus', 200),
                4 => Http::failedConnection()($request),
            };
        });

        $details = (new PokeApiClient)->details($this->entries(['bulbasaur', 'ivysaur', 'venusaur', 'charmander']));

        $this->assertSame(['bulbasaur', 'ivysaur', 'venusaur', 'charmander'], array_keys($details));
        $this->assertSame(['name' => 'bulbasaur'], $details['bulbasaur']);
        $this->assertInstanceOf(UpstreamUnavailableException::class, $details['ivysaur']);
        $this->assertInstanceOf(UpstreamUnavailableException::class, $details['venusaur']);
        $this->assertInstanceOf(UpstreamUnavailableException::class, $details['charmander']);
        $this->assertInstanceOf(ConnectionException::class, $details['charmander']->getPrevious());
        // The 404 and the cut-off body are not retried; the failed connection is, once.
        ksort($sent);
        $this->assertSame([1 => 1, 2 => 1, 3 => 1, 4 => 2], $sent);
    }

    /**
     * Red without: narrowing decodeDetail()'s catch to HttpClientException (a request no fake
     * matches would otherwise pass as an ordinary 502).
     */
    public function test_details_lets_errors_that_are_not_http_failures_through(): void
    {
        Http::fake(['pokeapi.co/api/v2/pokemon/1/' => Http::response(['name' => 'bulbasaur'])]);

        $this->expectException(StrayRequestException::class);

        (new PokeApiClient)->details($this->entries(['bulbasaur', 'ivysaur']));
    }

    /**
     * Red without: the configure() call inside details()' pool (no retry there otherwise).
     */
    public function test_details_retries_a_server_error_once(): void
    {
        Http::fake(['pokeapi.co/api/v2/pokemon/1/' => Http::sequence()->pushStatus(502)->push(['name' => 'bulbasaur'])]);

        $details = (new PokeApiClient)->details($this->entries(['bulbasaur']));

        $this->assertSame(['name' => 'bulbasaur'], $details['bulbasaur']);
        Http::assertSentCount(2);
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
     * @param  list<string>  $names
     * @return array{count: int, next: null, previous: null, results: list<array{name: string, url: string}>}
     */
    private function listBody(int $count, array $names, int $offset = 0): array
    {
        return [
            'count' => $count,
            'next' => null,
            'previous' => null,
            'results' => $this->entries($names, $offset),
        ];
    }

    /**
     * @param  list<string>  $names
     * @return list<array{name: string, url: string}>
     */
    private function entries(array $names, int $offset = 0): array
    {
        return array_map(
            fn (string $name, int $i) => ['name' => $name, 'url' => 'https://pokeapi.co/api/v2/pokemon/'.($offset + $i + 1).'/'],
            $names,
            array_keys($names),
        );
    }

    /**
     * @return list<string>
     */
    private function names(int $count): array
    {
        return $count === 0 ? [] : array_map(fn (int $i) => "pokemon-{$i}", range(1, $count));
    }
}
