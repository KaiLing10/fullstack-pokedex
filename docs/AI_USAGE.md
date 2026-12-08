# How I used AI

The brief does not discourage AI assistants, encourages a first attempt with your own skills, and asks for the prompts and thought process to be documented. This is that record. Claude drafted it from my working notes, and I reviewed it and decided what to keep. The notes themselves (every substantial prompt to Claude, every decision, every review finding) stay outside the repository.

**Contents:** [Summary](#summary) · [How I worked with AI](#how-i-worked-with-ai) · [Decisions I made](#decisions-i-made) · [How the AI's work was checked](#how-the-ais-work-was-checked) · [What the AI got wrong](#what-the-ai-got-wrong-and-what-caught-it) · [Not verified](#not-verified) · [Appendix: main prompts](#appendix-main-prompts)

## Summary

- **Tools:**
  - Claude Code with the model Claude Opus 5.5.
  - A second AI chat, which gave suggestions on my ideas, organized them into prompts and double-checked Claude's work.
  - An AI image tool for the carousel, banner and side images and the tab icon.
- **What the AI did:** Claude planned each phase in detail, wrote all the code and tests, ran every check, tested the app in Chrome and explained its choices. Fresh subagents, told to stay read-only, reviewed the plans and the code.
- **What I did:** I did not hand-write the code. Most of my time went into three things:
  - the plan: the brief's ambiguities, the API contract, the trade-offs and what not to build;
  - the decisions at every stop;
  - the verification: how each step is checked, reading the evidence, and testing the app myself.

  I approved every push. To understand the code, I followed it as Claude wrote it in the session, and had Claude explain each backend file, one request end to end, and the frontend's components and data flow.
- **Evidence:** nothing counted as done without proof: exit codes, tests seen to fail, framework source read, and live API checks ([details](#how-the-ais-work-was-checked)).

## How I worked with AI

### The loop

1. I described the next step in my own words, including what to check and where to stop. The second AI chat gave suggestions and organized it into a full prompt, which I sent to Claude (see the appendix).
2. Claude worked out the details and stopped with one list of open questions, each with options and a recommendation.
3. I decided, sometimes against or beyond the recommendation.
4. Claude built in small commits ("slices"), each passing its checks before it was committed. A fresh subagent reviewed the risky ones, and every finding was checked against the source before it was fixed.
5. Claude reported what it checked and how. I tested the result and said when to push.

### Rules and skills I brought

- **My rule file**, loaded in every session, sets how AI works for me on any project:
  - don't assume; ask;
  - trust what runs over what the docs say, and verify a premise before building on it;
  - handle every external failure with a clear error state;
  - cache only validated, complete results;
  - gate on exit codes, and a test must turn red when its line is deleted;
  - no new dependency without asking.
- **Two skills I wrote:**
  - `ticket-workflow` keeps the work plannable: a slice plan I approve first, checks on every slice, reviews where the risk is, and a hand-off that lists what is still open.
  - `slice-review` keeps reviews independent: the reviewer is read-only, gets an exact git range, must check premises against the source documents, and must end with one verdict.

### Five phases, each ending with a stop

| Phase | Claude | Me, at the stop |
|---|---|---|
| 0 Setup | Repository, scaffolds, and a list of the AI-agent files the generators add | Kept or deleted those files; made lint warnings fail |
| 1 Plan | Checklist from the PDF, 18 ambiguities with options, live PokeAPI checks, two reviewed plans | Answered every open question in one reply |
| 2 Backend | 7 slices, 1 review, live `curl` checks | Confirmed Claude's three own calls |
| 3 Frontend | 5 slices, 1 review, Chrome checks | Tested it myself and found the cursor bug |
| 4 Wrap-up | Whole-repository review, README, fresh clone, checklist pass | Changed the carousel pause rule; had the scaffold tests removed |

## Decisions I made

These are the calls that most shaped the result. For each open question Claude gave options and a recommendation; the last column says whose call it was.

| Decision | Why | Whose call |
|---|---|---|
| Search runs on the server as a substring match over a cached list of all names. Periods, apostrophes and colons are removed first ("Mr. Mime" → `mr-mime`). | PokeAPI only looks names up exactly (checked live). | Claude's recommendation; the punctuation rule is mine |
| One failed Pokémon makes the whole page an error (502) with "Try again". | A page with silent gaps looks complete but isn't. | Claude's recommendation; declining its extra cache safeguard was mine |
| A one-off check of all 1351 Pokémon: run once, with gzip, at most 4 requests at a time, stopping at the first 403 or 429, with no raw data kept. | It shows the rule above blocks no page today (all 1351 passed), without hammering a free API. | Claude's proposal; the limits were mine |
| No pause button on the carousel. It pauses only while a mouse rests on it or keyboard focus is inside, and the README lists this as a WCAG limitation. | It keeps the mock's look. I changed the pause rule after my own testing. | Mine; I declined the button Claude proposed |
| Not built: rate limiting, search-as-you-type, a virtual list, a new background colour. | The cache already shields PokeAPI. Typing-to-search would cost 24 requests per keystroke on a cold cache. 1351 lazy-loaded cards need no virtual list. | Mine |
| TanStack Query and Vitest; no Larastan. | TanStack Query handles the cancellation, stale responses and per-search caching that infinite scroll needs. The backend's checks are its tests and Pint. | TanStack Query: Claude's recommendation; Vitest and no Larastan: mine |
| No fallback code for older browsers; the README states the minimum versions, checked on MDN. | Fallback code could not be tested here. | Mine, from Claude's options |
| Code reviews only for the riskiest slices. | A review pays off where a bug is likely and costly; the layout was checked in the browser. | Mine |

## How the AI's work was checked

- **Every commit** passed its checks on exit code 0. Final state:
  - backend: 88 tests and Pint;
  - frontend: 88 tests, lint, type-check and build.
- **Tests that can fail:** each test names the line it protects, and Claude deleted each line once to see the test fail. The final review still found two settings no test covered; both have tests now.
- **The real API first:** live requests showed:
  - name lookup is exact only;
  - there are 1351 entries, and 4 forms have no image;
  - a detail is 280 KB without gzip and 7 KB with it;
  - Cloudflare returns HTML errors for malformed requests.

  Each of these shaped the backend.
- **The running app:**
  - the API with `curl`: errors, PokeAPI down, cold against cached pages, search, and requests in parallel;
  - the UI in Chrome: the mock at five widths; 288 cards over 40 fast scrolls with no duplicates; the backend stopped and restarted; keyboard only; and both hosts.
- **A fresh clone** of the final code (`1b1d2b5`), set up with the README word for word: every command exited 0, and the app answered at `localhost` and `127.0.0.1`.
- **Independent reviews:** four rounds by fresh subagents, told to stay read-only, found 2 critical, 24 important and 42 minor issues. Every finding was checked against the source before it was fixed, and rejected ones were recorded with the reason. The last two small commits were read line by line by the second AI chat instead.

## What the AI got wrong, and what caught it

| What went wrong | Caught by | Fixed by |
|---|---|---|
| The plan assumed the HTTP client asks PokeAPI for gzip by default. It does not, so a cold page would have downloaded about 6.8 MB. | Plan review, reading the library's source | Asking for gzip explicitly, with a test |
| After one failed page, switching browser tabs reloaded every page and hid "Try again". | Frontend review | Loaded pages are never fetched again |
| Two settings (the retry rule and the search term in the cache key) could be deleted with every test still passing. | Whole-repository review | Two tests, each seen to fail without its line |
| If port 3000 or 8000 was taken, both servers quietly moved to another port, and "Try again" could never work. | Whole-repository review | Fixed ports: a busy port now stops with an error |
| Type-checking failed on a fresh clone, because the generated route types are git-ignored. | The second AI chat; I passed it on | A `typecheck` script that generates the types first |
| Buttons showed an arrow instead of a hand. | My own browser pass | A base style for buttons |
| A dot clicked with the mouse left the carousel paused, and on a phone a tap counted as hover. | The frontend review flagged the clicked dot, and Claude judged it minor and left it. My own testing showed that it mattered. | The new pause rule. Claude's Chrome check then found one more gap (Enter on a clicked dot), fixed in the same commit |

## Not verified

- Only Chrome was tested, not Firefox or Safari. The README states the minimum versions.
- There was no real screen reader or real phone. Accessibility was checked through the page's markup and by keyboard, and touch only with simulated events.
- Whether every one of the 1347 artwork URLs is on the image host the frontend allows.
- That a PokeAPI response which stalls after its headers is reported as a failure. This was read in the HTTP client's and Laravel's source, not reproduced.

## Appendix: main prompts

The prompts that started each phase or carried the main decisions, numbered as in my notes. Each one started from my own ideas; the second AI chat gave suggestions and organized them. Short confirmations, one-line fixes and prompts about this file are left out, and cuts inside a prompt are marked […]. Prompts written in Chinese are translated into English. Labels such as D35 (a decision) or B3 and F1–F5 (planned backend and frontend commits) point to my notes, which are not included; the context lines explain the ones that matter.

### 1. Project brief and Phase 0: setup

> You are helping me build a Fullstack Pokédex for a Software Engineer take-home assessment. The PDF in this folder is the source of truth. The company will review my prompts and expects me to clearly understand the code and its logic in the interview. So: you propose, I decide, and you explain your choices in plain language.
>
> About me
>
> - About 2 years of frontend experience (Vue, TypeScript, Tailwind). No professional Laravel or PHP experience: when you write PHP, explain the Laravel concepts you rely on in a sentence or two.
>
> Boundaries
>
> - Work only inside this folder; do not read anything outside it.
> - The repo is ./fullstack-pokedex (GitHub: KaiLing10/fullstack-pokedex, private until I make it public). Working notes live in ./notes/, outside the repo.
>
> Scope
>
> - Everything the PDF requires, plus the robustness it implies: input validation, timeouts, upstream failure handling, loading / empty / error states, and tests for core logic.
> - Nothing else: no auth, database, Docker, deployment, rate limiting or extra features.
>
> Stack (decided)
>
> - Backend: Laravel 13 on PHP 8.3. No PHP 8.4+ syntax.
> - Frontend: Next.js App Router, strict TypeScript, Tailwind CSS, npm.
> - No other dependency without my approval. I will decide during planning on: vitest, TanStack Query, Larastan.
> - These versions may be newer than your training data. For version-specific behaviour, read the installed source or bundled docs (node_modules/next/dist/docs, vendor/laravel/framework) and tell me which you read; mark anything you did not check as an assumption.
>
> Decisions
>
> - Where the PDF is ambiguous or contradicts itself (prose vs example, prose vs mock), list the options with your recommendation and ask me. Never choose silently.
> - Keep notes/decisions.md from the first decision: what, why, who decided. Record every deviation from the mock at the moment you make it.
> - Append each substantial prompt I give you, verbatim, to notes/prompts.md.
> - Record every review finding and how it was handled in notes/review-record.md.
>
> How we work
>
> - Use the ticket-workflow and slice-review skills, with two changes: work directly on main (no feature branch), and the whole-repo review covers the root commit to HEAD.
> - Write the code yourself in this session so I can follow it; use subagents only for reviews.
> - Five phases, each ending with a stop: 0 setup, 1 plan, 2 backend, 3 frontend, 4 wrap-up. I send the prompt for each phase; never start the next one on your own.
> - Every commit passes its gates by exit code: tests, lint, type-check (frontend also build). UI slices are also checked in the browser against the mock.
> - For each test, name the implementation line whose deletion turns it red.
> - Never say something is tested or works unless you ran it in this session; show the command and its exit code.
>
> Git
>
> - Small commits with conventional messages. […] No AI co-author trailers in commit messages; AI use is documented in docs/AI_USAGE.md instead. Never force-push. Push only when I say so.
>
> - Never commit secrets, .env files or anything from my global Claude configuration.
> - docs/AI_USAGE.md is drafted last, from notes/, and committed only after I have read it.
>
> Phase 0: setup. Do only this, then stop.
>
> 1. Check the toolchain (php -v, composer -V, node -v, npm -v, gh auth status) and tell me if anything does not fit the stack.
> 2. Create ./fullstack-pokedex as a git repo with a root .gitignore. Create the private GitHub repo KaiLing10/fullstack-pokedex with gh and add it as origin. Do not push.
> 3. Scaffold Laravel in backend/ and Next.js in frontend/ (TypeScript, ESLint, Tailwind, App Router, no src/ directory, npm). One commit each.
> 4. List every generated file meant for AI agents (AGENTS.md, CLAUDE.md, .ai/, .cursor/, .github/copilot*) and what each tells an agent to do. Do not delete or edit any of them until I decide.
> 5. Confirm that tsconfig has strict: true and that ESLint enforces @typescript-eslint/no-explicit-any; tell me if either is off.
> 6. Write a short CLAUDE.md at the repo root: layout, stack, the check commands for each side, and conventions (comments explain why, not what; all code in English). Project facts only. The API contract is added after the plan. Commit it.
>
> Report, then stop.

### 5. Phase 1: plan

> Agreed, add --max-warnings 0: our gates go by exit code. Commit, then continue with phase 1:
>
> Phase 1: plan. No application code yet.
>
> 1. Requirements: turn the PDF, including the mock on pages 2–3 and the submission requirements, into an acceptance checklist in notes/checklist.md. One line per item, with a status column (not done / done / dropped by my decision) and an evidence column, both empty for now.
> 2. Ambiguities: every place the PDF is unclear or contradicts itself, each with options and your recommendation. Compare the image field's prose, its example JSON and the frontend section word for word.
> 3. PokeAPI, checked with live requests: the list endpoint's shape and count; one detail payload's size with and without gzip; Pokémon without artwork; whether name lookup is exact or partial; an offset past the end. Record each result with today's date.
> 4. Backend plan: the endpoint contract (parameters, limits, defaults; 200 / 422 / 502 with example bodies); how search works given what PokeAPI supports; fetching details concurrently; timeouts; which failures are retried and which are not; caching (what, keys, TTL, and what must never be cached); whether the dev server handles concurrent requests. Mark every framework behaviour the plan relies on as "read in source" or "assumed".
> 5. Frontend plan: layout (sticky parts, narrow screens), components, data fetching (TanStack Query's useInfiniteQuery vs hand-written: recommend one, and if TanStack, which defaults you change and why), every UI state (first load, loading more, empty, error with and without retry, end of list), the interleavings (fast scrolling, a new search while a page loads, backend down then back, StrictMode running effects twice), search rules and limits, and any mock colour that fails WCAG contrast.
> 6. Slice plans for both sides as ticket-workflow tables (commit message / files / gate), marking which slices get a code review and why.
> 7. Plan review: one fresh subagent per plan, in parallel, prompts built with slice-review (no code yet: the plan text plus the files it will touch). Verify each finding and update the plans.
>
> Then stop and give me one list of everything you need me to decide, each marked "has a basis (source)" or "needs your decision", plus the review findings and how you handled them.

*Context:* The first line answers Claude's question at the end of setup: lint warnings did not change ESLint's exit code, so they could not fail a check.

### 6. My decisions on the plan

*Translated from Chinese.*

> Just to confirm: do we have a frontend cache? --- 1–7: as you recommended. 8: Agreed that if one fails, the whole page returns 502. The extra layer that clears the list cache on a detail 404 is not needed: the cache recovers by itself when it expires after 24 hours. The full check of all 1351 details is approved, but: run it only once, with gzip on, at most 4 requests at a time, and stop at the first 403 or 429. If any detail fails to parse, list them for me first; do not change the parsing rules yourself. Do not keep the raw results; keep only a summary in notes/. 9: carousel as you recommended, but there is no need to add a small pause/play button. 10: agreed to change the colours. 11–14: agreed. 15, 16–18: agreed. 19: I will give you the images later, in pokedex/assets/ [path shortened]. Copy them into frontend/public/ and compress each to under 300 KB without adding dependencies; display them with next/image, cropped with object-cover. Pokémon without an image still use an SVG placeholder. If I have not given you the images when F2 starts, use SVG placeholders for now. --- Search rules: when normalising, first remove periods, apostrophes (including the curly apostrophe ’) and colons, e.g. Mr. Mime → mr-mime, Farfetch'd → farfetchd, Type: Null → type-null. Frontend and backend use the same rules, each with its own tests.
>
> Trim down:
>
> - B5 does not need to read max_execution_time inside the server. The worker check: send two slow requests at the same time and confirm the second does not have to queue; that is enough.
> - Put PHP_CLI_SERVER_WORKERS=4 in .env.example with a one-line comment explaining why; the README's start command is php artisan serve --no-reload, and confirm that the setting in .env really takes effect. Check the PHP documentation on Windows support; if there is a limitation, put it in the README's known limitations.
> - Drop the carousel timing from the browser checks, and also the dev and production request counts. For StrictMode, only confirm that the list finishes loading in dev; for a tall window, only confirm that it loads automatically until the screen is filled.
> - Two review rounds: the backend once after B6, covering B3–B6; the frontend once after F5, covering F1–F5, focused on F1, F4 and F5; the F2 layout and the F3 carousel need no detailed review.
>
> Everything else as planned. Record these in notes/decisions.md, update both plans, add the API contract to CLAUDE.md, then commit, stop and wait for me.
>
> --- A17 in ambiguities.md is fine. --- The README's known limitations must say: the carousel pauses only on hover and focus, there is no pause button; the API has no rate limiting, and Laravel's throttle middleware has to be added before going live.
>
> Things I considered and decided not to do (please record them in decisions.md):
>
> - Rate limiting: the cache already keeps repeated requests for the same page from reaching PokeAPI again; real rate limiting is only needed when going live.
> - Search debounce: the mock has a Search button, so a search runs only when it is pressed. Searching while typing would cost 24 PokeAPI requests each time while the cache is still empty; not worth it.
> - Virtual list / extra lazy loading: next/image is lazy by default and there are at most 1351 cards, so no virtual list is needed.
> - Changing the background colour: there is no functional reason; keep the mock's white.

*Context:* The numbers answer the 19 numbered questions at the end of Claude's planning report, each with options and a recommendation (item 8 also held two extra proposals). 1–7: the image fallback, response shape, page and limit bounds, server-side search, sticky layout, infinite scroll with "Try again", and narrow screens. 8: the failure rule, Claude's proposed cache safeguard and the full check of all Pokémon. 9: the carousel. 10: colours that fail WCAG contrast. 11–14: the font, the wording of states the mock does not show, TanStack Query, and the extra packages Vitest needs. 15: no database. 16–18: points the PDF already settles. 19: the images. "Trim down" cuts checks and review rounds from Claude's commit plans; A17 is Claude's proposed wording for states the mock does not show.

### 7. Phase 2: backend

*Translated from Chinese, except the parts written in English.*

> [First, four small fixes to my working notes and the plans; left out here.]
>
> Then start Phase 2:
>
> Phase 2: build the backend from the approved plan, slice by slice, following ticket-workflow.
>
> - Each slice: php artisan test and pint --test exit 0, then commit.
> - After the slices marked for review, run one code review with slice-review over their commit range. Fix what is valid; record everything in notes/review-record.md.
> - Then check against the live PokeAPI with curl: response shape and order; 422 cases; 502 when PokeAPI is unreachable (point the base URL at a closed port); cold vs cached timing; search cases (partial, mixed case, space vs hyphen, punctuation such as "Mr. Mime", no match, too long).
> - Start the server exactly as the README will tell me to, and show that two slow requests run in parallel rather than one after the other.
> - Update notes/checklist.md: mark each backend item done, with its evidence (test name or curl result).
>
> Stop and give me: what each backend file does in one or two lines, one request end to end, the test and curl results, and the review findings with how each was handled.

### 8. Phase 3: frontend

*Translated from Chinese, except the parts written in English.*

> I agree with D44, D45 and D46. B3's commit message does not need to change; it is enough that the code and the notes are right.
>
> Push, then start Phase 3:
>
> Phase 3: build the frontend from the approved plan, slice by slice, following ticket-workflow.
>
> - Images: use the files in pokedex/assets/ if they are there (D35); otherwise SVG placeholders, and tell me.
> - Layout slice first: screenshots next to mock pages 2–3, at desktop width and at 375 px; side images and search bar stay put while the list scrolls; the carousel rotates and pauses.
> - Each slice: npm test, lint, typecheck and build exit 0, then commit.
> - Browser checks against the running backend: no page fetched twice while scrolling and no duplicate cards (the cancelled duplicate of page 1 in dev is expected, D37); fast scrolling; a new search while a page loads; backend stopped (error and Try again, cards kept) and restarted; search cases incl. "Mr. Mime"; keyboard only.
> - The app must work at both http://localhost:3000 and http://127.0.0.1:3000, or tell me why it cannot.
> - After F5, run the one review round over F1–F5 with slice-review (D38).
> - Update notes/checklist.md: mark each frontend item done, with its evidence (test name, browser result or screenshot).
>
> Stop and give me: the component tree and data flow in plain language, the browser results, and every deviation from the mock with its reason.

*Context:* D44–D46 were three technical calls Claude made while building the backend. A review had found an inaccurate sentence in the commit message of the third backend commit (B3). D35, D37 and D38 are my planning decisions on the images, the checks and the review rounds.

### 12. Phase 4: wrap-up

*Translated from Chinese, except the parts written in English.*

> One more item: when hovering over a button, the mouse pointer does not turn into a hand. The cause may be that Tailwind v4 sets the button cursor to default,
>
> I agree with D48.
>
> Push, then start Phase 4:
>
> Phase 4: wrap up.
>
> 1. Whole-repo review with slice-review: root commit to HEAD, including completeness against both slice plans and what static review cannot judge. Give the reviewer the PDF and notes/checklist.md too. Fix what is valid.
> 2. README: requirements with versions (check the engines fields), backend and frontend setup, how to run the checks, API documentation, known limitations (D39, plus the minimum browser versions from D55, checked on MDN). frontend/README.md and backend/README.md are still the create-next-app and Laravel boilerplate: delete them, or cut each down to a pointer to the root README.
> 3. Push main. Then clone it into a temp directory and run every README command verbatim, gated on exit codes. Fix whatever fails, then delete the clone.
> 4. Requirements check, last, on the final code: re-read the PDF and go through notes/checklist.md item by item against the fresh clone and the running app. For each item: done / partial / not done, with evidence (file, test name, command and exit code, or screenshot). Re-check items marked done in earlier phases; later changes may have broken them. Anything partial or not done comes to me with a recommendation; do not fix it silently.
> 5. Draft docs/AI_USAGE.md from notes/: how AI was used, my prompts, decisions with reasons, what was verified and how, and the review record. It is written in the first person as me: mark every sentence you are not sure is true for me. Some of my prompts are in Chinese: quote each in the original and add an English translation under it. Do not commit it.
>
> Then stop and give me the ticket-workflow hand-off, with the final checklist table at the top.

*Context:* The first line was sent unfinished. D48 is a layout decision from the frontend phase; D39 lists the known limitations, and D55 is the decision to state minimum browser versions instead of adding fallback code.

### 14. After my own testing: carousel, dots, image alt, scaffold tests

*Translated from Chinese.*

> […]
>
> 1. Delete the two example tests the backend scaffold left behind: tests/Unit/ExampleTest.php (only assertTrue(true)) and tests/Feature/ExampleTest.php (tests Laravel's welcome page, which has nothing to do with this API). Run php artisan test and pint --test and confirm both exit 0. […] One separate commit.
> 2. The carousel's pause rule: right now, after clicking a dot with the mouse, focus stays on the dot, and the carousel stays paused after the mouse moves away; tapping a dot on a phone does the same. Change it so it pauses only while the mouse rests on it (pointerType === "mouse") or keyboard focus is inside it (:focus-visible). The dots can still be clicked; after clicking and moving away, it turns every 5 seconds as usual. Check three cases in Chrome: after clicking a dot and moving away, the slide changes 5 seconds later; tabbing onto a dot, it does not change; with the mouse resting on it, it does not change. If something cannot be tested (for example real touch on a phone), tell me directly.
> 3. Add min-w-6 to the carousel dot buttons, so each target is at least 24×24 (WCAG 2.5.8).
> 4. Change the alt of PokemonCard's image to "": the name is right next to it, so a screen reader reads it twice.
>
> Put 2–4 in one frontend commit and record them in decisions.md (item 2 replaces the related part of D27). If the README's known limitations are affected, change them in the same commit.

*Context:* D27 is my earlier carousel decision (5 s per slide, pause on hover and focus, no pause button).
