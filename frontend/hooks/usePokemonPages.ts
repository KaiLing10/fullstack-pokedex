import { useInfiniteQuery } from "@tanstack/react-query";

import { fetchPokemonPage } from "@/lib/api/pokemons";
import { nextPageParam } from "@/lib/pagination";
import { shouldRetry } from "@/lib/retry";

export const PAGE_SIZE = 24;

export function usePokemonPages(search: string) {
  return useInfiniteQuery({
    queryKey: ["pokemons", { search, limit: PAGE_SIZE }],
    queryFn: ({ pageParam, signal }) =>
      fetchPokemonPage({ page: pageParam, limit: PAGE_SIZE, search, signal }),
    initialPageParam: 1,
    getNextPageParam: (lastPage, allPages) => nextPageParam(lastPage, allPages, PAGE_SIZE),
    // Pokémon do not change during a visit; refetching would reload every loaded page in turn.
    staleTime: Infinity,
    retry: shouldRetry,
    // The API is usually on this machine, so a browser that thinks it is offline may still reach
    // it; "online" would pause the request with nothing on screen.
    networkMode: "always",
  });
}
