# Deployment Checklist

**Project:** Node-RED Simulator
**Version:** v4.21
**Last Updated:** February 14, 2026

Use this checklist when deploying the Web UI to production or staging environments.

---

## Pre-Deployment

- [ ] **Backup existing database**

  ```bash
  cp storage/database.sqlite storage/database.sqlite.backup-$(date +%Y%m%d)
  ```

- [ ] **Pull latest code**

  ```bash
  git pull origin main
  ```

- [ ] **Install/update PHP dependencies**

  ```bash
  composer install --no-dev --optimize-autoloader
  ```

- [ ] **Install/update NPM dependencies**
  ```bash
  npm ci
  ```

---

## Database

- [ ] **Run database migrations**

  ```bash
  php artisan migrate --force
  ```

- [ ] **Verify migrations applied**
  ```bash
  php artisan migrate:status
  ```

---

## Assets & Configuration

- [ ] **Build production assets**

  ```bash
  npm run build
  ```

- [ ] **Clear all caches**

  ```bash
  php artisan config:clear
  php artisan route:clear
  php artisan view:clear
  php artisan cache:clear
  ```

- [ ] **Rebuild caches for production**
  ```bash
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  ```

---

## Environment

- [ ] **Verify .env settings**
  - `APP_ENV=production`
  - `APP_DEBUG=false`
  - `APP_URL` is correct
  - Database credentials are correct
  - Node-RED API URL is configured

- [ ] **Check storage permissions**
  ```bash
  chmod -R 775 storage bootstrap/cache
  chown -R www-data:www-data storage bootstrap/cache
  ```

---

## CI/CD Pipeline (GitLab)

All jobs are `when: manual` — trigger from **Pipelines > Run pipeline** on `main`.

| Job | When to trigger | Skip if |
|-----|----------------|---------|
| `build-nodered` + `deploy-nodered` | Flow/function/config changes | No Node-RED changes |
| `build-webui` + `deploy-webui` | View/controller/asset changes | No web-ui changes |
| `build-cctv-simulator` + `deploy-cctv-simulator` | Python service changes | No cctv-simulator changes |

---

## Post-Deployment Verification

- [ ] **Test application loads**
  - Navigate to homepage
  - Check no PHP errors displayed

- [ ] **Verify stations page**
  - `/stations` loads correctly
  - Table displays existing data

- [ ] **Verify devices page**
  - `/devices` loads correctly
  - Device cards render properly

- [ ] **Verify templates page**
  - `/templates` loads correctly
  - Filter dropdowns work

- [ ] **Verify CCTV device detail** (v4.21)
  - Open a CCTV device detail page
  - 2-column layout: `cctv_config.json` (left) + `ftp_config.json` (right)
  - FTP chips switch between targets, passwords masked as `****`
  - Non-CCTV devices still show sensors table

- [ ] **Verify CCTV device edit** (v4.21)
  - Open a CCTV device edit page
  - Snapshot interval field pre-filled from template/override
  - FTP chip toggle shows per-target form (single-select)
  - Template dropdown auto-selects current template
  - Save and verify overrides persist

- [ ] **Verify CCTV template detail** (v4.21)
  - Open CCTV_v1 template page
  - Shows `cctv_defaults.json` card (not empty sensors table)
  - Non-CCTV templates still show sensors table

- [ ] **Verify CCTV simulator** (v4.20+)
  - Check pod logs: `kubectl logs deployment/cctv-simulator-0-app`
  - Confirm snapshots uploading to FTP targets
  - Verify `${VAR}` env var resolution in FTP passwords (v4.21)

- [ ] **Test navigation**
  - All menu links work
  - Search modal opens (`⌘K`)
  - Theme toggle works

- [ ] **Test deploy functionality**
  - Click deploy button
  - Confirm dialog appears
  - Check Node-RED receives configuration

---

## Rollback Procedure

If deployment fails:

1. **Restore database backup**

   ```bash
   cp storage/database.sqlite.backup-YYYYMMDD storage/database.sqlite
   ```

2. **Revert code**

   ```bash
   git checkout HEAD~1
   ```

3. **Rebuild caches**
   ```bash
   php artisan config:cache
   php artisan route:cache
   ```

---

## Quick Commands Reference

| Task                    | Command                                      |
| ----------------------- | -------------------------------------------- |
| Start dev server        | `cd web-ui && php artisan serve --port=8001` |
| Start Vite dev          | `cd web-ui && npm run dev`                   |
| Build for production    | `cd web-ui && npm run build`                 |
| Run migrations          | `cd web-ui && php artisan migrate`           |
| Run PHPUnit tests       | `cd web-ui && php artisan test`              |
| Run Playwright tests    | `cd web-ui && npx playwright test`           |
| Run CCTV simulator tests| `cd cctv-simulator && python -m pytest tests/ -v` |
| Clear all caches        | `cd web-ui && php artisan optimize:clear`    |
| Sync Node-RED functions | `npm run sync`                               |

---

**Deployment completed by:** ******\_\_\_\_******  
**Date:** ******\_\_\_\_******  
**Environment:** ☐ Staging ☐ Production
