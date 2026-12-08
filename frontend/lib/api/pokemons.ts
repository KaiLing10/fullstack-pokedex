import { apiBaseUrl } from "@/lib/config";

import { ApiError, type ApiErrorKind } from "./errors";
import { parsePokemonList, type Pokemon } from "./parse";

/** Above the backend's worst case for a page of 50 (about 25 s). */
export const REQUEST_TIMEOUT_MS = 30_000;

type FetchPokemonPageOptions = {
  page: number;
  limit: number;
  /** Already normalised; "" means no search. */
  search: string;
  /** Aborted when the query is cancelled (new search, unmount). */
  signal: AbortSignal;
  timeoutMs?: number;
};

export async function fetchPokemonPage({
  page,
  limit,
  search,
  signal,
  timeoutMs = REQUEST_TIMEOUT_MS,
}: FetchPokemonPageOptions): Promise<Pokemon[]> {
  const url = pageUrl(page, limit, search);
  const timeout = AbortSignal.timeout(timeoutMs);
  const requestSignal = AbortSignal.any([signal, timeout]);

  let response: Response;

  // Only fetch() sits in this try, so a bug further down is never reported as a network error.
  try {
    response = await fetch(url, {
      headers: { Accept: "application/json" },
      signal: requestSignal,
    });
  } catch (error) {
    throw transferError(error, signal, timeout, "network", url);
  }

  if (!response.ok) {
    throw new ApiError(
      kindForStatus(response.status),
      `GET ${url} returned ${response.status}.`,
    );
  }

  let body: unknown;

  // The body is still downloading here, so a cancel or the timeout can interrupt it too.
  try {
    body = await response.json();
  } catch (error) {
    // A connection that breaks off mid-body rejects with a TypeError, as fetch() does; only bad JSON
    // is a SyntaxError (both seen in Chrome, 2026-12-08). Anything else stays unexpected.
    const kind = error instanceof TypeError ? "network" : "unexpected";
    throw transferError(error, signal, timeout, kind, url);
  }

  const pokemons = parsePokemonList(body);

  if (pokemons === null) {
    throw new ApiError(
      "unexpected",
      `GET ${url} returned a body that is not a list of Pokémon.`,
    );
  }

  return pokemons;
}

function pageUrl(page: number, limit: number, search: string): string {
  const baseUrl = apiBaseUrl();

  if (baseUrl === undefined) {
    throw new ApiError(
      "unexpected",
      "NEXT_PUBLIC_API_BASE_URL is not set, so the Pokémon API cannot be called.",
    );
  }

  const params = new URLSearchParams({ page: String(page), limit: String(limit) });

  if (search !== "") {
    params.set("search", search);
  }

  return `${baseUrl}/api/pokemons?${params}`;
}

/**
 * A cancelled query keeps its own abort error: TanStack Query has already settled it, and turning
 * it into a network or timeout error would report a failure that did not happen.
 */
function transferError(
  error: unknown,
  querySignal: AbortSignal,
  timeout: AbortSignal,
  otherwise: ApiErrorKind,
  url: string,
): unknown {
  if (querySignal.aborted) {
    return error;
  }

  if (timeout.aborted) {
    return new ApiError("timeout", `GET ${url} timed out.`, { cause: error });
  }

  return new ApiError(otherwise, `GET ${url} failed.`, { cause: error });
}

function kindForStatus(status: number): ApiErrorKind {
  if (status === 422) {
    return "validation";
  }

  // 502 is PokeAPI failing behind the backend; 429 could come from a rate limit added later.
  if (status === 429 || status >= 500) {
    return "server";
  }

  return "unexpected";
}
