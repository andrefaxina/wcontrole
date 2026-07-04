# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Full-stack web application with a Vue 3 + Vite frontend and PHP 8.5 + Apache backend, fully containerized with Docker Compose. This is an early-stage scaffold — the frontend has the Vue 3 Vite template, and the backend currently serves only `phpinfo()`.

## Running the Project

**Start everything (recommended for full-stack work):**
```powershell
docker compose up --build
```

- Frontend: http://localhost:5174
- Backend (PHP/Apache): http://localhost:8085

Both services use volume mounts for live reload — no rebuild needed on code changes.

**Frontend only (outside Docker):**
```powershell
cd frontend
nvm use 22.12.0   # required Node version
npm install
npm run dev
npm run build
npm run preview
```

## Architecture

```
wControle/
├── frontend/          # Vue 3 SPA (Vite dev server, port 5174 in Docker)
│   └── src/
│       ├── main.js    # App entry point
│       └── App.vue    # Root component
├── api/               # PHP 8.5 + Apache (port 8085 in Docker)
│   └── src/
│       └── index.php  # Backend entry point
└── docker-compose.yml # Orchestrates both services
```

**Frontend → Backend communication:** The Vue app talks to the PHP backend at `http://localhost:8085`. When adding API calls from the frontend, note that CORS may need to be configured in the PHP layer.

**Database:** MySQL/MariaDB is expected to run externally (not defined in `docker-compose.yml`). The PHP container connects via `host.docker.internal:3306`. Credentials are defined in `.env` (gitignored) — use `.env.example` as a template.

**PHP extensions pre-installed in the API container:** `pdo`, `pdo_mysql`, `mysqli`, `zip`, `gd`.

## Styling & Theming (frontend)

The UI follows a **"Grafite + Ciano"** theme (dark graphite chrome + cyan accent). All design colors live as CSS custom properties (design tokens) in `frontend/app/assets/scss/bulmaCustom.scss`.

**Color rules — keep it maintainable:**
- **Never hardcode colors** (hex/rgb/hsl) in components or page `<style>`. Always reference a token: `color: var(--colorPP...)`. If no suitable token exists, **add one in `bulmaCustom.scss`** and reference it — do not inline the literal value.
- Accent is **cyan**: `--colorPPPrimary` (`#0e7490`) on light backgrounds, `--colorPPHeaderAccent` (`#22d3ee`) on dark. **Never** reintroduce the old Poper pink (`#fc5689`).
- **Native Bulma/Buefy components** (pagination, `is-primary`, links, input focus, checkbox/switch/radio, etc.) are themed via the **`--bulma-*` variables** (`--bulma-primary-*`, `--bulma-link-*`) set in `bulmaCustom.scss` (the pre-compiled `buefy.css` is variable-based). To retheme them, **change the `--bulma-*` token — do NOT add per-component overrides**.
- The custom `poper-*` components use the `--colorPP*` tokens (independent from `--bulma-*`).

## Environment Setup

Copy `.env.example` to `.env` and fill in database credentials before starting the containers. The `.env` file is gitignored.

## Windows-specific

If `npm run dev` fails due to PowerShell execution policy:
```powershell
Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy RemoteSigned
```
