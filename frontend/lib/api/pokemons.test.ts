import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

import { ApiError } from "./errors";
import { fetchPokemonPage } from "./pokemons";

const IVYSAUR = { name: "ivysaur", image: null, types: ["grass", "poison"], height: 10, weight: 130 };

type FetchInit = RequestInit | undefined;

function respondWith(response: () => Response) {
  const fetchMock = vi.fn<typeof fetch>(() => Promise.resolve(response()));
  vi.stubGlobal("fetch", fetchMock);
  return fetchMock;
}

function rejectWith(error: unknown) {
  const fetchMock = vi.fn<typeof fetch>(() => Promise.reject(error));
  vi.stubGlobal("fetch", fetchMock);
  return fetchMock;
}

/** Like the real fetch: never answers, and rejects with the signal's reason once it aborts. */
function neverAnswers() {
  vi.stubGlobal(
    "fetch",
    vi.fn(
      (_url: string, init: FetchInit) =>
        new Promise<Response>((_resolve, reject) => {
          init?.signal?.addEventListener("abort", () => reject(init.signal?.reason));
        }),
    ),
  );
}

/** Headers arrive, then the body stalls until the signal aborts, as with the real fetch. */
function bodyStalls() {
  vi.stubGlobal(
    "fetch",
    vi.fn((_url: string, init: FetchInit) => {
      const body = new ReadableStream({
        start(controller) {
          init?.signal?.addEventListener("abort", () => controller.error(init.signal?.reason));
        },
      });
      return Promise.resolve(new Response(body, { status: 200 }));
    }),
  );
}

function load(overrides: { search?: string; signal?: AbortSignal; timeoutMs?: number } = {}) {
  return fetchPokemonPage({
    page: 2,
    limit: 24,
    search: overrides.search ?? "",
    signal: overrides.signal ?? new AbortController().signal,
    timeoutMs: overrides.timeoutMs,
  });
}

async function errorKind(promise: Promise<unknown>): Promise<string> {
  const error = await promise.then(
    () => undefined,
    (reason: unknown) => reason,
  );
  if (!(error instanceof ApiError)) {
    throw new Error(`expected an ApiError, got ${String(error)}`);
  }
  return error.kind;
}

beforeEach(() => {
  vi.stubEnv("NEXT_PUBLIC_API_BASE_URL", "http://api.test/");
});

afterEach(() => {
  vi.unstubAllEnvs();
  vi.unstubAllGlobals();
});

describe("fetchPokemonPage", () => {
  // Red without the URLSearchParams line, or without trimming the base URL's trailing slash.
  it("asks for the page and limit, without a search when there is none", async () => {
    const fetchMock = respondWith(() => Response.json([IVYSAUR]));

    await load();

    expect(fetchMock.mock.calls[0]?.[0]).toBe("http://api.test/api/pokemons?page=2&limit=24");
  });

  // Red without params.set("search", ...).
  it("adds the search when there is one", async () => {
    const fetchMock = respondWith(() => Response.json([]));

    await load({ search: "mr-mime" });

    expect(fetchMock.mock.calls[0]?.[0]).toBe(
      "http://api.test/api/pokemons?page=2&limit=24&search=mr-mime",
    );
  });

  // Red without the Accept header.
  it("asks for JSON", async () => {
    const fetchMock = respondWith(() => Response.json([]));

    await load();

    expect(fetchMock.mock.calls[0]?.[1]?.headers).toEqual({ Accept: "application/json" });
  });

  // Red if the parsed list is not returned.
  it("returns the parsed list", async () => {
    respondWith(() => Response.json([IVYSAUR]));

    await expect(load()).resolves.toEqual([IVYSAUR]);
  });

  // Each case is red without its branch in kindForStatus.
  it.each([
    [422, "validation"],
    [502, "server"],
    [500, "server"],
    [503, "server"],
    [429, "server"],
    [404, "unexpected"],
    [400, "unexpected"],
  ])("reports status %i as %s", async (status, kind) => {
    respondWith(() => Response.json({ message: "nope" }, { status }));

    expect(await errorKind(load())).toBe(kind);
  });

  // Red if every json() failure is labelled network.
  it("reports a body that is not JSON as unexpected", async () => {
    respondWith(() => new Response("<html>", { status: 200 }));

    expect(await errorKind(load())).toBe("unexpected");
  });

  // Red if every json() failure is labelled unexpected: a dropped connection deserves a retry.
  it("reports a body that breaks off as a network error", async () => {
    respondWith(() => {
      const body = new ReadableStream({
        start(controller) {
          controller.enqueue(new TextEncoder().encode('[{"name":"ivy'));
          controller.error(new TypeError("network error"));
        },
      });
      return new Response(body, { status: 200 });
    });

    expect(await errorKind(load())).toBe("network");
  });

  // Red without the parsePokemonList null check.
  it("reports JSON of the wrong shape as unexpected", async () => {
    respondWith(() => Response.json({ data: [IVYSAUR] }));

    expect(await errorKind(load())).toBe("unexpected");
  });

  // Red without the catch around fetch().
  it("reports a failed connection as network", async () => {
    rejectWith(new TypeError("Failed to fetch"));

    expect(await errorKind(load())).toBe("network");
  });

  // Red without the timeout.aborted branch (it would be network).
  it("reports a request that never answers as timeout", async () => {
    neverAnswers();

    expect(await errorKind(load({ timeoutMs: 5 }))).toBe("timeout");
  });

  // Red without the querySignal.aborted branch (it would be network).
  it("lets a cancelled request reject with its own abort error", async () => {
    neverAnswers();
    const controller = new AbortController();

    const promise = load({ signal: controller.signal });
    controller.abort();

    await expect(promise).rejects.toBe(controller.signal.reason);
  });

  // Red without the timeout.aborted branch when the body is read (it would be unexpected).
  it("reports a body that stalls past the timeout as timeout", async () => {
    bodyStalls();

    expect(await errorKind(load({ timeoutMs: 5 }))).toBe("timeout");
  });

  // Red without the querySignal.aborted branch when the body is read.
  it("lets a request cancelled while its body downloads reject with its own abort error", async () => {
    bodyStalls();
    const controller = new AbortController();

    const promise = load({ signal: controller.signal });
    await vi.waitFor(() => expect(fetch).toHaveBeenCalled());
    controller.abort();

    await expect(promise).rejects.toBe(controller.signal.reason);
  });

  // Red without the baseUrl undefined check; the "not called" half guards against a request to "undefined/api/…".
  it("reports a missing base URL as unexpected and sends nothing", async () => {
    vi.stubEnv("NEXT_PUBLIC_API_BASE_URL", "");
    const fetchMock = respondWith(() => Response.json([]));

    expect(await errorKind(load())).toBe("unexpected");
    expect(fetchMock).not.toHaveBeenCalled();
  });
});
