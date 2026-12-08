/**
 * Base URL of the Laravel API, without a trailing slash; undefined when it is not configured.
 */
export function apiBaseUrl(): string | undefined {
  // Next inlines NEXT_PUBLIC_ values into the browser bundle only for this literal expression.
  const value = process.env.NEXT_PUBLIC_API_BASE_URL;

  return value ? value.replace(/\/+$/, "") : undefined;
}
