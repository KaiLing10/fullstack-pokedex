# Pokédex

A full-stack Pokédex. A Laravel API reads Pokémon data from [PokeAPI](https://pokeapi.co/), reshapes and caches it, and serves it page by page. A Next.js page shows the Pokémon as cards with infinite scroll and a search by name. The frontend only talks to the Laravel API, never to PokeAPI.

![The Pokédex at desktop width: carousel and banners on top, the search bar and Pokémon cards between two side images](docs/screenshot.jpg)

- `backend/`: Laravel 13 API
- `frontend/`: Next.js 16 app (App Router, TypeScript, Tailwind CSS, TanStack Query)

## Requirements

| Tool | Version | Where the version comes from |
|------|---------|------------------------------|
| PHP | 8.3 or later, with the extensions `ctype`, `curl`, `filter`, `hash`, `mbstring`, `openssl`, `session`, `tokenizer` | `backend/composer.json` requires `php ^8.3`; Laravel 13 requires the extensions; `curl` runs the detail requests in parallel |
| Composer | 2 | |
| Node.js | 22.13 or later in 22.x, any 24.x, or 26 and later (not 23 or 25) | the `engines` fields of the installed tools: Vitest 5.1 `^22.12.0 \|\| ^24.0.0 \|\| >=26.0.0`, ESLint 10 `^20.19.0 \|\| ^22.13.0 \|\| >=24`, Vite 8 `^20.19.0 \|\| >=22.12.0`, Next.js 16.5 `>=20.9.0` |
| npm | the version that comes with Node.js | |

Both apps need internet access: the API reads PokeAPI, and the frontend downloads its font (Nunito Sans) from Google Fonts when it starts or builds.

Tested with PHP 8.3.37, Composer 2.11.3, Node.js 24.18.0 and npm 11.16.0 on macOS.

## Setup

Start the backend first, then the frontend, each in its own terminal.

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan serve --no-reload --port=8000
```

The API runs at http://127.0.0.1:8000. It needs no database: cache and sessions are stored in files.

Both start commands fix their port (8000 for the API, 3000 for the frontend). If a port is already taken, the command stops with an error instead of moving to the next free port, because the frontend calls the API on 8000 and the API accepts browser requests only from port 3000.

`--no-reload` is needed for `PHP_CLI_SERVER_WORKERS=4` in `.env` to take effect (Laravel ignores it otherwise). With a single worker, every request waits for the one before it, for example a new search behind a slow page the browser has already given up on.

### Frontend

```bash
cd frontend
npm ci
cp .env.example .env.local
npm run dev
```

Open http://localhost:3000 (http://127.0.0.1:3000 works too).

`NEXT_PUBLIC_API_BASE_URL` in `.env.local` is the address of the API. It is read when `npm run dev` starts or `npm run build` runs, so restart or rebuild after changing it.

For a production build, run `npm run build`, then `npm start` (stop `npm run dev` first: both use port 3000).

## Checks

Run each command from the app's directory. A check passes only when it exits with code 0.

| Check | Backend (`backend/`) | Frontend (`frontend/`) |
|-------|----------------------|------------------------|
| Tests | `php artisan test` | `npm test` |
| Lint | `vendor/bin/pint --test` | `npm run lint` |
| Type-check | none | `npm run typecheck` |
| Build | none | `npm run build` |

`npm run typecheck` generates Next.js's route types before running `tsc`, so it also works on a fresh clone that has never been built. The backend tests never call PokeAPI: each one fakes the upstream answers and blocks any other request.

## API

### `GET /api/pokemons`

Returns one page of Pokémon in PokeAPI's order, optionally filtered by name.

| Parameter | Rules | Default |
|-----------|-------|---------|
| `page` | integer 1–10000, 1-based | 1 |
| `limit` | integer 1–50 | 24 |
| `search` | optional; normalised (see below), then at most 30 characters of `a-z`, `0-9` and `-` | none |

An empty value (`?page=`) counts as not given. Unknown parameters are ignored.

**Search.** The term is normalised in this order: periods, apostrophes (`'` and `’`) and colons are removed, the term is trimmed and lowercased, and each run of whitespace becomes one hyphen. So `Mr. Mime` becomes `mr-mime`, `Farfetch'd` becomes `farfetchd` and `Type: Null` becomes `type-null`. A term that is empty after normalising means no search. A search returns every Pokémon whose name contains the term, in PokeAPI's order, paged with `page` and `limit`. The frontend applies the same rules before it sends the term.

```bash
curl "http://127.0.0.1:8000/api/pokemons?page=1&limit=2"
curl "http://127.0.0.1:8000/api/pokemons?search=Mr.%20Mime"
```

**200**: a JSON array.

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

- `name`: PokeAPI's name, lowercase with hyphens (`mr-mime`). The frontend displays it as "Mr Mime".
- `image`: the official artwork, else the default sprite, else `null`.
- `types`: type names in PokeAPI's slot order.
- `height` (decimetres) and `weight` (hectograms): passed through from PokeAPI.
- A page with fewer than `limit` items is the last page. An empty array means past the end, or no Pokémon matches the search.

**422**: invalid parameters, in Laravel's validation format.

```json
{
  "message": "The limit field must not be greater than 50.",
  "errors": { "limit": ["The limit field must not be greater than 50."] }
}
```

**502**: PokeAPI did not give a complete, valid answer. The whole page fails if any Pokémon on it fails.

```json
{ "message": "Could not load Pokémon data from PokeAPI. Please try again later." }
```

Every error under `/api/*` is JSON, whatever the `Accept` header.

**How the API talks to PokeAPI**

- An uncached page costs one list request plus one detail request per Pokémon; the details are fetched in parallel.
- Each attempt gets 2 s to connect and 4 s in total. A connection error, a timeout before the response starts, or a 500, 502, 503 or 504 is retried once after 200 ms. Other 4xx answers (including 429), a body that is not the expected JSON, and a body that breaks off after the headers arrived are not retried; they make the page a 502.
- List pages, the name index used by search, and each Pokémon's summary are cached for 24 hours (PokeAPI's own `max-age`). Only complete, validated results are cached, so a failure is never served from the cache.

**CORS.** Browsers may call the API only from the origins listed in `FRONTEND_ORIGINS` in `backend/.env` (comma-separated). The default allows `http://localhost:3000` and `http://127.0.0.1:3000`.

## Known limitations

- **Browser support:** Chrome and Edge 120 or later, Firefox 128 or later, Safari 17.4 or later (on iOS too). The list uses `URL.canParse()` (Chrome and Edge 120, Firefox 115, Safari 17) and `AbortSignal.any()` (Chrome and Edge 116, Firefox 124, Safari 17.4), and Tailwind CSS 4 needs Firefox 128. These versions come from MDN's browser compatibility data and Tailwind's compatibility page, checked on 2026-12-08. In an older browser the list fails to load and shows "Something went wrong while loading Pokémon."
- **Carousel:** it pauses only while a mouse rests on it or keyboard focus is inside it, so a click or a tap does not keep it paused; there is no pause button, so WCAG 2.2.2 (Pause, Stop, Hide) is only partly met.
- **No rate limiting:** the API has none. Add Laravel's `throttle` middleware to the API route before deploying it anywhere public.
- **Windows:** PHP's built-in server does not support multiple workers on Windows, so `PHP_CLI_SERVER_WORKERS` has no effect there and requests are served one at a time.

## AI usage

How I used AI to build this project, and how its work was checked, is described in [docs/AI_USAGE.md](docs/AI_USAGE.md).
