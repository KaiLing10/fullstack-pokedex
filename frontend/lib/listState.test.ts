import { describe, expect, it } from "vitest";

import { ApiError, type ApiErrorKind } from "@/lib/api/errors";
import type { Pokemon } from "@/lib/api/parse";

import { deriveListState, type ListQuery } from "./listState";

function pokemon(name: string): Pokemon {
  return { name, image: null, types: ["normal"], height: 1, weight: 1 };
}

const PAGE = [pokemon("bulbasaur"), pokemon("ivysaur")];

function query(overrides: Partial<ListQuery> = {}): ListQuery {
  return {
    pages: undefined,
    error: null,
    isFetchingNextPage: false,
    isFetchNextPageError: false,
    hasNextPage: false,
    ...overrides,
  };
}

describe("deriveListState without data", () => {
  // Red if the no-data branch ignores the error.
  it("is loading while there is no data and no error", () => {
    expect(deriveListState(query())).toEqual({ kind: "loading" });
  });

  // Each case is red without its kind in isRetryable.
  it.each<[ApiErrorKind, boolean]>([
    ["network", true],
    ["timeout", true],
    ["server", true],
    ["validation", false],
    ["unexpected", false],
  ])("shows a %s error, retryable: %s", (kind, isRetryable) => {
    expect(deriveListState(query({ error: new ApiError(kind, "x") }))).toEqual({
      kind: "error",
      isRetryable,
    });
  });

  // Red without the instanceof check: only our client's errors carry a trusted kind.
  it("treats an error that is not an ApiError as not retryable", () => {
    const error = Object.assign(new Error("bug"), { kind: "network" });

    expect(deriveListState(query({ error }))).toEqual({
      kind: "error",
      isRetryable: false,
    });
  });
});

describe("deriveListState with data", () => {
  // Red without the empty check: an empty search would say "That's every match." with no cards.
  it("is empty when the first page is empty, not the end of a list", () => {
    expect(deriveListState(query({ pages: [[]], hasNextPage: false }))).toEqual({ kind: "empty" });
  });

  // Red if the flattened, de-duplicated list is not passed on.
  it("lists the Pokémon of every page, each once", () => {
    const state = deriveListState(
      query({ pages: [PAGE, [pokemon("ivysaur"), pokemon("venusaur")]], hasNextPage: true }),
    );

    expect(state.kind === "list" && state.pokemons.map(({ name }) => name)).toEqual([
      "bulbasaur",
      "ivysaur",
      "venusaur",
    ]);
  });

  // Red if the isFetchingNextPage check moves below the error check (both are true during "Try again").
  it("shows loading more while a failed next page is fetched again", () => {
    const state = deriveListState(
      query({
        pages: [PAGE],
        error: new ApiError("network", "down"),
        isFetchingNextPage: true,
        isFetchNextPageError: true,
        hasNextPage: true,
      }),
    );

    expect(state).toEqual({ kind: "list", pokemons: PAGE, footer: { kind: "loadingMore" } });
  });

  // Red without the isFetchNextPageError branch; the cards stay.
  it("keeps the cards and offers Try again when a next page fails", () => {
    const state = deriveListState(
      query({
        pages: [PAGE],
        error: new ApiError("server", "502"),
        isFetchNextPageError: true,
        hasNextPage: true,
      }),
    );

    expect(state).toEqual({
      kind: "list",
      pokemons: PAGE,
      footer: { kind: "loadMoreError", isRetryable: true },
    });
  });

  // Red if the footer error ignores isRetryable.
  it("offers no Try again when a next page fails in a way that will not change", () => {
    const state = deriveListState(
      query({
        pages: [PAGE],
        error: new ApiError("unexpected", "bad body"),
        isFetchNextPageError: true,
        hasNextPage: true,
      }),
    );

    expect(state.kind === "list" && state.footer).toEqual({
      kind: "loadMoreError",
      isRetryable: false,
    });
  });

  // Red without the hasNextPage check.
  it("is idle while more pages exist, and at the end when none do", () => {
    const idle = deriveListState(query({ pages: [PAGE], hasNextPage: true }));
    const end = deriveListState(query({ pages: [PAGE], hasNextPage: false }));

    expect(idle.kind === "list" && idle.footer).toEqual({ kind: "idle" });
    expect(end.kind === "list" && end.footer).toEqual({ kind: "end" });
  });
});
