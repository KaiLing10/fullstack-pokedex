import { describe, expect, it } from "vitest";

import { capitalise, displayName } from "./format";

describe("displayName", () => {
  // Red without split("-") / join(" "), or without capitalising each part.
  it.each([
    ["pikachu", "Pikachu"],
    ["mr-mime", "Mr Mime"],
    ["charizard-mega-x", "Charizard Mega X"],
    ["porygon-z", "Porygon Z"],
  ])("shows %s as %s", (name, shown) => {
    expect(displayName(name)).toBe(shown);
  });
});

describe("capitalise", () => {
  // Red without slice(1): the rest of the word would be lost.
  it("capitalises only the first letter", () => {
    expect(capitalise("grass")).toBe("Grass");
  });
});
