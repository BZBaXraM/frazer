# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

Two loosely coupled parts live here:

1. **Flazer corporate site.** A packaging catalogue, services, news and lead forms on **MODX Revolution 3.2.4 / PHP 8.4 / MariaDB 11.4**. It was restored from an old MODX 2 backup and migrated. The site has four languages: `AZ` at `/`, plus `/en/`, `/ru/` and `/tr/` (Localizator3).
2. **`assistant/`.** A standalone voice and text "AI Sales Manager" on Node.js 20+. Dependencies: `@elevenlabs/elevenlabs-js` (voice) and `pg` (PostgreSQL; optional at runtime: without `DATABASE_URL` it uses an in-memory store). `assistant/` is **its own git repo** (branch `dev`); the project root is not a git repo. Stage 1 of the spec (text assistant with an LLM, RU/AZ, `open_page`) is tracked in `assistant/STAGE1.md`.

Project docs and the specs (the PDFs in the root) are written in Russian. Keep new user-facing docs in Russian to match.

## Commands

The full stack (db + web + assistant) runs from the repo root. It needs `assistant/.env`, copied from `assistant/.env.example`, with `ELEVENLABS_API_KEY` set.

```sh
docker compose up --build -d          # site http://127.0.0.1:8084/, manager /manager/, assistant http://127.0.0.1:3030/ (+ assistant-db Postgres)
docker compose logs -f web            # or: assistant
docker compose exec web php /opt/flazer/smoke.php   # site acceptance: 4 langs, forms, 8 captured emails, search, 404, robots, 88 sitemap URLs
docker compose down -v                # full reset; database.sql is re-imported only into an empty db volume
```

Assistant, from inside `assistant/`:

```sh
npm install && npm start              # node server.mjs; auto-crawls the site into data/knowledge.json on first start
npm test                              # node --test test/*.test.mjs (ElevenLabs and the LLM are mocked; no keys needed)
node --test --test-name-pattern="SlidingWindowLimiter" test/assistant.test.mjs   # single test/describe
npm run crawl -- http://127.0.0.1:8084   # re-crawl manually
npm run sync-agent                    # push prompt/KB/pronunciation dictionary to the ElevenLabs ConvAI agent (needs convai_write)
npm run qa:voices                     # blind A/B voice sample generation
npm run eval                          # stage-1 acceptance set (evals/phrases.json) via the running API → evals/reports/
npm run eval -- --retrieval           # offline: does retrieval find the needed fact (no LLM)
npm run eval -- --engine templates    # baseline without the LLM; --model X compares models (admin-only overrides)
npm run migrate                       # apply migrations/*.sql to DATABASE_URL (also done on server start)
npm run usage [-- --day YYYY-MM-DD | --conversation <uuid>]   # token spend / conversation transcript
npm run deploy:test | deploy:prod     # docker compose with .env.test / .env.production, separate projects and DBs
```

Isolated acceptance package (writes `dist/modx3/` and refuses to run if that folder already exists): `node tools/prepare-docker.cjs`, then follow `deploy/docker/README.md`.

## Site architecture (MODX)

- **`local-site/`** is the document root. In dev it is bind-mounted live into the `web` container, so PHP and template edits show up right away. The core cache, thumbnails and `/var/lib/flazer` (captured mail, audit, sessions) are Docker volumes.
- **`database.sql`** is the source of truth for templates, chunks, TVs, system settings and translations. MODX elements live in the DB, not in files. `modx-elements/` is an exported snapshot of templates and chunks that some `tools/` scripts read and patch. Editing it does not change the running site until the change is applied to the DB.
- **Container config is generated, not committed.** `deploy/docker/entrypoint-dev.sh` creates `core/config/config.inc.php` (from `deploy/docker/config.inc.php`, which reads `DB_*` / `SITE_ORIGIN` env vars), `config.core.php` and `forms.local.php`. The last one sends mail to the in-container SMTP capture at `127.0.0.1:1025` (`smtp_capture.py`). The entrypoint then runs `configure.php`. All of these files are gitignored. DB table prefix on Linux is lowercase `gnvzduzv5ost_`.
- **Custom components** in `local-site/core/components/` replace the legacy extras:
  - `flazerforms`: native lead forms. Endpoint `assets/apps/forms-action.php`; the old AjaxForm endpoint returns 410.
  - `flazersearch`: its own search index and engine, per language.
  - `flazerseo`: routing, redirects (`redirects.json`), hreflang, sitemap and robots. Indexing stays closed until publication.
  - phpThumbOn, mixedImage, Translitor and Localizator3 (beta) carry local patches that must be kept when those extras are upgraded.
- **`tools/`** holds one-off migration, verification and export scripts from the restore and upgrade work. The `apply-*.php` scripts write straight to the DB through PDO and snapshot tables into `audit/` first. Read a script before running it. `audit/` holds the reports and before/after matrices for each stage; `audit/PUBLISH.md` is the pre-launch checklist.

## Assistant (`assistant/`)

Architecture, eval, voice agent sync and cross-file rules are in `assistant/CLAUDE.md`; read it before working there. What matters from the site side:

- `local-site/assets/apps/js/ai-widget.js` is a Shadow DOM widget. It talks only to the same-origin PHP proxy `local-site/assets/apps/ai-assistant.php`, which forwards to `ASSISTANT_UPSTREAM_URL` (passing SSE through with cURL) and deliberately blocks the admin routes. See `AI_WIDGET_INTEGRATION.md`.
- Both files are copies: the canonical versions are in `assistant/integrations/php/`. Edit there, copy into `local-site/assets/apps/`, and bump the `?v=` in `local-site/assets/apps/js/scripts.js`.
- If the site and the assistant run on different servers, set the same secret as `ASSISTANT_VISITOR_SECRET` (proxy) and `VISITOR_IP_SECRET` (assistant); otherwise all visitors share one rate limit.
- Pushing the `assistant/` repo's `dev` branch deploys https://ai.bahram.site.

## Known state

- `CODE_REVIEW.md` and `CODE_REVIEW_STAGE1.md` are reviews of the assistant. `assistant/STAGE1.md` records what was fixed; all `CODE_REVIEW.md` items are closed.
- `assistant/TZ_STATUS.md` tracks the assistant against the spec PDFs.
- The `admin` manager password is not in the repo. The README shows how to set a local one inside the container.
