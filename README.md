# Board Game Inserts

Enter a BoardGameGeek username and see which games in that collection have 3D-printable
inserts, organizers and upgrades, and where to download them. Insert links come from the
community GeekList [3D Prints for Board Games](https://boardgamegeek.com/geeklist/186909/3d-prints-for-board-games);
collections and game details come from the BoardGameGeek XML API. A companion to the
Board Game Events app, with the same look, but fully standalone.

## Tech stack

- **Backend**: Laravel 13 (PHP 8.5), PostgreSQL 16, database queue and cache
- **Frontend**: Vite + React + TypeScript SPA (react-router-dom), Tailwind CSS + shadcn/ui
- **One Dockerfile** for development (`dev` target) and production (`runner` target).
  Both run as a single container: Apache/PHP, two queue workers and the scheduler under
  supervisord (plus the Vite dev server in development).

The backend lives in `backend/` (API only, under `/api`), the frontend in `frontend/`.

## How it works

1. **The insert catalog.** The GeekList is re-read every time the container starts, and
   after that once a day (`BGG_GEEKLIST_TTL_HOURS`; the scheduler checks every 10 minutes). Each GeekList entry names the BGG game it is
   for, so entries are matched to games by BGG id. Links are pulled out of the entry and its
   comments and sorted by site (Thingiverse, Printables, MakerWorld, Cults3D…). Image links
   become preview pictures. Only links to a design are kept: on the big print sites that
   means a design or collection page (not a designer's profile, a "make" or a search), and
   shops, social sites, videos, tools like PrusaSlicer and bare home pages (the game's
   own site) are dropped. Only free designs are listed, so stores selling files or prints
   (Etsy, Shapeways, Board Game Meta…) and CGTrader's paid models are dropped too. Sites
   that mix free and paid models under one kind of link (Cults3D, MyMiniFactory…) are kept.
   The rules are in `LinkSources`.
   Most entries show their insert photos from BGG's own gallery (`[imageid=N]`), which
   the XML API gives only as ids. After each import, a background job reads the list's
   pages from BGG's web API (`api.geekdo.com`, the JSON the website uses; about 210
   requests through the same throttle, no token sent) to get those photo URLs. That API is
   undocumented, so the job is best effort: if it fails, cards keep the photos they had,
   or show the game's box art. `BGG_SYNC_PHOTOS=false` turns it off.
2. **Collections.** Looking up a username queues a sync of the user's BGG collection (owned,
   wishlist, previously owned, want to play…). BGG answers the first request with "queued"
   while it builds the collection, so the job retries every few seconds and the page shows
   progress until it's ready. Collections are refreshed after `BGG_COLLECTION_TTL_HOURS`,
   or with **Refresh from BGG**. When a copy has an edition (BGG "version") set, the shelf
   and the game page opened from it show that edition's title, year, box art, publisher and
   box size; the game's own data stays shared by everyone.
3. **Game details.** Player counts, weight, rank and, for expansions, their base games come
   from the BGG thing endpoint, 20 games per request, in the background. An expansion with
   no inserts of its own shows its base game's inserts.

Every BGG request goes through one shared throttle (`BGG_MIN_REQUEST_INTERVAL_MS`,
default 2s between requests). Queues: `default` carries only collection syncs, which
someone is waiting on; `details` and `background` (game details, the GeekList import) run
on a second worker, so a big import never delays a collection.

## Local development

Everything runs in Docker; no local PHP, Composer or Node is needed.

1. Put your BGG API token in `backend/.env` (copied from `backend/.env.example` on first
   boot if missing) as `BGG_TOKEN=...`. Tokens come from
   [boardgamegeek.com/applications](https://boardgamegeek.com/applications); the Board Game
   Events token works here too.
2. Start it:

   ```bash
   docker compose up -d
   ```

| Service | URL |
|---|---|
| App (Vite dev server with hot reload, proxying `/api` to Apache) | http://localhost:5174 |
| Postgres | localhost:5433 (user `insertsuser`, password `insertspass`) |

The ports differ from Board Game Events (5173/5432), so both can run at once. The first
boot installs Composer and npm dependencies and runs migrations. Every start queues a
GeekList import, which the background worker runs; to run one in the foreground and wait:

```bash
docker compose exec -u www-data app php artisan inserts:sync-geeklist --now
```

### Commands

| Command | What it does |
|---|---|
| `inserts:sync-geeklist` | Queue a GeekList import. `--now` runs it in the foreground and waits for BGG; `--if-stale` only syncs when the catalog is out of date; `--file=path.xml` imports a saved copy of the GeekList XML. |
| `inserts:sync-geeklist-photos` | Queue a refresh of the entries' BGG gallery photos (runs after every import anyway). `--now` runs it in the foreground. |
| `inserts:sync-game-details` | Queue detail fetches for games with missing or outdated details. `--all` refreshes every game. |

Run them with `docker compose exec -u www-data app php artisan <command>`.

### Tests and checks

```bash
docker compose exec app php artisan test       # PHPUnit, against the boardgameinserts_test database
docker compose exec app vendor/bin/pint        # PHP code style
docker compose exec app sh -c 'cd /app && npm run lint && npx tsc -b'
```

The test database is created by `docker/postgres-init` when the Postgres volume is first
initialized. With an older volume, create it by hand:
`docker compose exec postgres createdb -U insertsuser boardgameinserts_test`.

## API

| Endpoint | |
|---|---|
| `GET /api/health` | Database check, used by the container health check |
| `GET /api/stats` | Catalog size, links per site, when the GeekList was last read |
| `GET /api/catalog?q=&source=&type=&sort=&page=` | Every game with inserts, paginated |
| `GET /api/games/{bggId}` | A game with its insert entries, its base games' entries and expansions with inserts |
| `GET /api/users/{username}` | Collection sync status; starts a sync when needed |
| `POST /api/users/{username}/sync` | Refresh from BGG now (rate limited) |
| `GET /api/users/{username}/games` | The collection, with insert counts and sites per game |

## Production

Build the production image (CI does this for each GitHub release):

```bash
docker build --target runner -t boardgame-inserts .
```

One container serves the API and the built SPA on port 80 and runs the queue workers and
the scheduler. On start it runs migrations, caches config and routes, and queues a
GeekList import.

Environment variables:

| Variable | Notes |
|---|---|
| `APP_KEY` | Required. Generate once with `docker run --rm --entrypoint php boardgame-inserts artisan key:generate --show` and keep it. |
| `APP_URL` | The public URL |
| `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Postgres connection |
| `CACHE_STORE=database`, `QUEUE_CONNECTION=database` | Keep these; the BGG throttle and the queue live in the database |
| `BGG_TOKEN` | BoardGameGeek API token |
| `TRUSTED_PROXIES` | Comma-separated proxies allowed to set `X-Forwarded-For` (default: private network ranges). Make sure your reverse proxy overwrites that header rather than appending a client-supplied one. |
| `BGG_SYNCS_PER_MINUTE`, `BGG_SYNCS_PER_MINUTE_TOTAL` | Collection syncs one client (an IPv4 address or an IPv6 /64) may start per minute, default 10, refused past that; and everyone together, default 60, delayed past that |
| `BGG_GEEKLIST_TTL_HOURS`, `BGG_COLLECTION_TTL_HOURS`, `BGG_MIN_REQUEST_INTERVAL_MS` | Optional tuning |
| `BGG_SYNC_PHOTOS` | `false` skips fetching entries' gallery photos from BGG's web API (default `true`) |

An example stack:

```yaml
services:
  app:
    image: ghcr.io/seanlw/board-game-inserts:latest
    restart: unless-stopped
    ports:
      - "8080:80"
    environment:
      APP_KEY: ${APP_KEY}
      APP_URL: https://inserts.example.com
      DB_CONNECTION: pgsql
      DB_HOST: postgres
      DB_DATABASE: boardgameinserts
      DB_USERNAME: insertsuser
      DB_PASSWORD: ${DB_PASSWORD}
      CACHE_STORE: database
      QUEUE_CONNECTION: database
      BGG_TOKEN: ${BGG_TOKEN}
    depends_on:
      - postgres
  postgres:
    image: postgres:16-alpine
    restart: unless-stopped
    environment:
      POSTGRES_DB: boardgameinserts
      POSTGRES_USER: insertsuser
      POSTGRES_PASSWORD: ${DB_PASSWORD}
    volumes:
      - postgres_data:/var/lib/postgresql/data
volumes:
  postgres_data:
```

### CI/CD

`.github/workflows/ci.yml` runs the backend tests (with Pint) and the frontend lint and
build on every push to `main` and on pull requests. Publishing a GitHub release with a tag
like `v1.0.0` also builds the production image for amd64 and arm64 and publishes it as a
package on the repository: `ghcr.io/seanlw/board-game-inserts` tagged `1.0.0`, `1.0` and
`latest`. See [RELEASING.md](RELEASING.md) for how releases and their notes are made. It needs no secrets; the workflow's own token can write packages. The first
package is private: to pull it without logging in, make it public in the package settings.

## Credits

Insert designs belong to their creators, and the GeekList is curated by the BGG community.
Data from the BoardGameGeek XML API.
