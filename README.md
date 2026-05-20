# Standalone PHP pipeline service

A **minimal PHP HTTP service** you publish as **its own GitHub repository** (any repo name). In the platform monorepo it lives under `standalone/demo-php-pipeline-app/` as a copy-paste template. Flow: local dev → **GitHub Actions** (CI, Docker, optional Port API) → **Port.io** can **trigger those same workflows** via self-service.

## User journey

### Day 0 — Platform prerequisite (Port)

Someone on the platform team has already run Terraform in **`idp/new_blueprints/`** so your Port org has:

- Blueprint **`data_pipeline`** (and related blueprints such as `team`, `service`, `repository`, `environment`).
- GitHub integration mapping (optional) so repos/teams can sync into the catalog.

Without that, the **Port workflow** in this repo can still run, but the API may reject unknown blueprints or relation targets.

### Day 1 — You adopt this template

1. **Publish as its own repo** (from the idp clone, or after copying the folder):

   ```bash
   cd standalone/demo-php-pipeline-app   # or your copy at repo root
   git init
   git add .
   git commit -m "Initial import: demo-php-pipeline-app"
   git branch -M main
   git remote add origin git@github.com:<ORG_OR_USER>/demo-php-pipeline-app.git
   git push -u origin main
   ```

2. **Develop locally** — iterate without touching the platform repo.

3. **Open a PR** — `ci.yml` runs PHP lint + tests.

4. **Merge to `main`** — `docker-build.yml` builds and pushes **`ghcr.io/<owner>/demo-php-pipeline-app:<git-sha>`**.

5. **Optional — register a pipeline in Port**  
   In GitHub: **Actions** → **port-register-pipeline** → **Run workflow**.  
   Fill identifiers that **already exist** in your catalog (team, service, repository, etc.).  
   Add repo secrets: **`PORT_CLIENT_ID`**, **`PORT_CLIENT_SECRET`**.

**Outcome:** You have a reproducible “app repo” that mirrors how a real service team ships code, while the **catalog** in Port stays the cross-cutting view owned by platform Terraform + Git integration.

```mermaid
flowchart LR
  subgraph Local["Your laptop"]
    CODE["Edit PHP"]
    RUN["php -S + tests"]
  end
  subgraph GH["GitHub repo"]
    PR["Pull request"]
    MAIN["main branch"]
    CI["ci.yml"]
    DOCK["docker-build.yml"]
    PORTW["port-register-pipeline.yml"]
  end
  subgraph Registry["GHCR"]
    IMG["Container image"]
  end
  subgraph Port["Port.io"]
    PIPE["data_pipeline entity"]
    SSA["Self-service"]
  end
  CODE --> RUN
  RUN --> PR
  PR --> CI
  PR --> MAIN
  MAIN --> DOCK
  DOCK --> IMG
  DOCK -->|"PATCH (secrets)"| PIPE
  MAIN --> PORTW
  PORTW --> PIPE
  SSA -->|"workflow_dispatch"| CI
  SSA -->|"workflow_dispatch"| DOCK
  SSA -->|"workflow_dispatch"| PORTW
```

## Local run

```bash
php -S localhost:8080 -t public
```

Open `http://localhost:8080` — JSON with `status: ok`.

## Local test

```bash
php tests/run.php
```

## Docker (local)

From **this directory** (repository root):

```bash
docker build -t demo-php-pipeline-app:local .
docker run --rm -p 8080:8080 demo-php-pipeline-app:local
```

## GitHub Actions

| Workflow | When | Purpose |
|----------|------|---------|
| [`ci.yml`](.github/workflows/ci.yml) | Push/PR to `main`, **manual**, or **Port self-service** | PHP lint + tests |
| [`docker-build.yml`](.github/workflows/docker-build.yml) | Push to `main`, manual, or **Port self-service** | Build + push image to GHCR; **PATCH** existing `data_pipeline` in Port (see below) |
| [`port-register-pipeline.yml`](.github/workflows/port-register-pipeline.yml) | Manual or **Port self-service** | Upsert a **`data_pipeline`** in Port (`PORT_*` secrets + valid relation ids) |

### Triggering pipelines from Port.io

The **button and form live in Port** (**Builder** → **Self-service** → create action). Each action should use **Trigger a GitHub workflow** (or equivalent) against **this repository**. These workflows expose **`workflow_dispatch`**, so Port can start them without a git push.

| Workflow | Typical Port action | Form → GitHub |
|----------|---------------------|---------------|
| **`ci.yml`** | “Run CI” | No inputs |
| **`docker-build.yml`** | “Build & push image” | No inputs; use ref **`main`** so the image is pushed |
| **`port-register-pipeline.yml`** | “Register data pipeline” | Map fields to: `pipeline_identifier`, `team_identifier`, `service_identifier`, `repository_identifier`, `pipeline_type` (exact names) |

Wire the GitHub integration / credentials in Port so the token can **`workflow_dispatch`** on this repo.

### GHCR image

After a successful push to **`main`**:

`ghcr.io/<github-owner>/demo-php-pipeline-app:<commit-sha>`

### Sync build status to Port (after `docker-build`)

When **`PORT_CLIENT_ID`** and **`PORT_CLIENT_SECRET`** are set as repo **Secrets**, the **`docker-build`** workflow **PATCH**es the matching **`data_pipeline`** entity after the image step:

| Property | On success | On failure |
|----------|------------|------------|
| `status` | `completed` | `failed` |
| `last_run` | UTC timestamp | UTC timestamp |
| `last_image` | Full GHCR image ref (`ghcr.io/.../demo-php-pipeline-app:<sha>`) | (unchanged) |
| `workflow_run_url` | Link to this Actions run | Link to this Actions run |

- **Entity identifier** defaults to **`<github-repo-short-name>-pipeline`**, same pattern as `git_mappings.yaml` in the platform repo.  
- Override with repo **Variable** **`PORT_PIPELINE_IDENTIFIER`** if your Port entity uses a different id.

If the entity does **not** exist (HTTP 404), the step logs a hint and does **not** fail the job. Run **`port-register-pipeline`** or rely on Git ingestion first.

**Platform:** Run **`terraform apply`** in `idp/new_blueprints/` so blueprint **`data_pipeline`** includes properties **`last_image`** and **`workflow_run_url`** (otherwise PATCH may return a schema error).

### Secrets (Port API)

| Secret | Used by |
|--------|---------|
| `PORT_CLIENT_ID` | `docker-build` (PATCH) + `port-register-pipeline` |
| `PORT_CLIENT_SECRET` | same |

### Variables (optional)

| Variable | Purpose |
|----------|---------|
| `PORT_PIPELINE_IDENTIFIER` | Port `data_pipeline` entity id to update (default: `<repo.name>-pipeline`) |

## Relation to the platform repo

| Piece | Where it lives |
|-------|----------------|
| Blueprints / scorecards / mapping **reference** | `idp/new_blueprints/` |
| This runnable app + its CI | **This repo** (after you publish it) |

## Layout

```
.
├── .github/workflows/
│   ├── ci.yml
│   ├── docker-build.yml
│   └── port-register-pipeline.yml
├── Dockerfile
├── public/index.php
├── src/Health.php
└── tests/run.php
```

## See also

- Standalone index: [`../README.md`](../README.md)
- Port + Terraform: [`../../new_blueprints/README.md`](../../new_blueprints/README.md)
