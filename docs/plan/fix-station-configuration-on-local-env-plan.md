# Fix Station Configuration for Local Environment

## 1. Problem Description

When running Node-RED locally (outside of Docker), the "Stations Configuration" node fails to load the station data.

**Root Causes:**

1. **Incorrect Settings File Loaded:** Node-RED defaults to loading settings from `~/.node-red/settings.js` instead of the project's `settings.js`. The project's settings file already has the `fs` module enabled, but Node-RED must be explicitly told to use it.

2. **Incorrect Paths:** The `functions/stations-configuration.js` script is currently hardcoded to look for configuration files in Docker-specific absolute paths (e.g., `/shared-data/managed_config.json`), which do not exist on your local machine.

3. **Duplicate Settings Files (Potential Confusion):** There are two `settings.js` files in the project:
   - `./settings.js` - **Correct** - Has `fs` module enabled, uses `flows.json`
   - `./flows/settings.js` - **Incorrect** - No `fs` module, uses `flow.json`

---

## 2. Solution Plan

### Step 0: Clean Up Duplicate Settings File (Recommended)

Remove or rename the duplicate settings file to prevent confusion.

**File:** `flows/settings.js`

**Action:** Delete or rename this file. It has no `fs` module configured and references a different flow file (`flow.json` instead of `flows.json`).

```bash
# Option A: Delete it
rm flows/settings.js

# Option B: Rename it (if you want to keep it for reference)
mv flows/settings.js flows/settings.js.bak
```

**Why:** This file could accidentally be loaded if Node-RED is started from the `flows/` directory, causing the same "fs module not available" error.

---

### Step 1: Update the Node-RED Function

Add a relative path to the configuration loader so it can find the config file in your local project directory.

**File:** `functions/stations-configuration.js`

**Action:** Modify the `CONFIG_PATHS` array to include a local path.

**Current Code (lines 44-48):**

```javascript
const CONFIG_PATHS = [
    '/shared-data/managed_config.json',           // Docker shared volume
    '/data/config/managed_config.json',           // Alternative mount path
    '/data/config/managed_config.default.json'    // Bundled default file
];
```

**New Code:**

```javascript
const CONFIG_PATHS = [
    '/shared-data/managed_config.json',           // Docker shared volume (K8s/Docker persistent)
    '/data/config/managed_config.json',           // Alternative mount path
    'config/managed_config.json',                 // Local project path (run from project root)
    '/data/config/managed_config.default.json'    // Bundled default file (Day 0 fallback)
];
```

**Note:** The local path `config/managed_config.json` is placed before the default fallback so user-managed configs take priority.

---

### Step 2: Sync Functions to Flows

After editing `functions/stations-configuration.js`, sync the changes to `flows.json`.

```bash
npm run sync
```

This updates the function code embedded in `flows.json`.

---

### Step 3: Run Node-RED with Project Settings

Run Node-RED from the project root with `--userDir .` to ensure it uses the project's `settings.js` file.

**Command:**

```bash
cd /path/to/nodered-simulator_20260124
node-red --userDir .
```

**Explanation:**

- `--userDir .` - Sets the "User Directory" to the current directory. Node-RED will:
  - Automatically load `./settings.js` (which has `fs` enabled)
  - Use `./flows.json` as the flow file
  - Resolve relative paths from this directory

**Alternative (explicit settings path):**

```bash
node-red --userDir . --settings ./settings.js
```

---

### Step 4: Verification

1. Stop any running Node-RED instances:
   ```bash
   pkill -f node-red
   ```

2. Start Node-RED from the project root:
   ```bash
   node-red --userDir .
   ```

3. Check the startup logs for:
   ```
   Settings file : /path/to/nodered-simulator_20260124/settings.js
   ```
   This confirms the correct settings file is loaded.

4. Open the Node-RED Debug sidebar (http://127.0.0.1:1880/).

5. Deploy the flows (if needed) or wait for automatic initialization.

6. Look for the success message in the debug panel:
   ```
   [Stations Config] Loaded from: config/managed_config.json
   [Stations Config] Loaded X station(s)
   ```

---

## 3. Troubleshooting

| Symptom | Cause | Solution |
|---------|-------|----------|
| "fs module not available" | Wrong settings.js loaded | Ensure you used `--userDir .` from project root |
| "No config file found at any path" | Config file missing | Verify `config/managed_config.json` exists |
| "Settings file : ~/.node-red/settings.js" in logs | Started from wrong directory | `cd` to project root before running `node-red` |
| Flow file not found | Using `flows/settings.js` | Delete or rename `flows/settings.js` |

---

## 4. Files Changed

| File | Action | Description |
|------|--------|-------------|
| `flows/settings.js` | DELETE | Remove duplicate settings file |
| `functions/stations-configuration.js` | EDIT | Add local config path |
| `flows.json` | AUTO | Updated via `npm run sync` |

---

## 5. Quick Reference

**After implementation, use this command to start Node-RED locally:**

```bash
cd /path/to/nodered-simulator_20260124
node-red --userDir .
```

**To verify fs module is available, check for this in startup:**
```
Settings file : /path/to/nodered-simulator_20260124/settings.js
```
