# Project Brief: Node-RED Simulator Configuration Manager

## 1. Project Overview

The primary goal is to build a web application to manage the configuration for a Node-RED based IoT device simulator. The application will provide a user-friendly interface for CRUD (Create, Read, Update, Delete) operations on device templates, stations, and device instances. The core function is to allow users to safely build and validate a configuration and then deploy it to a running Node-RED instance via an API call.

-   **Target Users:** Developers and testers who need to simulate IoT device data for platform testing.
-   **Core Value:** To replace manual editing of complex JSON/JS configuration directly in the NodeRED web UI with a structured, validated, Condition handling, and user-friendly web interface, reducing errors, resonable and realistic data configuration and speeding up the simulation setup process.

---

## 2. Architecture & Data Flow

The application will act as a centralized manager for the simulator's configuration. The data flow is as follows:

1.  **Initial Seeding:** On first run, the application will read the existing `device_templates.json` and `stations-configuration.js` files to populate a local SQLite database. This database will become the new "source of truth".
2.  **User Management:** All CRUD operations performed by the user in the UI will modify the data in the SQLite database only.
3.  **Condition Handling:** The application will handle the condition handling for the configuration reasonable and realistic data as real world data. For example: 
    a. if set waterpump OFF then can not set the current to be more than 0. 
    b. if set the current to be more than 0 then the waterpump will turn ON not OFF. 
    c. if set the MOBILE_PUMP TURN_OFF = 1 then can not set the STATUS_PUMP_ON to 1
    d. if set the STATUS_PUMP_ON to 1 then can not set the MOBILE_PUMP TURN_OFF to 1
4.  **Deployment Process:** When the "Deploy" button is clicked:
    a. The application exports the current state from its SQLite database into a master JSON configuration file (e.g., `managed_config.json`).
    b. It executes `convert-json-to-configuration.js` to transform `managed_config.json` into the format required by the simulator (`device_templates.json` and `stations-configuration.js`).
    c. It executes `sync-functions.js` which uses the newly generated files to create the final `simulator_flow.json`.
    d. It sends the `simulator_flow.json` content to the Node-RED server via an HTTP POST request to the `/flows` endpoint.
    e. It triggers a restart of the Node-RED flow to apply the new configuration.

---

## 3. Data Model (SQLite Database Schema) (Optional)

Please create the following database tables:

1.  **`device_templates`**
    -   `id` (PK)
    -   `template_id` (string, unique)
    -   `template_name` (string)
    -   `config_json` (json) - Stores the full template configuration.

2.  **`stations`**
    -   `id` (PK)
    -   `station_id` (string, unique)
    -   `station_name` (string)
    -   `config_json` (json) - Stores station-specific settings.

3.  **`devices`**
    -   `id` (PK)
    -   `station_id` (FK references `stations.id`)
    -   `template_id` (FK references `device_templates.id`)
    -   `device_id` (string, unique)
    -   `commu_id` (string)
    -   `device_name` (string)
    -   `is_offline` (boolean, default: false)
    -   `overrides_json` (json, nullable) - Stores sensor-specific overrides.

---

## 4. Core Features (Phased Development)

Let's build this application step-by-step.

### PHASE 1: Read, Display, and Deploy (Core Loop)

1.  **Setup Laravel Project:** Initialize a new Laravel project with SQLite as the database driver.
2.  **Database Migrations:** Create the database migrations for the tables defined in the Data Model section.
3.  **Seeding Script:** Create a command (`php artisan seed:from-files`) that reads the initial data from `/functions/device_templates.json` and `/functions/stations-configuration.js` and populates the SQLite database.
4.  **Stations View (Read-Only):**
    -   Create a route `GET /stations`.
    -   This page should display a table of all stations. Columns: `Station ID`, `Station Name`, `Device Count`.
    -   Each station name should be a link to its detail page (`/stations/{id}`).
5.  **Station Detail View (Read-Only):**
    -   Create a route `GET /stations/{id}`.
    -   Display the station's details to visual station as a table view of the stations with the configuration with a table view.
    -   Display station and own devices instance in the station with the configuration with station detail screen. Below the details, display a table of all devices assigned to this station. Columns: `Device ID`, `Device Name`, `Template Name`, `Status (Online/Offline)`.
    -   Display device and own sensors in the device with the configuration with device detail screen. Below the details, display a table of all sensors assigned to this device. Columns: `Sensor ID`, `Sensor Name`, `Sensor Type`, `Status (Online/Offline)`.
    -   Display device template and initial sensors in the device template with the configuration with device template detail screen. Below the details, display a table of all sensors assigned to this device. Columns: `Sensor ID`, `Sensor Name`, `Sensor Type`, `Status (Online/Offline)`.
6.  **Deployment Logic (Backend Only):**
    -   Create a route `POST /deploy`.
    -   This route should execute the full deployment process as described in the "Architecture" section (export from DB, run conversion scripts, make API call to Node-RED). For now, we can trigger this manually.
7.  **Deploy Button:**
    -   Add a "Deploy" button to the main stations page. This button should trigger the `POST /deploy` route 
    -   Allow to save the configuration data as the JSON files.
    -   Allow to convert the saved JSON file to the configuration data to the format that can be used by the Node-RED simulator.
    -   Allow to synchronize the configuration data to the Node-RED simulator as simulator_flow.json files.
    -   Allow to restart the node-red server to apply the new configuration.
    -   Deploy the configuration to the Node-RED server.
    -   Display a success or failure message.

---

## 5. Technical Stack

-   **Backend Framework:** **Laravel (PHP)**
-   **Frontend Styling:** **shadcn/ui** (integrated with Laravel Blade components)
-   **Database:** **SQLite** (Optional)
-   **Node-RED API Endpoint:** `POST https://nodered.rpro.digitalsmart.city:1880/flows`

---

## 7. Integration approach:
    - Node-RED server is the main responsibility to simulator the MQTT data and publish the data to the MQTT brokers.
    - This web UI is the main responsibility to manage the configuration data and deploy the configuration to the Node-RED server. It not directly modify the Node-RED server configuration data.
    - Node-RED and Web UI will be running on the same server.

---

## 7. Important Constraints

-   **No Icons/Emojis:** The final UI must not contain any icons or emojis. Use text labels for all actions (e.g., "Edit", "Delete", "Add New Station").
-   **Do Not Modify Core Scripts:** The Laravel application must **NOT** modify the logic inside the existing `.js` files located in the `/functions/` directory. It should only execute them as part of the deployment process and overwrite the `device_templates.json` and `stations-configuration.js` files with its generated versions.
