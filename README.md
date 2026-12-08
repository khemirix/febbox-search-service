# FebBox Search Service

A standalone, self-hosted SearXNG deployment used to discover **public FebBox
movie share links** via search results. This project does **not** depend on
ShowBox, does not call ShowBox APIs or scrape ShowBox, and does not implement
Cloudflare bypasses.

**Current scope:** Phase 1 (SearXNG deployment) and the Ratatouille search test.
The TMDB integration and the FebBox Search API are intentionally not built yet.

Search is best-effort: upstream engines rate-limit, block, or change their
indexes. Results are **not unlimited and not guaranteed**.

---

## 1. Files created

| File | Purpose |
| --- | --- |
| `Dockerfile` | Builds on the official `searxng/searxng` image; binds to `0.0.0.0:$PORT`; installs our settings. |
| `docker/entrypoint.sh` | Wrapper that requires `SEARXNG_SECRET`, maps Render's `PORT` to Granian, and normalizes the Valkey URL. |
| `searxng/settings.yml` | Enables HTML + JSON, keeps debug off, enables the limiter, restricts engines to those that accept `site:`-style queries. |
| `searxng/limiter.toml` | Trusted-proxy configuration for running behind a load balancer; limiter stays enabled. |
| `docker-compose.yml` | Local SearXNG + Valkey stack. |
| `render.yaml` | Render Blueprint definition (web service + private Key Value instance). **No deployment occurs from this file alone.** |
| `.env.example` | Template for local environment variables. No real secrets. |
| `.gitignore` | Keeps `.env`, caches, and local data out of Git. |
| `tests/test_ratatouille.py` | Executes the exact Ratatouille query against SearXNG's JSON endpoint. |

---

## 2. Architecture

```
Client / test script
        |
        | GET /search?q=...&format=json
        v
+-----------------------------------------+
| Render Web Service (Docker)             |
| official searxng/searxng image          |
| Granian on 0.0.0.0:${PORT:-10000}       |
| /etc/searxng/settings.yml (this repo)   |
| /etc/searxng/limiter.toml (this repo)   |
+--------------------+--------------------+
                     | valkey:// (limiter / bot protection)
                     v
+-----------------------------------------+
| Render Key Value (private network)      |
+-----------------------------------------+

Upstream search engines (general web):
  duckduckgo, brave, bing, google
```

Key decisions:

- **JSON output** is enabled via `search.formats: [html, json]`; requesting an
  unlisted format returns HTTP 403, so the test would fail loudly.
- **Debug is off** (`general.debug: false`, `SEARXNG_DEBUG=false`).
- **Secret key** comes only from `SEARXNG_SECRET`. The container refuses to
  start without it. Nothing is hardcoded.
- **Limiter stays enabled** (`server.limiter: true`) and uses a Valkey/Redis
  database. Security protections are not relaxed to make the test pass.
- **Port binding**: Render requires HTTP on `0.0.0.0` and the port in `PORT`
  (default `10000`). The official image uses Granian, so the wrapper exports
  `GRANIAN_HOST=0.0.0.0` and `GRANIAN_PORT=$PORT`.
- **Health check**: SearXNG provides `GET /healthz` (returns `200 OK`). Render
  is configured with `healthCheckPath: /healthz`.
- **Engine selection**: `site:` and quoted phrases are *not* a SearXNG-level
  filter — the query is forwarded verbatim to each upstream engine. Only
  engines documented to accept this syntax are kept (DuckDuckGo supports
  `site:` and quoted phrases; Google, Bing, and Brave commonly support them
  too). Engines without verified support are excluded.

---

## 3. Local setup and testing

Prerequisites: Docker with Compose v2, Python 3.9+ (standard library only).

```powershell
# 1. Create your local environment (never commit .env)
Copy-Item .env.example .env

# 2. Generate and set a real secret in .env
python -c "import secrets; print(secrets.token_urlsafe(32))"
# Edit .env and paste the output as SEARXNG_SECRET

# 3. Start SearXNG + Valkey
docker compose up -d --build

# 4. Check health and JSON output
curl http://localhost:8080/healthz
curl "http://localhost:8080/search?q=test&format=json"

# 5. Run the exact Ratatouille test
python tests/test_ratatouille.py --base-url http://localhost:8080

# 6. Inspect logs / stop
docker compose logs -f searxng
docker compose down
```

The test prints the query, the first organic result's title and URL, whether
that first result is a FebBox share URL, and per-engine success/failure data.
It exits **0 only if the first organic result is a FebBox share URL**. It never
skips an invalid first result in favor of the second one. The test sends
ordinary browser-compatible baseline headers (`Accept`, `Accept-Encoding`,
`Accept-Language`) so the enabled limiter does not misclassify it as a bot; no
security protection is disabled to make it pass.

Useful checks:

```powershell
# Confirm JSON was enabled and the limiter is installed
curl "http://localhost:8080/config" | python -m json.tool
```

Local engine overrides: edit `searxng/settings.yml` and rebuild
(`docker compose up -d --build`). Local `.env` values are passed through by the
entrypoint; `PORT` is authoritative for the listening port.

---

## 4. Render deployment (exact steps)

Nothing here deploys automatically; these are the steps to perform manually.

### Option A — Blueprint (`render.yaml`)

1. Commit this project to a Git repository **you control** (no commit is made
   by this session).
2. Render Dashboard → **New** → **Blueprint**.
3. Connect the repository and branch.
4. Render prompts for `SEARXNG_SECRET` because it is declared `sync: false`.
   Paste a long random value (e.g. from
   `python -c "import secrets; print(secrets.token_urlsafe(32))"`).
5. Confirm the two resources in the plan: a Docker **web service** and a
   private **Key Value** instance (`free` plan, private-only IP allow list).
6. Click **Apply** and wait for the build/deploy to finish.
7. Check `https://<your-service>.onrender.com/healthz` returns `OK`.
8. Run the test from your machine:

   ```powershell
   python tests/test_ratatouille.py --base-url https://<your-service>.onrender.com
   ```

### Option B — Manual Dashboard setup

1. Create the Key Value instance first:
   - **New** → **Key Value** → name it `febbox-search-valkey`.
   - Plan `free`, region same as the web service (e.g. Oregon).
   - IP allow list: empty (`[]`) so it is private-network only.
2. **New** → **Web Service** → select the Git repo/branch.
   - Language/runtime: **Docker**; leave build/start commands at defaults.
   - Plan: `free` (or a paid plan if you need the service to stay warm).
3. Under **Advanced → Environment Variables**, add:

   | Key | Value |
   | --- | --- |
   | `PORT` | `10000` |
   | `SEARXNG_SECRET` | your generated secret (mark as secret) |
   | `SEARXNG_LIMITER` | `true` |
   | `SEARXNG_VALKEY_URL` | the Key Value **internal** connection string (e.g. `redis://red-...:6379`; the entrypoint converts it to `valkey://`) |

4. Under **Advanced → Health Check Path**, set `/healthz`.
5. Click **Deploy Web Service**.
6. Verify `/healthz`, then run `tests/test_ratatouille.py` with the service URL.

Render port requirements honored: HTTP binds to `0.0.0.0`, uses `PORT`
(default `10000`), and the service has an HTTP health check endpoint.

---

## 5. Limitations and unresolved issues

- **Search is not guaranteed.** Upstream engines can return CAPTCHAs, rate
  limit, suspend engines, or change indexing. Google's SearXNG engine has
  known upstream breakage; DDG/Brave/Bing may be blocked from datacenter IPs.
- **`site:` semantics:** the operator is passed to the upstream engine, not
  enforced by SearXNG. Some engines ignore a path-restricted value like
  `site:febbox.com/share/`; `site:` and quoted phrases may be silently
  ignored, producing ordinary results. The test therefore checks the first
  result strictly and fails rather than "fixing" the query.
- **First result only:** if the first organic result is not a FebBox share URL,
  the test reports failure and exits non-zero even if a later result matches.
- **Limiter dependency:** rate limiting/bot protection requires a reachable
  Valkey database. If `SEARXNG_VALKEY_URL` is unreachable, SearXNG may start
  with the limiter inactive (verify via `/config`). `searxng/limiter.toml`
  trusts common private proxy ranges; adjust `trusted_proxies` if the Render
  load balancer's address is not covered.
- **Free plans:** Render free web services sleep when idle and Key Value free
  instances are small; first request after idle can be slow or fail health
  checks. Use paid plans for production-like reliability.
- **Ephemeral caches:** no persistent disk is configured; SearXNG caches are
  recreated on each deploy.
- **Not implemented:** TMDB integration, FebBox Search API, deployment, and
  any ShowBox/Cloudflare-related behavior.

References used for the deployment choices:
SearXNG container docs, `settings.yml`/`server:` docs, Search API docs,
limiter/Valkey docs, Render web-service port binding, health checks, and
Blueprint specification.
