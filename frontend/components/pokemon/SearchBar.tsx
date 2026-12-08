"use client";

import { useId, type FormEvent, type Ref } from "react";

import { SEARCH_MAX_LENGTH } from "@/lib/search";

import { ActionButton } from "./ActionButton";

type Props = {
  inputRef: Ref<HTMLInputElement>;
  value: string;
  error: string | null;
  onChange: (value: string) => void;
  onSubmit: () => void;
};

export function SearchBar({ inputRef, value, error, onChange, onSubmit }: Props) {
  const errorId = useId();

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    onSubmit();
  }

  return (
    <form role="search" onSubmit={handleSubmit}>
      <div className="flex items-center gap-3">
        <input
          ref={inputRef}
          type="text"
          enterKeyHint="search"
          value={value}
          onChange={(event) => onChange(event.target.value)}
          placeholder="Pokemon Name"
          aria-label="Search Pokémon by name"
          aria-invalid={error !== null}
          aria-describedby={error === null ? undefined : errorId}
          maxLength={SEARCH_MAX_LENGTH}
          autoComplete="off"
          className="h-10 min-w-0 flex-1 rounded-full border border-control bg-white px-4 text-sm placeholder:text-control"
        />
        <ActionButton type="submit">Search</ActionButton>
      </div>
      {error !== null && (
        // role="alert": aria-describedby alone is read only when the input gains focus, and focus
        // stays in the input when Enter is pressed.
        <p id={errorId} role="alert" className="mt-1.5 px-4 text-xs text-red-700">
          {error}
        </p>
      )}
    </form>
  );
}
