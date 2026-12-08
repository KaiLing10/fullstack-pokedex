<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListPokemonsRequest;
use App\Pokedex\PokemonCatalog;
use Illuminate\Http\JsonResponse;

class PokemonController extends Controller
{
    public function __invoke(ListPokemonsRequest $request, PokemonCatalog $catalog): JsonResponse
    {
        $validated = $request->validated();

        // `??`, not validated('page', 1): a present-but-null key would return null.
        $page = (int) ($validated['page'] ?? 1);
        $limit = (int) ($validated['limit'] ?? 24);

        return response()->json($catalog->page($page, $limit, $validated['search'] ?? null));
    }
}
