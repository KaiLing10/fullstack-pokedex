"use client";

import Image from "next/image";
import { useState } from "react";

import type { Pokemon } from "@/lib/api/parse";
import { capitalise, displayName } from "@/lib/format";

const PLACEHOLDER = "/placeholders/pokemon.svg";

export function PokemonCard({ pokemon }: { pokemon: Pokemon }) {
  const [hasImageFailed, setHasImageFailed] = useState(false);
  const name = displayName(pokemon.name);
  const src = pokemon.image !== null && !hasImageFailed ? pokemon.image : PLACEHOLDER;

  return (
    <li className="flex items-center gap-3 rounded-md border border-card-border bg-white p-3">
      <Image
        src={src}
        alt={name}
        width={64}
        height={64}
        onError={() => setHasImageFailed(true)}
        className="size-16 shrink-0 object-contain"
      />
      <div className="min-w-0">
        <p className="text-sm font-bold">{name}</p>
        <ul className="mt-1 flex flex-wrap gap-1" aria-label="Types">
          {pokemon.types.map((type) => (
            <li key={type} className="rounded bg-badge px-1.5 py-0.5 text-xs text-badge-text">
              {capitalise(type)}
            </li>
          ))}
        </ul>
      </div>
    </li>
  );
}

export function PokemonCardSkeleton({ display = "flex" }: { display?: string }) {
  return (
    <li
      aria-hidden="true"
      className={`${display} items-center gap-3 rounded-md border border-card-border p-3`}
    >
      <div className="size-16 shrink-0 animate-pulse rounded bg-badge" />
      <div className="flex-1 space-y-2">
        <div className="h-3.5 w-2/3 animate-pulse rounded bg-badge" />
        <div className="h-3 w-1/3 animate-pulse rounded bg-badge" />
      </div>
    </li>
  );
}
