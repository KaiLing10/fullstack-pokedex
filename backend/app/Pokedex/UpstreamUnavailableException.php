<?php

namespace App\Pokedex;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * PokeAPI could not give a complete, valid answer.
 *
 * The message says why, for the log; the client only ever sees the fixed 502 body.
 */
class UpstreamUnavailableException extends RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json(
            ['message' => 'Could not load Pokémon data from PokeAPI. Please try again later.'],
            502,
        );
    }
}
