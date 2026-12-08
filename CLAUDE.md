# Fullstack Pokédex

A Laravel API aggregates Pokémon data from PokeAPI; a Next.js frontend displays it. The frontend calls only the Laravel API, never PokeAPI directly.

## Layout

- `backend/` — Laravel API
- `frontend/` — Next.js app (App Router, no `src/` directory)

## Stack

- Backend: Laravel 13 on PHP 8.3. Code must run on PHP 8.3: no PHP 8.4+ syntax.
- Frontend: Next.js 16 (App Router), React 19, TypeScript with `strict: true`, Tailwind CSS 4, ESLint; npm.
- Both frameworks may be newer than an agent's training data. For version-specific behaviour, read the installed source or bundled docs (`backend/vendor/laravel/framework`, `frontend/node_modules/next/dist/docs`).

## API contract

`GET /api/pokemons?page=<int>&limit=<int>&search=<string>`

| Parameter | Rules | Default |
|-----------|-------|---------|
| `page`    | integer 1–10000, 1-based (`offset = (page - 1) × limit`) | 1 |
| `limit`   | integer 1–50 | 24 |
| `search`  | optional string; normalised, then max 30 characters of `[a-z0-9-]` | none |

An empty value (`?page=`) counts as not given. Unknown parameters are ignored.

Search normalisation, identical in backend and frontend, in this order: remove periods, apostrophes (`'` and `’`) and colons → trim → lowercase → runs of whitespace become one hyphen. `Mr. Mime` → `mr-mime`, `Farfetch'd` → `farfetchd`, `Type: Null` → `type-null`. Empty after normalising means no search. A search matches every Pokémon whose name contains the term, in PokeAPI order.

**200** — a bare JSON array, in PokeAPI order:

```json
[
  {
    "name": "ivysaur",
    "image": "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/2.png",
    "types": ["grass", "poison"],
    "height": 10,
    "weight": 130
  }
]
```

- `image`: official artwork, else `sprites.front_default`, else `null`.
- `types`: type names ordered by PokeAPI's `slot`.
- `height` (decimetres) and `weight` (hectograms) are passed through from PokeAPI.
- A page with fewer than `limit` items (including `[]`) is the last page. `[]` also means past the end or no search match.

**422** — invalid parameters, Laravel's validation body:

```json
{
  "message": "The limit field must not be greater than 50.",
  "errors": { "limit": ["The limit field must not be greater than 50."] }
}
```

**502** — PokeAPI could not give a complete, valid answer. Retried once: connection errors, timeouts before the response starts, and 500/502/503/504. Not retried: other 4xx (429 included), a body that is not the expected JSON, and a detail whose body times out or breaks after its headers arrived (Laravel's pool hands that back as a successful response). All or nothing: if any Pokémon on the page fails, the whole page is 502.

```json
{ "message": "Could not load Pokémon data from PokeAPI. Please try again later." }
```

Every `/api/*` error is JSON, whatever the `Accept` header.

## Checks

Run each command from the app's directory. A check passes only when it exits with code 0.

| Check      | Backend (`backend/`)     | Frontend (`frontend/`)       |
|------------|--------------------------|------------------------------|
| Tests      | `php artisan test`       | Vitest (not installed yet)   |
| Lint       | `vendor/bin/pint --test` | `npm run lint`               |
| Type-check | —                        | `npx tsc --noEmit`           |
| Build      | —                        | `npm run build`              |

The backend has no static analysis step: its gates are tests and Pint.

## Conventions

- Comments explain why, not what.
- All code is in English: identifiers, comments and commit messages.
- Small commits with Conventional Commit messages.
