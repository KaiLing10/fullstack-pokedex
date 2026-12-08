"use client";

import { useEffect, useRef, type ReactNode } from "react";

import { useInView } from "@/hooks/useInView";
import { usePokemonPages } from "@/hooks/usePokemonPages";
import { deriveListState, type ListFooter, type ListState } from "@/lib/listState";

import { ActionButton } from "./ActionButton";
import { PokemonCard, PokemonCardSkeleton } from "./PokemonCard";

const RETRYABLE_ERROR = "Couldn't load Pokémon. Please try again.";
const OTHER_ERROR = "Something went wrong while loading Pokémon.";
// Three columns only from 1280 px: at 1024 px the middle column leaves ~175 px per card and cuts off
// names as short as "Charmander".
const GRID = "grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3";

// Starts the next page while the end of the list is still most of a screen away.
const PRELOAD_MARGIN = "0px 0px 600px 0px";

// A second call while the page loads reuses that request instead of cancelling and restarting it.
const LOAD_MORE = { cancelRefetch: false };

// One row of the grid: the second card shows from two columns, the third from three.
const SKELETON_ROW = ["flex", "hidden sm:flex", "hidden xl:flex"];

type Props = {
  /** Normalised; "" lists every Pokémon. */
  search: string;
  onClearSearch?: () => void;
};

export function PokemonList({ search, onClearSearch }: Props) {
  const query = usePokemonPages(search);
  const { fetchNextPage, refetch } = query;
  const state = deriveListState({
    pages: query.data?.pages,
    error: query.error,
    isFetchingNextPage: query.isFetchingNextPage,
    isFetchNextPageError: query.isFetchNextPageError,
    hasNextPage: query.hasNextPage,
  });
  const [sentinelRef, isSentinelInView] = useInView(PRELOAD_MARGIN);
  const listRef = useRef<HTMLDivElement>(null);
  const footerRef = useRef<HTMLDivElement>(null);
  const canLoadMore = state.kind === "list" && state.footer.kind === "idle";

  // Re-runs when a page finishes, so a screen taller than the list keeps loading until it is full.
  useEffect(() => {
    if (canLoadMore && isSentinelInView) {
      void fetchNextPage(LOAD_MORE);
    }
  }, [canLoadMore, isSentinelInView, fetchNextPage]);

  const clearSearchButton =
    search !== "" && onClearSearch !== undefined ? (
      <ActionButton onClick={onClearSearch}>Clear search</ActionButton>
    ) : null;

  // Each "Try again" disappears as soon as it is pressed. Focus moves to a container that stays, so
  // it does not fall back to <body> and send a screen reader to the top of the page.
  function handleRetryFirstPage() {
    listRef.current?.focus({ preventScroll: true });
    void refetch();
  }

  function handleRetryNextPage() {
    footerRef.current?.focus({ preventScroll: true });
    void fetchNextPage(LOAD_MORE);
  }

  return (
    <>
      {/* Outside the busy container: screen readers hold back changes inside one. */}
      <p role="status" className="sr-only">
        {announcement(state, search)}
      </p>
      <div
        ref={listRef}
        tabIndex={-1}
        aria-busy={state.kind === "loading"}
        className="outline-none"
      >
        {renderState()}
      </div>
    </>
  );

  function renderState(): ReactNode {
    switch (state.kind) {
      case "loading":
        return (
          <ul className={GRID}>
            {Array.from({ length: 6 }, (_, index) => (
              <PokemonCardSkeleton key={index} />
            ))}
          </ul>
        );
      case "error":
        return (
          <Message text={state.isRetryable ? RETRYABLE_ERROR : OTHER_ERROR}>
            {state.isRetryable ? (
              <ActionButton onClick={handleRetryFirstPage}>Try again</ActionButton>
            ) : (
              clearSearchButton
            )}
          </Message>
        );
      case "empty":
        return <Message text={emptyText(search)}>{clearSearchButton}</Message>;
      case "list":
        return (
          <>
            <ul className={GRID}>
              {state.pokemons.map((pokemon) => (
                <PokemonCard key={pokemon.name} pokemon={pokemon} />
              ))}
            </ul>
            <div ref={footerRef} tabIndex={-1} className="outline-none">
              {renderFooter(state.footer)}
            </div>
          </>
        );
      default:
        return assertNever(state);
    }
  }

  function renderFooter(footer: ListFooter): ReactNode {
    switch (footer.kind) {
      case "loadingMore":
        return (
          <ul className={`${GRID} mt-4`}>
            {SKELETON_ROW.map((display) => (
              <PokemonCardSkeleton key={display} display={display} />
            ))}
          </ul>
        );
      case "loadMoreError":
        return (
          <Message text={footer.isRetryable ? RETRYABLE_ERROR : OTHER_ERROR}>
            {footer.isRetryable && (
              <ActionButton onClick={handleRetryNextPage}>Try again</ActionButton>
            )}
          </Message>
        );
      case "end":
        return <Message text={search === "" ? "That's all of them." : "That's every match."} />;
      case "idle":
        return <div ref={sentinelRef} aria-hidden="true" className="h-px" />;
      default:
        return assertNever(footer);
    }
  }
}

function Message({ text, children }: { text: string; children?: ReactNode }) {
  return (
    <div className="flex flex-col items-center gap-3 py-8 text-center text-sm">
      <p>{text}</p>
      {children}
    </div>
  );
}

function emptyText(search: string): string {
  return search === "" ? "No Pokémon found." : `No Pokémon match "${search}".`;
}

function announcement(state: ListState, search: string): string {
  switch (state.kind) {
    case "loading":
      return "Loading Pokémon…";
    case "error":
      return state.isRetryable ? RETRYABLE_ERROR : OTHER_ERROR;
    case "empty":
      return emptyText(search);
    case "list":
      return listAnnouncement(state.footer, state.pokemons.length);
    default:
      return assertNever(state);
  }
}

function listAnnouncement(footer: ListFooter, count: number): string {
  switch (footer.kind) {
    case "loadMoreError":
      return footer.isRetryable ? RETRYABLE_ERROR : OTHER_ERROR;
    // Cleared while a page loads, so "Try again" is not answered with the old count as if the
    // page had arrived; the new count is announced when it does.
    case "loadingMore":
      return "";
    case "end":
    case "idle":
      return `${count} Pokémon loaded.`;
    default:
      return assertNever(footer);
  }
}

function assertNever(value: never): never {
  throw new Error(`Unhandled state: ${JSON.stringify(value)}`);
}
