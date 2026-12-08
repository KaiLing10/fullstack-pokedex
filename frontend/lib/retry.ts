import { ApiError } from "@/lib/api/errors";

/**
 * Only a failed connection is retried, once: the backend has already retried PokeAPI, and a timeout
 * or a server error would just cost the user the same wait again.
 * TanStack Query passes 0 for the first failure, so "< 1" allows exactly one retry.
 */
export function shouldRetry(failureCount: number, error: Error): boolean {
  return error instanceof ApiError && error.kind === "network" && failureCount < 1;
}
