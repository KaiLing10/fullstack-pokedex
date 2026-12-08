<?php

namespace Tests\Unit;

use App\Pokedex\PokemonMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

class PokemonMapperTest extends TestCase
{
    private const ARTWORK = 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/2.png';

    private const SPRITE = 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/2.png';

    /**
     * Red without: the `return [...]` field list in toSummary().
     */
    public function test_maps_a_detail_payload_to_the_contract_fields(): void
    {
        $summary = (new PokemonMapper)->toSummary($this->ivysaur());

        $this->assertSame([
            'name' => 'ivysaur',
            'image' => self::ARTWORK,
            'types' => ['grass', 'poison'],
            'height' => 10,
            'weight' => 130,
        ], $summary);
    }

    /**
     * Red without: the usort() by slot in typeNames().
     */
    public function test_orders_types_by_slot(): void
    {
        $detail = $this->ivysaur();
        $detail['types'] = array_reverse($detail['types']);

        $summary = (new PokemonMapper)->toSummary($detail);

        $this->assertSame(['grass', 'poison'], $summary['types']);
    }

    /**
     * Red without: the `$sprites['front_default']` candidate in image().
     */
    public function test_falls_back_to_the_default_sprite_without_artwork(): void
    {
        $detail = $this->ivysaur();
        $detail['sprites']['other']['official-artwork']['front_default'] = null;

        $summary = (new PokemonMapper)->toSummary($detail);

        $this->assertSame(self::SPRITE, $summary['image']);
    }

    /**
     * Red without: the final `return null` in image() (a TypeError otherwise).
     */
    public function test_image_is_null_when_no_sprite_exists(): void
    {
        $detail = $this->ivysaur();
        $detail['sprites']['other']['official-artwork']['front_default'] = null;
        $detail['sprites']['front_default'] = null;

        $summary = (new PokemonMapper)->toSummary($detail);

        $this->assertNull($summary['image']);
    }

    /**
     * Red without: the `str_starts_with($url, 'https://')` check in image().
     */
    public function test_skips_image_urls_that_are_not_https(): void
    {
        $detail = $this->ivysaur();
        $detail['sprites']['other']['official-artwork']['front_default'] = 'http://example.com/2.png';

        $summary = (new PokemonMapper)->toSummary($detail);

        $this->assertSame(self::SPRITE, $summary['image']);
    }

    /**
     * Each case is red without the check named in its key.
     *
     * @param  callable(array<mixed>): array<mixed>  $break
     */
    #[DataProvider('invalidPayloads')]
    public function test_rejects_payloads_without_the_fields_the_summary_needs(callable $break): void
    {
        $this->expectException(UnexpectedValueException::class);

        (new PokemonMapper)->toSummary($break($this->ivysaur()));
    }

    /**
     * @return array<string, array{callable(array<mixed>): array<mixed>}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'name check: missing' => [function (array $d) {
                unset($d['name']);

                return $d;
            }],
            'name check: empty' => [fn (array $d) => ['name' => ''] + $d],
            'height check: null' => [fn (array $d) => ['height' => null] + $d],
            'weight check: string' => [fn (array $d) => ['weight' => '130'] + $d],
            'types list check: missing' => [function (array $d) {
                unset($d['types']);

                return $d;
            }],
            'types list check: keyed object' => [fn (array $d) => ['types' => ['a' => $d['types'][0]]] + $d],
            'types entry check: no slot' => [fn (array $d) => ['types' => [['type' => ['name' => 'grass']]]] + $d],
            'types entry check: no type name' => [fn (array $d) => ['types' => [['slot' => 1, 'type' => []]]] + $d],
        ];
    }

    /**
     * Trimmed from the live PokeAPI response for ivysaur (2026-12-08).
     *
     * @return array<string, mixed>
     */
    private function ivysaur(): array
    {
        return [
            'name' => 'ivysaur',
            'height' => 10,
            'weight' => 130,
            'sprites' => [
                'front_default' => self::SPRITE,
                'other' => [
                    'official-artwork' => ['front_default' => self::ARTWORK],
                ],
            ],
            'types' => [
                ['slot' => 1, 'type' => ['name' => 'grass', 'url' => 'https://pokeapi.co/api/v2/type/12/']],
                ['slot' => 2, 'type' => ['name' => 'poison', 'url' => 'https://pokeapi.co/api/v2/type/4/']],
            ],
        ];
    }
}
