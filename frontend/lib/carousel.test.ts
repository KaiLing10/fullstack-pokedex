import { describe, expect, it } from "vitest";

import { nextSlide } from "./carousel";

describe("nextSlide", () => {
  // Red without "% count": the carousel would run past its last slide.
  it("moves on and wraps around after the last slide", () => {
    expect(nextSlide(0, 3)).toBe(1);
    expect(nextSlide(1, 3)).toBe(2);
    expect(nextSlide(2, 3)).toBe(0);
  });
});
