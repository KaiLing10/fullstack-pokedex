import { focusManager, InfiniteQueryObserver, QueryClient } from "@tanstack/react-query";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

import { PAGE_SIZE, pokemonPagesOptions } from "./usePokemonPages";

const FULL_PAGE = Array.from({ length: PAGE_SIZE }, (_, index) => ({
  name: `pokemon-${index}`,
  image: null,
  types: ["normal"],
  height: 1,
  weight: 1,
}));

let client: QueryClient;

beforeEach(() => {
  vi.stubEnv("NEXT_PUBLIC_API_BASE_URL", "http://api.test");
  client = new QueryClient();
  client.mount();
});

afterEach(() => {
  client.unmount();
  client.clear();
  focusManager.setFocused(undefined);
  vi.unstubAllEnvs();
  vi.unstubAllGlobals();
});

describe("pokemonPagesOptions", () => {
  // Red with staleTime: Infinity: the failed page marks the query invalidated, so a tab switch
  // would request page 1 again and hide the failed page's "Try again". (Coming back online does
  // not refetch at all: networkMode "always" turns refetchOnReconnect off.)
  it("keeps a failed next page as it is when the window regains focus", async () => {
    const fetchMock = vi.fn<typeof fetch>(async (input) =>
      new URL(String(input)).searchParams.get("page") === "1"
        ? Response.json(FULL_PAGE)
        : new Response(null, { status: 500 }),
    );
    vi.stubGlobal("fetch", fetchMock);
    const observer = new InfiniteQueryObserver(client, pokemonPagesOptions(""));
    const unsubscribe = observer.subscribe(() => {});

    await vi.waitFor(() => expect(observer.getCurrentResult().data?.pages).toHaveLength(1));
    await observer.fetchNextPage();
    expect(observer.getCurrentResult().isFetchNextPageError).toBe(true);

    focusManager.setFocused(false);
    focusManager.setFocused(true);
    await new Promise((resolve) => setTimeout(resolve, 20));

    expect(fetchMock).toHaveBeenCalledTimes(2);
    expect(observer.getCurrentResult().isFetchNextPageError).toBe(true);
    unsubscribe();
  });

  // Red without `retry: shouldRetry`. Here the default would be no retry at all (TanStack does not
  // retry outside a browser), but in a browser it is three, so this test is the only thing that
  // shows the option is wired in. The retry waits TanStack's default 1 s.
  it("retries a dropped connection once, then fails", async () => {
    const fetchMock = vi.fn<typeof fetch>(async () => {
      throw new TypeError("Failed to fetch");
    });
    vi.stubGlobal("fetch", fetchMock);

    await expect(client.fetchInfiniteQuery(pokemonPagesOptions(""))).rejects.toMatchObject({
      kind: "network",
    });
    expect(fetchMock).toHaveBeenCalledTimes(2);
  });

  // Red without `search` in the query key: every search would share one cache entry, and with
  // staleTime "static" a new search would show the previous results without asking the API.
  it("keeps each search in its own cache entry", async () => {
    const fetchMock = vi.fn<typeof fetch>(async () => Response.json([]));
    vi.stubGlobal("fetch", fetchMock);

    await client.fetchInfiniteQuery(pokemonPagesOptions(""));
    await client.fetchInfiniteQuery(pokemonPagesOptions("pika"));

    expect(fetchMock).toHaveBeenCalledTimes(2);
    expect(new URL(String(fetchMock.mock.calls[1][0])).searchParams.get("search")).toBe("pika");
  });
});
