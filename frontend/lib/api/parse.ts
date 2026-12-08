export type Pokemon = {
  name: string;
  image: string | null;
  types: string[];
  height: number;
  weight: number;
};

/**
 * Checks every field of a list response; null when anything is missing or of the wrong type.
 */
export function parsePokemonList(body: unknown): Pokemon[] | null {
  if (!Array.isArray(body)) {
    return null;
  }

  const items: unknown[] = body;
  const pokemons: Pokemon[] = [];

  for (const item of items) {
    const pokemon = parsePokemon(item);

    if (pokemon === null) {
      return null;
    }

    pokemons.push(pokemon);
  }

  return pokemons;
}

function parsePokemon(item: unknown): Pokemon | null {
  if (!isRecord(item)) {
    return null;
  }

  const { name, image, types, height, weight } = item;

  if (
    typeof name !== "string" ||
    name === "" ||
    (image !== null && typeof image !== "string") ||
    !isStringList(types) ||
    typeof height !== "number" ||
    typeof weight !== "number"
  ) {
    return null;
  }

  return { name, image: allowedImage(image), types, height, weight };
}

/**
 * A remote image whose URL does not match images.remotePatterns in next.config.ts makes next/image
 * throw while rendering in development, taking down the page, and is refused with a 400 in
 * production. Anything else is shown as the placeholder.
 * The fields are read from the parsed URL, as next/image does, so "../" cannot step outside the path.
 */
function allowedImage(image: string | null): string | null {
  if (image === null || !URL.canParse(image)) {
    return null;
  }

  const url = new URL(image);
  const allowed =
    url.protocol === "https:" &&
    url.hostname === "raw.githubusercontent.com" &&
    url.port === "" &&
    url.search === "" &&
    url.pathname.startsWith("/PokeAPI/sprites/");

  return allowed ? image : null;
}

// An array passes too, and is then rejected for having no name.
function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null;
}

function isStringList(value: unknown): value is string[] {
  return (
    Array.isArray(value) &&
    value.every((item: unknown) => typeof item === "string")
  );
}
