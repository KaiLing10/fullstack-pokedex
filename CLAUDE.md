# Fullstack Pokédex

A Laravel API aggregates Pokémon data from PokeAPI; a Next.js frontend displays it. The frontend calls only the Laravel API, never PokeAPI directly.

## Layout

- `backend/` — Laravel API
- `frontend/` — Next.js app (App Router, no `src/` directory)

## Stack

- Backend: Laravel 13 on PHP 8.3. Code must run on PHP 8.3: no PHP 8.4+ syntax.
- Frontend: Next.js 16 (App Router), React 19, TypeScript with `strict: true`, Tailwind CSS 4, ESLint; npm.
- Both frameworks may be newer than an agent's training data. For version-specific behaviour, read the installed source or bundled docs (`backend/vendor/laravel/framework`, `frontend/node_modules/next/dist/docs`).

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
