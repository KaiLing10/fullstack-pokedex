"use client";

import { useRef, useState } from "react";

import { normaliseSearch } from "@/lib/search";

import { PokemonList } from "./PokemonList";
import { SearchBar } from "./SearchBar";

const INVALID_SEARCH =
  "Use letters, numbers, spaces, hyphens, periods, apostrophes or colons (max 30).";

/**
 * Owns both the text in the input and the submitted term, so "Clear search" in the list can empty
 * the input as well as the results.
 */
export function PokemonBrowser() {
  const [draft, setDraft] = useState("");
  const [search, setSearch] = useState("");
  const [searchError, setSearchError] = useState<string | null>(null);
  const listTopRef = useRef<HTMLDivElement>(null);
  const searchInputRef = useRef<HTMLInputElement>(null);

  function handleDraftChange(value: string) {
    setDraft(value);
    setSearchError(null);
  }

  function handleSubmit() {
    const input = normaliseSearch(draft);

    if (input.kind === "invalid") {
      setSearchError(INVALID_SEARCH);
      return;
    }

    setSearch(input.term);

    // Results start at the top of the list; someone who scrolled far down would not see them.
    // Compared with the scroll margin, not 0: a list top just below 0 is still under the stuck bar.
    const listTop = listTopRef.current;
    if (
      listTop !== null &&
      listTop.getBoundingClientRect().top < parseFloat(getComputedStyle(listTop).scrollMarginTop)
    ) {
      listTop.scrollIntoView({ block: "start" });
    }
  }

  function handleClearSearch() {
    setDraft("");
    setSearch("");
    setSearchError(null);
    // The Clear search button disappears with the empty state; without this, keyboard focus would
    // fall back to the top of the page.
    searchInputRef.current?.focus();
  }

  return (
    <>
      {/* Pulled up by its own top padding, so at rest the input lines up with the side images, and
          once stuck it sits 16 px from the top like them. z-10 keeps the pulsing skeletons and
          the cards from painting over it. */}
      <div className="sticky top-0 z-10 -mt-4 bg-white pt-4 pb-3">
        <SearchBar
          inputRef={searchInputRef}
          value={draft}
          error={searchError}
          onChange={handleDraftChange}
          onSubmit={handleSubmit}
        />
      </div>
      {/* scroll-margin keeps the first row from being hidden under the sticky search bar. */}
      <div ref={listTopRef} className="scroll-mt-20">
        <PokemonList search={search} onClearSearch={handleClearSearch} />
      </div>
    </>
  );
}
