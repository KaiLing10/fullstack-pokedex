import { ApiError } from "@/lib/api/errors";
import type { Pokemon } from "@/lib/api/parse";
import { flattenUnique } from "@/lib/pagination";

/** The fields of TanStack Query's infinite query result that decide what the list shows. */
export type ListQuery = {
  pages: Pokemon[][] | undefined;
  error: Error | null;
  isFetchingNextPage: boolean;
  isFetchNextPageError: boolean;
  hasNextPage: boolean;
};

export type ListFooter =
  | { kind: "loadingMore" }
  | { kind: "loadMoreError"; isRetryable: boolean }
  | { kind: "end" }
  | { kind: "idle" };

export type ListState =
  | { kind: "loading" }
  | { kind: "error"; isRetryable: boolean }
  | { kind: "empty" }
  | { kind: "list"; pokemons: Pokemon[]; footer: ListFooter };

/**
 * Exactly one state, checked in a fixed order, so two rows (say an error and a spinner) can never
 * show at once.
 */
export function deriveListState(query: ListQuery): ListState {
  if (query.pages === undefined) {
    // TanStack clears the error when a fetch without data starts again, so a retry shows loading.
    return query.error === null
      ? { kind: "loading" }
      : { kind: "error", isRetryable: isRetryable(query.error) };
  }

  const pokemons = flattenUnique(query.pages);

  if (pokemons.length === 0) {
    return { kind: "empty" };
  }

  return { kind: "list", pokemons, footer: footerFor(query) };
}

/**
 * Loading wins over the error: "Try again" after a failed page is a new next-page fetch while the
 * old error is still set, and it should show as loading.
 */
function footerFor(query: ListQuery): ListFooter {
  if (query.isFetchingNextPage) {
    return { kind: "loadingMore" };
  }

  if (query.isFetchNextPageError && query.error !== null) {
    return { kind: "loadMoreError", isRetryable: isRetryable(query.error) };
  }

  return query.hasNextPage ? { kind: "idle" } : { kind: "end" };
}

/** Worth a "Try again": the same request may well work a moment later. */
function isRetryable(error: Error): boolean {
  return (
    error instanceof ApiError &&
    (error.kind === "network" || error.kind === "timeout" || error.kind === "server")
  );
}
