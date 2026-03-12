# Node-RED Simulator - User Manual

**Version:** 2.1
**Last Updated:** February 20, 2026

A step-by-step guide for managing stations and devices to generate MQTT traffic for your Node-RED simulator.

---

## Table of Contents

1. [Getting Started](#1-getting-started)
2. [Creating Your First Station](#2-creating-your-first-station)
3. [Adding Devices to a Station](#3-adding-devices-to-a-station)
4. [Managing Sensors](#4-managing-sensors)
5. [Deploying Your Configuration](#5-deploying-your-configuration)
6. [Common Tasks](#6-common-tasks)
7. [Troubleshooting](#7-troubleshooting)

---

## 1. Getting Started

### Accessing the Web UI

1. Open your browser and navigate to the Web UI URL (e.g., `http://localhost:8000`)
2. You will see the **Stations** page as the default landing page

### Understanding the Navigation

| Menu Button       | Description                            |
| ----------------- | -------------------------------------- |
| `$ cd /stations`  | View and manage stations               |
| `$ cd /devices`   | View all devices across stations       |
| `$ cd /templates` | Browse available device templates      |
| `$ find`          | Search across all stations and devices |
| `↺ deploy`        | Deploy configuration to Node-RED       |

---

## 2. Creating Your First Station

A **Station** represents a physical location or installation that contains multiple devices.

### Step 1: Open Create Station Form

1. Navigate to **Stations** (`$ cd /stations`)
2. Click the **+ new station** button (orange button, top right)

### Step 2: Fill in Station Details

| Field                     | What to Enter                                                         | Example                      |
| ------------------------- | --------------------------------------------------------------------- | ---------------------------- |
| **station_code**          | Short unique key (lowercase, alphanumeric) — used as config key and MQTT prefix | `petchaburi01`    |
| **station_name**          | Human-readable name                                                   | `Petchaburi Pump Station 01` |
| **area**                  | Catchment area in m²                                                  | `15000`                      |
| **runoff**                | Runoff coefficient (0.0 - 1.0)                                        | `0.35`                       |
| **rain_to_rise_delay**    | Delay in minutes                                                      | `20`                         |
| **passive_drainage_rate** | Drainage rate in m³/s                                                 | `0.05`                       |
| **mqtt_targets**          | Select target MQTT clusters                                           | `dev-cluster, test-cluster`  |
| **simulate_mode**         | Enable simulation                                                     | ✅ (checked)                 |

> **Note:** `station_id` (UUID v4) is auto-generated on save — you do not need to enter it.

### Step 3: Save the Station

1. Review your entries
2. Click the **$ create** button
3. You will be redirected to the new station's detail page
4. A green success message confirms: "Station created successfully."

---

## 3. Adding Devices to a Station

**Devices** are the individual sensors and actuators at a station (water pumps, gates, sensors).

### Step 1: Navigate to Station Detail

1. Go to **Stations** and click on your station row
2. You'll see the station's configuration and device list

### Step 2: Open Device Creation Form

1. Click the **+ Add Device** button (orange button)

### Step 3: Select Device Template

Choose the appropriate template for your device:

| Template                | Use Case                  |
| ----------------------- | ------------------------- |
| Water Gate v1           | Sluice gates, water gates |
| Water Pump v1           | Fixed water pumps         |
| Mobile Pump v1          | Mobile/temporary pumps    |
| Water Propulsion v1     | Water propulsion devices  |
| Water Level Sensor v1   | Water level measurement   |
| Rainfall Sensor v1      | Rain gauge measurement    |
| Water Quality Sensor v1 | Water quality monitoring  |
| CCTV Snapshot v1        | CCTV camera simulation    |

### Step 4: Fill Device Details

| Field                  | What to Enter           | Example                  |
| ---------------------- | ----------------------- | ------------------------ |
| **device_template_id** | Select from dropdown    | `Water Pump v1`          |
| **device_name**        | Descriptive name        | `Main Drainage Pump #1`  |
| **device_id**          | Auto-generated UUID     | (leave as-is)            |
| **commu_id**           | Auto-generated          | (read-only)              |
| **is_offline**         | Start device as offline | ☐ (unchecked for online) |

### Step 5: Save the Device

1. Click **$ create**
2. You'll return to the station detail page
3. The new device appears in the device list

---

## 4. Managing Sensors

Each device has sensors that can be customized.

### Viewing Sensors

1. Go to **Devices** (`$ cd /devices`)
2. Click on a device card to view its detail
3. Scroll down to the **Sensors** section

### Editing Sensor Values

To customize a sensor's simulation parameters:

1. Find the sensor row in the table
2. Click the **edit** button
3. Modify the values:
   - **initial_value**: Starting value for simulation
   - **min**: Minimum allowed value
   - **max**: Maximum allowed value
4. Click **save** to apply changes

The sensor status will change from "Default" to "Overridden".

### Resetting Sensors to Default

1. Find an overridden sensor (shows "Overridden" status)
2. Click the **reset** button
3. The sensor returns to template default values

### Taking Sensors Offline

1. Find the sensor row
2. Toggle the **status switch** to OFF
3. The sensor stops generating MQTT traffic

---

## 5. Deploying Your Configuration

After creating stations and devices, deploy your configuration to Node-RED.

### Method 1: Global Deploy Button

1. Click the **↺ deploy** button in the top navigation
2. Confirm the deployment dialog
3. Wait for the confirmation message

### Method 2: Station-Specific Deploy

1. Navigate to a station detail page
2. Click **↺ deploy new config** button
3. Confirm the deployment

### What Happens During Deployment

1. All station and device configurations are serialized
2. The `managed_config.json` file is updated
3. Node-RED reloads the flow configuration
4. MQTT traffic begins based on your settings
5. For CCTV devices, FTP targets are auto-generated from template defaults combined with station mqtt_targets
6. The CCTV Simulator automatically picks up CCTV_v1 devices from the updated config

---

## 6. Common Tasks

### Edit a Station

1. Navigate to the station detail page
2. Click the **Edit** button
3. Modify the fields
4. Click **Update** to save

### Delete a Station

> ⚠️ **Warning:** Deleting a station also deletes all its devices!

1. Navigate to the station detail page
2. Click the **Delete** button
3. Confirm the deletion

### Filter Stations by MQTT Target

1. Go to **Stations** (`$ cd /stations`)
2. Use the **--all-target-cluster** dropdown
3. Select a specific cluster to filter

### Search for Anything

1. Click the **$ find** button or press `⌘K` (Mac) / `Ctrl+K` (Windows)
2. Type your search term
3. Results show matching stations, devices, and templates
4. Click a result to navigate directly

### Enable/Disable a Station

1. Navigate to the station detail page
2. Click the **Enable/Disable** toggle button
3. Disabled stations are skipped during simulation (but remain in the configuration)
4. Changes take effect after deployment

### Toggle Device Online/Offline

1. Go to the device detail page
2. Toggle the **is_offline** switch in the device configuration
3. Changes take effect after deployment

---

## 7. Troubleshooting

### Station Code Already Exists

**Problem:** "The station_code has already been taken"

**Solution:** Choose a different, unique station_code

### Device Not Appearing in MQTT

**Problem:** Device created but no MQTT messages

**Checklist:**

1. Is the device's `is_offline` set to false?
2. Is the station's `simulate_mode` enabled?
3. Did you click **Deploy** after creating the device?

### Sensors Showing Wrong Values

**Problem:** Sensor values don't match what you set

**Solution:**

1. Check if the sensor is set to "Default" or "Overridden"
2. If "Default", click **edit** to customize
3. Click **save** and then **deploy**

### Deploy Not Working

**Problem:** Deploy button does nothing

**Checklist:**

1. Check if Node-RED service is running
2. Verify network connectivity to Node-RED
3. Check browser console for errors

---

## Quick Reference Card

| Task           | Steps                                                                  |
| -------------- | ---------------------------------------------------------------------- |
| Create Station | Stations → + new station → Fill form → $ create                        |
| Add Device     | Station detail → + Add Device → Select template → Fill form → $ create |
| Edit Sensor    | Device detail → Sensors table → edit → Modify → save                   |
| Deploy         | Click ↺ deploy → Confirm                                               |
| Search         | Click $ find or ⌘K → Type query → Click result                         |
| Toggle Theme   | Click moon/sun icon (top right)                                        |

---

**Need Help?** Contact your system administrator or refer to the technical documentation.
