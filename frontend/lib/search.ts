export const SEARCH_MAX_LENGTH = 30;

export type SearchInput = { kind: "valid"; term: string } | { kind: "invalid" };

/**
 * The backend's rules, in the same order: punctuation goes first so "Mr. Mime" and "Mr Mime" meet
 * at "mr-mime". A valid term of "" means no search: the full list.
 */
export function normaliseSearch(input: string): SearchInput {
  const term = input
    .replace(/[.'’:]/g, "")
    .trim()
    .toLowerCase()
    .replace(/\s+/g, "-");

  if (term.length > SEARCH_MAX_LENGTH || !/^[a-z0-9-]*$/.test(term)) {
    return { kind: "invalid" };
  }

  return { kind: "valid", term };
}
