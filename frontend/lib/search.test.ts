import { describe, expect, it } from "vitest";

import { normaliseSearch } from "./search";

describe("normaliseSearch", () => {
  // Same cases as the backend's SearchPokemonsTest, except the no-break-space trim, which each side
  // checks in its own way; each case is red without its own step.
  it.each([
    ["Mr. Mime", "mr-mime"],
    ["Farfetch'd", "farfetchd"],
    ["Farfetch’d", "farfetchd"],
    ["Type: Null", "type-null"],
    ["  MR   Mime ", "mr-mime"],
    ["PiKaChU", "pikachu"],
    ["mr-mime", "mr-mime"],
    // Punctuation is removed before the trim, so the space left behind is trimmed too.
    [". mime", "mime"],
    [" mime ", "mime"],
    // Red if only plain spaces become a hyphen: the backend's /\s+/u takes a no-break space too.
    ["mr\u00a0mime", "mr-mime"],
  ])("normalises %j to %j", (input, term) => {
    expect(normaliseSearch(input)).toEqual({ kind: "valid", term });
  });

  // Red if the empty result is rejected: "..." or spaces should show the full list.
  it.each(["", "   ", "..."])("treats %j as no search", (input) => {
    expect(normaliseSearch(input)).toEqual({ kind: "valid", term: "" });
  });

  // Red without the character check.
  it.each(["pika!", "flabébé", "ポケモン"])("rejects %j", (input) => {
    expect(normaliseSearch(input)).toEqual({ kind: "invalid" });
  });

  // Red without the length check; the limit applies after normalising.
  it("rejects more than 30 characters after normalising", () => {
    expect(normaliseSearch("a".repeat(31))).toEqual({ kind: "invalid" });
    expect(normaliseSearch(`${"a".repeat(30)}...`)).toEqual({ kind: "valid", term: "a".repeat(30) });
  });
});
