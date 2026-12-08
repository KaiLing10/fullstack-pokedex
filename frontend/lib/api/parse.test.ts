import { describe, expect, it } from "vitest";

import { parsePokemonList } from "./parse";

const ARTWORK =
  "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/2.png";

function ivysaur(overrides: Record<string, unknown> = {}): Record<string, unknown> {
  return {
    name: "ivysaur",
    image: ARTWORK,
    types: ["grass", "poison"],
    height: 10,
    weight: 130,
    ...overrides,
  };
}

describe("parsePokemonList", () => {
  // Red if parsePokemon stops copying any of the five fields.
  it("keeps a valid list as it is", () => {
    expect(parsePokemonList([ivysaur(), ivysaur({ name: "venusaur", image: null })])).toEqual([
      { name: "ivysaur", image: ARTWORK, types: ["grass", "poison"], height: 10, weight: 130 },
      { name: "venusaur", image: null, types: ["grass", "poison"], height: 10, weight: 130 },
    ]);
  });

  it("keeps an empty list (past the end, or no match)", () => {
    expect(parsePokemonList([])).toEqual([]);
  });

  // Red without the Array.isArray(body) check.
  it.each([
    ["an object", { results: [] }],
    ["null", null],
    ["a string", "[]"],
  ])("rejects a body that is %s", (_label, body) => {
    expect(parsePokemonList(body)).toBeNull();
  });

  // Each case is red without its own condition in parsePokemon or isRecord / isStringList.
  it.each([
    ["an item that is null", null],
    ["a missing name", ivysaur({ name: undefined })],
    ["an empty name", ivysaur({ name: "" })],
    ["an image that is a number", ivysaur({ image: 2 })],
    ["types that are not a list", ivysaur({ types: "grass" })],
    ["a type that is not a string", ivysaur({ types: ["grass", 4] })],
    ["a height that is a string", ivysaur({ height: "10" })],
    ["a missing weight", ivysaur({ weight: undefined })],
  ])("rejects the whole list for %s", (_label, item) => {
    expect(parsePokemonList([ivysaur({ name: "bulbasaur" }), item])).toBeNull();
  });

  // Each case is red without its own condition in allowedImage: next/image would throw on it.
  it.each([
    ["another host", "https://example.com/PokeAPI/sprites/2.png"],
    ["http", "http://raw.githubusercontent.com/PokeAPI/sprites/2.png"],
    ["a port", "https://raw.githubusercontent.com:8443/PokeAPI/sprites/2.png"],
    ["a query string", `${ARTWORK}?v=1`],
    ["another repository", "https://raw.githubusercontent.com/PokeAPI/other/2.png"],
    ["a path that steps out with ../", "https://raw.githubusercontent.com/PokeAPI/sprites/../other/2.png"],
    ["something that is not a URL", "not a url"],
  ])("shows the placeholder for an image on %s", (_label, image) => {
    expect(parsePokemonList([ivysaur({ image })])).toEqual([
      { name: "ivysaur", image: null, types: ["grass", "poison"], height: 10, weight: 130 },
    ]);
  });
});
