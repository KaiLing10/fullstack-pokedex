import { describe, expect, it } from "vitest";

import { ApiError, type ApiErrorKind } from "@/lib/api/errors";

import { shouldRetry } from "./retry";

describe("shouldRetry", () => {
  // Red without "failureCount < 1": the default would retry three times.
  it("retries a network error exactly once", () => {
    const error = new ApiError("network", "down");

    expect(shouldRetry(0, error)).toBe(true);
    expect(shouldRetry(1, error)).toBe(false);
  });

  // Red without the kind check.
  it.each<ApiErrorKind>(["timeout", "server", "validation", "unexpected"])(
    "never retries %s",
    (kind) => {
      expect(shouldRetry(0, new ApiError(kind, "nope"))).toBe(false);
    },
  );

  // Red without the instanceof check (a plain Error has no kind).
  it("never retries an error that is not an ApiError", () => {
    expect(shouldRetry(0, Object.assign(new Error("boom"), { kind: "network" }))).toBe(false);
  });
});
