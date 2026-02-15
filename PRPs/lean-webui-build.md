# PRP: Lean the Web-UI Build

## Overview

The web-ui Docker image carries dead dependencies and build artifacts into production, bloating the image and slowing CI/CD push/pull cycles. This PRP removes unused npm packages (axios, postcss, autoprefixer), restructures the Dockerfile to exclude build-only artifacts (node_modules, nodejs, npm) from the production stage, and clears stale view cache before the Vite build to reduce CSS output.

## Tech Context

- **Affected layers:** Frontend (JS bundle), Docker image, CI/CD pipeline
- **Stack:** Laravel 12.x, Vite 7.x, Tailwind CSS v4 (via `@tailwindcss/vite`), Alpine.js 3.x
- **Docker:** Multi-stage build on `php:8.2-fpm-alpine`
- **CI/CD:** GitLab CI (`.gitlab-ci.yml`) — builds via `docker build`
- **No database or backend logic changes**

## Requirements

### Functional Requirements

- [ ] FR-1: Remove `axios` from `bootstrap.js` and `package.json` — the codebase uses native `fetch()` exclusively
- [ ] FR-2: Remove `postcss` and `autoprefixer` from `package.json` — Tailwind v4 with `@tailwindcss/vite` does not use PostCSS pipeline
- [ ] FR-3: Restructure Dockerfile so `node_modules/`, `nodejs`, and `npm` are NOT in the production image
- [ ] FR-4: Clear view cache before `npm run build` in Dockerfile to prevent stale compiled views from inflating CSS
- [ ] FR-5: Delete `bootstrap.js` entirely and inline the import in `app.js` (file becomes empty after removing axios)

### Non-Functional Requirements

- [ ] NFR-1: JS bundle size reduced (target: ~62KB from 97.5KB, ~22KB gzip from 35.6KB)
- [ ] NFR-2: Docker image size reduced by ~74MB+ (node_modules excluded from production)
- [ ] NFR-3: All 166 PHPUnit tests still pass
- [ ] NFR-4: All 12 Playwright browser tests still pass
- [ ] NFR-5: `npm run build` succeeds locally with same CSS/JS output (minus axios)
- [ ] NFR-6: Docker image builds successfully
- [ ] NFR-7: `composer dev` script still works for local development (concurrently stays — it's a devDependency used by composer)

## Research Findings

### Axios is Dead Code — Confirmed

**Evidence:**
- `resources/js/bootstrap.js` (line 1-4): imports axios, sets `window.axios`, sets XHR header
- **Zero usage** of `axios`, `window.axios`, `axios.get`, `axios.post` anywhere else in the codebase
- All HTTP calls use native `fetch()`:
  - `resources/views/layouts/app.blade.php:189` — search API
  - `resources/views/layouts/app.blade.php:280` — deploy endpoint
  - `resources/js/mixins/auto-filter.js:88` — auto-filter AJAX

### PostCSS/Autoprefixer are Dead Code — Confirmed

**Evidence:**
- No `postcss.config.js` or `postcss.config.cjs` exists anywhere in web-ui
- No `tailwind.config.js` exists (Tailwind v4 uses CSS-based config via `@theme`)
- `vite.config.js` only uses `laravel-vite-plugin` and `@tailwindcss/vite` — no PostCSS plugin
- `@tailwindcss/vite` handles all CSS processing internally (no PostCSS pipeline needed)
- `autoprefixer` and `postcss` are only referenced in `package.json`

### Docker Image Bloat — Confirmed

**Problem 1: `node_modules/` in production (74MB)**
- Dockerfile line 75: `COPY --from=build /var/www/html /var/www/html` copies EVERYTHING from build stage
- `node_modules/` (74MB) is only needed during `npm run build` — not at runtime
- Production only runs `php-fpm` + `nginx` (confirmed via `supervisord.conf`)

**Problem 2: `nodejs` + `npm` in production base image (~40MB)**
- The `base` stage installs `nodejs` and `npm` in `apk add`
- Both `build` and `production` stages inherit from `base`
- Production stage does NOT use node/npm (confirmed: zero node/npm calls in `entrypoint.sh`)
- Fix: Split into separate `build-base` (with node) and `production-base` (without node)

**Problem 3: Build-only apk packages in production**
- `git` — only needed for composer install (uses `--prefer-dist` anyway)
- `libpng-dev`, `libzip-dev`, `sqlite-dev`, `icu-dev` — `-dev` packages only needed to compile PHP extensions, not at runtime
- Production only needs runtime libraries: `libpng`, `libzip`, `sqlite-libs`, `icu-libs`

### CSS Bloat from Stale View Cache — Minor

- `@source '../../storage/framework/views/*.php'` in `app.css` scans 123 compiled view files
- Stale compiled views may reference Tailwind classes that are no longer in source templates
- CSS grew from 40.9KB to 61.4KB (gzip: 7.5KB → 10.3KB) — some of this is likely stale classes
- Fix: `php artisan view:clear` before `npm run build` ensures only current views are scanned

### Codebase Patterns to Follow

- `web-ui/package.json` — npm dependency management
- `web-ui/resources/js/app.js` — JS entrypoint
- `web-ui/resources/js/bootstrap.js` — **to be deleted**
- `web-ui/resources/css/app.css` — CSS with Tailwind v4 `@source` directives
- `docker/web-ui/Dockerfile` — multi-stage Docker build
- `docker/web-ui/entrypoint.sh` — runtime entrypoint (no changes needed)
- `docker/web-ui/supervisord.conf` — confirms only php-fpm + nginx at runtime
- `.dockerignore` — already excludes `node_modules` and `web-ui/vendor` from build context

### Gotchas & Known Issues

- **`concurrently` stays:** It's a devDependency used by `composer dev` script for local development. Removing it would break the local dev workflow. It does NOT ship to production (devDependency + excluded from Docker image).
- **`@playwright/test` stays:** It's a devDependency for browser testing. Same as above.
- **`package-lock.json` must be regenerated:** After removing packages from `package.json`, run `npm install` to update the lockfile. Do NOT manually edit `package-lock.json`.
- **Alpine apk runtime deps:** When removing `-dev` packages from the production stage, the runtime equivalents must be present. `libpng-dev` installs `libpng` as dependency; removing `-dev` means we must explicitly install `libpng`, `libzip`, `sqlite-libs`, `icu-libs`.
- **Composer still needed in production:** `entrypoint.sh` does NOT run composer, but keeping it available is low-risk and avoids issues if future entrypoint changes need it. Leave Composer in production image.
- **`git` can be removed from production:** Composer is not run in production, and no other script needs git.

## Implementation Blueprint

### Phase 1: Remove Dead npm Dependencies

**1.1 Delete `bootstrap.js`**

File: `web-ui/resources/js/bootstrap.js`
- Delete this file entirely (it will be empty after removing axios)

**1.2 Update `app.js`**

File: `web-ui/resources/js/app.js`

Current:
```javascript
import './bootstrap';
import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';

Alpine.plugin(focus);
window.Alpine = Alpine;
Alpine.start();
```

New (remove bootstrap import):
```javascript
import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';

Alpine.plugin(focus);
window.Alpine = Alpine;
Alpine.start();
```

**1.3 Remove packages from `package.json`**

File: `web-ui/package.json`

Remove these 3 lines from `devDependencies`:
- `"autoprefixer": "^10.4.21",`
- `"axios": "^1.11.0",`
- `"postcss": "^8.5.6",`

Result should be:
```json
{
    "devDependencies": {
        "@playwright/test": "^1.58.1",
        "@tailwindcss/vite": "^4.0.0",
        "concurrently": "^9.0.1",
        "laravel-vite-plugin": "^2.0.0",
        "tailwindcss": "^4.1.14",
        "vite": "^7.0.7"
    },
    "dependencies": {
        "@alpinejs/focus": "^3.15.8",
        "alpinejs": "^3.15.8"
    }
}
```

**1.4 Regenerate lockfile**

```bash
cd web-ui && rm -rf node_modules package-lock.json && npm install
```

**1.5 Verify local build**

```bash
cd web-ui && npm run build
```

Expected: Build succeeds. JS bundle should be ~62KB (gzip ~22KB). No axios in output.

### Phase 2: Restructure Dockerfile

**2.1 Split base into build-base and production-base**

File: `docker/web-ui/Dockerfile`

The key changes:
1. Create a `build-base` stage that includes `nodejs`, `npm`, `git`, and `-dev` packages
2. Create a `production` stage directly from `php:8.2-fpm-alpine` with only runtime dependencies
3. In the build stage, clean `node_modules/` after `npm run build`
4. Add `php artisan view:clear` before `npm run build`
5. Use selective `COPY --from=build` to exclude `node_modules/`

**New Dockerfile structure:**

```dockerfile
# =============================================
# Build stage: Full toolchain for compiling
# =============================================
FROM php:8.2-fpm-alpine AS build

# Install ALL dependencies (build + runtime)
RUN apk add --no-cache \
    git \
    curl \
    libpng-dev \
    libzip-dev \
    zip \
    unzip \
    sqlite \
    sqlite-dev \
    nodejs \
    npm \
    icu-dev \
    openssl

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_sqlite zip gd bcmath pcntl intl

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

ARG APP_VERSION=dev

# Copy composer files
COPY web-ui/composer.json web-ui/composer.lock ./

# Install PHP dependencies
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Copy package files for npm
COPY web-ui/package.json web-ui/package-lock.json ./

# Install npm dependencies
RUN npm ci

# Copy application source
COPY web-ui/ .

# Create .env from example (will be overridden by entrypoint if needed)
RUN cp .env.example .env

# Generate optimized autoloader (must come before artisan commands)
RUN composer dump-autoload --optimize

# Generate application key
RUN php artisan key:generate --force

# Stamp version from git tag into config
RUN sed -i "s/'version' => '.*'/'version' => '${APP_VERSION}'/" config/app.php

# Clear stale view cache before building frontend
RUN php artisan view:clear

# Build frontend assets
RUN npm run build

# Remove build-only artifacts that must NOT ship to production
RUN rm -rf node_modules

# =============================================
# Production stage: Minimal runtime image
# =============================================
FROM php:8.2-fpm-alpine AS production

# Install ONLY runtime dependencies (no -dev packages, no nodejs/npm/git)
RUN apk add --no-cache \
    curl \
    libpng \
    libzip \
    zip \
    unzip \
    sqlite \
    sqlite-libs \
    nginx \
    supervisor \
    icu-libs \
    openssl

# Install PHP extensions (must be compiled in this stage too)
RUN apk add --no-cache --virtual .build-deps \
        libpng-dev libzip-dev sqlite-dev icu-dev \
    && docker-php-ext-install pdo pdo_sqlite zip gd bcmath pcntl intl \
    && apk del .build-deps

# Install Composer (kept for potential future entrypoint needs)
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy application from build stage (node_modules already removed)
COPY --from=build /var/www/html /var/www/html

# Copy default configuration from source
WORKDIR /tmp/nodered
COPY config/managed_config.default.json ./config/managed_config.json
RUN cp config/managed_config.json /var/www/managed_config.json

# Return to application directory
WORKDIR /var/www/html

# Copy nginx configuration
COPY docker/web-ui/nginx.conf /etc/nginx/http.d/default.conf

# Copy supervisor configuration
COPY docker/web-ui/supervisord.conf /etc/supervisord.conf

# Copy entrypoint script
COPY docker/web-ui/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

# Create necessary directories and set permissions
RUN mkdir -p /var/www/html/storage/logs \
    && mkdir -p /var/www/html/storage/framework/cache \
    && mkdir -p /var/www/html/storage/framework/sessions \
    && mkdir -p /var/www/html/storage/framework/views \
    && mkdir -p /var/www/html/bootstrap/cache \
    && mkdir -p /etc/nginx/ssl \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/bootstrap/cache

# Expose HTTPS port
EXPOSE 443

# Start with supervisor (manages nginx + php-fpm)
ENTRYPOINT ["/entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisord.conf", "-n"]
```

**Key differences from current Dockerfile:**
- No shared `base` stage — build and production have separate dependency lists
- Build stage: keeps `nodejs`, `npm`, `git`, all `-dev` packages
- Production stage: NO `nodejs`, NO `npm`, NO `git`, NO `-dev` packages
- PHP extensions compiled in production with `.build-deps` pattern (install dev libs → compile → remove dev libs)
- `node_modules` deleted in build stage before `COPY --from=build`
- `view:clear` added before `npm run build`

### Phase 3: Verify

Run all validation gates (see below).

## Error Handling Strategy

- **npm install fails after removing packages:** Lockfile was not regenerated. Fix: delete `node_modules/` and `package-lock.json`, run `npm install` fresh.
- **Vite build fails:** Unlikely since only dead code removed. If it happens, check for any hidden postcss.config reference.
- **Docker build fails at PHP extension compilation:** The `.build-deps` pattern must include all `-dev` packages needed for `docker-php-ext-install`. The list in the blueprint above is complete.
- **Tests fail:** If any test references axios (unlikely — all tests use Laravel HTTP testing, not browser JS), the test must be updated.

## Validation Gates

### Gate 1: Local Frontend Build

```bash
cd web-ui && npm run build
```

Expected output:
- Build succeeds
- JS bundle ~62KB (gzip ~22KB) — down from 97.5KB (35.6KB gzip)
- CSS bundle similar or smaller than 61KB
- No errors or warnings about missing modules

### Gate 2: PHPUnit Tests

```bash
cd web-ui && php artisan test
```

Expected: 166 tests, 433 assertions — all GREEN.

### Gate 3: Playwright Browser Tests

```bash
cd web-ui && npx playwright test
```

Expected: 12 tests — all pass. These tests exercise real browser interaction (Alpine.js, fetch calls, navigation). If these pass, the axios removal had no runtime impact.

### Gate 4: Docker Build

```bash
# From project root
docker build --build-arg APP_VERSION=test -t webui-lean-test -f docker/web-ui/Dockerfile .
```

Expected: Build succeeds. Image size should be noticeably smaller.

### Gate 5: Docker Image Smoke Test

```bash
docker run --rm -d -p 8443:443 --name webui-lean-test webui-lean-test
# Wait for startup
sleep 5
curl -k https://localhost:8443/health
docker stop webui-lean-test
```

Expected: Returns "healthy".

### Gate 6: Verify No Node.js in Production Image

```bash
docker run --rm webui-lean-test which node
docker run --rm webui-lean-test which npm
docker run --rm webui-lean-test ls /var/www/html/node_modules
```

Expected: All three commands return "not found" or error — confirming node, npm, and node_modules are absent.

## Task Breakdown

Ordered list of implementation tasks for `/split-prp`:

1. [ ] **Delete `bootstrap.js` and update `app.js`** — Remove `import './bootstrap'` from `app.js`, delete `resources/js/bootstrap.js`
2. [ ] **Remove dead npm packages** — Remove `axios`, `postcss`, `autoprefixer` from `package.json`, regenerate `package-lock.json` via `npm install`
3. [ ] **Verify local build** — Run `npm run build`, confirm JS bundle is ~62KB
4. [ ] **Run PHPUnit tests** — `php artisan test` — 166 tests pass
5. [ ] **Run Playwright tests** — `npx playwright test` — 12 tests pass
6. [ ] **Restructure Dockerfile** — Split base into build-only and production-only stages, remove node_modules after build, add view:clear, remove nodejs/npm/git/-dev from production
7. [ ] **Test Docker build** — `docker build` succeeds, image size reduced
8. [ ] **Smoke test Docker image** — Container starts, `/health` returns healthy, no node/npm in image

## Quality Checklist

- [x] All necessary context included for single-pass implementation
- [x] Validation gates are copy-paste executable
- [x] References existing codebase patterns with file paths
- [x] Clear implementation path with correct dependency order
- [x] Error handling documented for each layer
- [x] No database or backend changes needed
- [x] Backward compatible — no breaking changes to local dev workflow
- [x] `concurrently` intentionally kept (used by `composer dev`)
- [x] `@playwright/test` intentionally kept (used by browser tests)

## Confidence Score: 9/10

**High confidence because:**
- Dead code confirmed via exhaustive grep (zero axios/postcss usage)
- Dockerfile changes are structural but well-understood patterns
- All validation gates are automated and pre-existing
- No business logic changes — purely build/infra optimization

**What would raise it to 10/10:**
- Actually building the Docker image and measuring the size delta (requires Docker daemon)
- Confirming the `.build-deps` pattern works correctly on `php:8.2-fpm-alpine` (standard Docker pattern, but untested in this specific context)
