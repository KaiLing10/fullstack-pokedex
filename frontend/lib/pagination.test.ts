import { describe, expect, it } from "vitest";

import type { Pokemon } from "@/lib/api/parse";

import { flattenUnique, nextPageParam } from "./pagination";

function pokemon(name: string): Pokemon {
  return { name, image: null, types: ["normal"], height: 1, weight: 1 };
}

describe("nextPageParam", () => {
  // Red without the length check: the list would keep asking past the end.
  it("stops after a page shorter than the page size", () => {
    expect(nextPageParam([1, 2], [[1, 2, 3], [1, 2]], 3)).toBeUndefined();
    expect(nextPageParam([], [[]], 3)).toBeUndefined();
  });

  // Red if the next page number is not pages + 1.
  it("asks for the following page after a full page", () => {
    expect(nextPageParam([1, 2, 3], [[1, 2, 3], [4, 5, 6]], 3)).toBe(3);
  });
});

describe("flattenUnique", () => {
  // Red without the seen check: two cards would share a React key.
  it("keeps the first appearance of a repeated name, in page order", () => {
    const pages = [
      [pokemon("bulbasaur"), pokemon("ivysaur")],
      [pokemon("ivysaur"), pokemon("venusaur")],
    ];

    expect(flattenUnique(pages).map(({ name }) => name)).toEqual([
      "bulbasaur",
      "ivysaur",
      "venusaur",
    ]);
  });
});
