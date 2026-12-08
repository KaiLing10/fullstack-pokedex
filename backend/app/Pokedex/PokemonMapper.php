<?php

namespace App\Pokedex;

use UnexpectedValueException;

/**
 * Turns one PokeAPI `/pokemon/{name}` payload into the summary our API returns.
 */
class PokemonMapper
{
    /**
     * @param  array<mixed>  $detail  Decoded JSON of a PokeAPI Pokémon detail.
     * @return array{name: string, image: string|null, types: list<string>, height: int, weight: int}
     *
     * @throws UnexpectedValueException When a field the summary needs is missing or has the wrong type.
     */
    public function toSummary(array $detail): array
    {
        $name = $detail['name'] ?? null;
        if (! is_string($name) || $name === '') {
            throw new UnexpectedValueException('name is missing or not a string');
        }

        $height = $detail['height'] ?? null;
        if (! is_int($height)) {
            throw new UnexpectedValueException('height is missing or not an integer');
        }

        $weight = $detail['weight'] ?? null;
        if (! is_int($weight)) {
            throw new UnexpectedValueException('weight is missing or not an integer');
        }

        return [
            'name' => $name,
            'image' => $this->image($detail['sprites'] ?? null),
            'types' => $this->typeNames($detail['types'] ?? null),
            'height' => $height,
            'weight' => $weight,
        ];
    }

    private function image(mixed $sprites): ?string
    {
        if (! is_array($sprites)) {
            return null;
        }

        $candidates = [
            $sprites['other']['official-artwork']['front_default'] ?? null,
            $sprites['front_default'] ?? null,
        ];

        foreach ($candidates as $url) {
            // The browser loads this URL directly, so anything but https is dropped.
            if (is_string($url) && str_starts_with($url, 'https://')) {
                return $url;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function typeNames(mixed $types): array
    {
        if (! is_array($types) || ! array_is_list($types)) {
            throw new UnexpectedValueException('types is missing or not a list');
        }

        foreach ($types as $entry) {
            if (! is_array($entry) || ! is_int($entry['slot'] ?? null) || ! is_string($entry['type']['name'] ?? null)) {
                throw new UnexpectedValueException('types has an entry without a slot or a type name');
            }
        }

        // The slot is the type's rank (1 = primary); sort by it rather than trust the array order.
        usort($types, fn (array $a, array $b): int => $a['slot'] <=> $b['slot']);

        return array_map(fn (array $entry): string => $entry['type']['name'], $types);
    }
}
