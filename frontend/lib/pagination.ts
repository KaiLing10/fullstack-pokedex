import type { Pokemon } from "@/lib/api/parse";

/** A page shorter than the page size is the last one. */
export function nextPageParam(
  lastPage: readonly unknown[],
  allPages: readonly (readonly unknown[])[],
  pageSize: number,
): number | undefined {
  return lastPage.length < pageSize ? undefined : allPages.length + 1;
}

/**
 * If PokeAPI's order shifted between two page requests, a Pokémon can arrive twice; the name is the
 * React key, so only its first appearance is kept.
 */
export function flattenUnique(pages: readonly Pokemon[][]): Pokemon[] {
  const seen = new Set<string>();
  const pokemons: Pokemon[] = [];

  for (const pokemon of pages.flat()) {
    if (!seen.has(pokemon.name)) {
      seen.add(pokemon.name);
      pokemons.push(pokemon);
    }
  }

  return pokemons;
}
