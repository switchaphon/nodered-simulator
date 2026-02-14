/**
 * Function: Split Stations & devices data
 * Node ID: 29e033cad0c56ad5
 * Group: 69bce6bf58a8a979
 */

const DEBUG = false;

const deviceTemplates = flow.get("_device_templates");
const stations = flow.get("_stations");

// Send station data separately, using node.send() instead of return
for (let stationId in stations) {
  const station = stations[stationId];

  // Skip disabled stations (enabled === false, missing key = enabled)
  if (station.enabled === false) {
    if (DEBUG) node.warn(`Skipping disabled station: ${stationId}`);
    continue;
  }

  station.id = stationId;
  const stationOut = []; // array for each station
  const deviceGroups = {}; // key = measurement|type

  for (let d of station.devices) {
    if (d.offline) continue; // skip offline devices

    const template = deviceTemplates[d.template] || {};
    const measurement = template.measurement || "UNKNOWN";
    const type = template.type || "null";
    const key = `${measurement}|${type}`;
    const commu_id = d.commu_id;
    const override = d.override_sensors || {};
    const tmplSensors = template.sensors || {};
    const overridedSensors = {};

    for (let sensorKey in tmplSensors) {
      // Skip sensor if in offline_sensors list
      if (Array.isArray(d.offline_sensors) && d.offline_sensors.includes(sensorKey)) continue;

      const templateSensor = tmplSensors[sensorKey] || {};
      const overrideSensor = override[sensorKey] || {};

      // Merge all keys from template + override (override has priority)
      const mergedSensor = { ...templateSensor, ...overrideSensor };

      overridedSensors[sensorKey] = mergedSensor;
    }

    if (!deviceGroups[key]) {
      deviceGroups[key] = {
        measurement,
        type,
        devices: {}
      };
    }

    deviceGroups[key].devices[commu_id] = {
      id: d.id,
      template: d.template,
      override_sensors: overridedSensors,
      offline: false,
      offline_sensors: d.offline_sensors || [],
    };
  }

  // Create output for each measurement-type group of this station
  for (let key in deviceGroups) {
    const group = deviceGroups[key];
    stationOut.push({
      payload: {
        station_id: stationId,
        measurement: group.measurement,
        type: group.type,
        devices: group.devices,
        area: station.area ?? null,
        runoff: station.runoff ?? null,
        rain_to_rise_delay: station.rain_to_rise_delay ?? null,
        passive_drainage_rate: station.passive_drainage_rate ?? null,
        mqtt_targets: station.mqtt_targets ?? [],
        simulate_mode: station.simulate_mode ?? true,
      }
    });
  }

  if (DEBUG) {
    node.warn("=== Split Stations & devices data ===");
    node.warn(`Station ${stationId}: Generated ${stationOut.length} device groups`);
    stationOut.forEach((msg, idx) => {
      node.warn(`Message ${idx}: measurement=${msg.payload.measurement}, type=${msg.payload.type}, simulate_mode=${msg.payload.simulate_mode}`);
    });
  }

  // Send data for each station immediately
  node.send([stationOut]);
}

// No need to return since node.send() was used
return null;


//----


// const deviceTemplates = flow.get("device_templates");
// const stations = flow.get("stations");

// const out = [];

// for (let stationId in stations) {
//   const station = stations[stationId];
//   const stationPrefix = stationId.toUpperCase();
//   const timestamp = Date.now();

//   const deviceGroups = {}; // key = measurement|type

//   for (let d of station.devices) {
//     if (d.offline) continue;

//     const template = deviceTemplates[d.template] || {};
//     const measurement = template.measurement || "UNKNOWN";
//     const type = template.type || null;
//     const key = `${measurement}|${type}`;
//     const commu_id = d.commu_id;

//     const override = d.override_sensors || {};
//     const tmplSensors = template.sensors || {};
//     const mergedSensors = {};

//     for (let sensorKey in tmplSensors) {
//       if (Array.isArray(d.offline_sensors) && d.offline_sensors.includes(sensorKey)) continue;

//       const overrideSensor = override[sensorKey] || {};
//       const templateSensor = tmplSensors[sensorKey] || {};
//       mergedSensors[sensorKey] = { ...templateSensor, ...overrideSensor };
//     }

//     if (!deviceGroups[key]) {
//       deviceGroups[key] = {
//         measurement,
//         type,
//         devices: [],
//       };
//     }

//     deviceGroups[key].devices.push({
//       id: d.id,
//       commu_id,
//       template: d.template,
//       sensors: mergedSensors
//     });
//   }

//   // Convert each group to MQTT JSON format
//   for (let key in deviceGroups) {
//     const group = deviceGroups[key];
//     const topic = group.type === null
//       ? `data_stream/${stationId}/${group.measurement.toLowerCase()}`
//       : `data_stream/${stationId}/${group.measurement.toLowerCase()}/${group.type.toLowerCase()}`;

//     const payload = {
//       station: stationId,
//       measurement: group.measurement,
//       type: group.type,
//       timestamp
//     };

//     // Flatten sensors according to desired format
//     for (let device of group.devices) {
//       const deviceId = device.id.toUpperCase();
//       const commuId = device.commu_id;
//       const templateName = device.template.toUpperCase().replace(/[^A-Z0-9]/g, ''); // optional cleanup
//       const deviceLabel = `${stationPrefix}-${commuId}-${templateName}`;

//       for (let sensorKey in device.sensors) {
//         const val = device.sensors[sensorKey].initial_value;
//         if (val !== undefined) {
//           payload[`${deviceLabel}_${sensorKey}`] = val;
//         }
//       }
//     }

//     // Send as array for MQTT with mqtt_target
//     (station.mqtt_targets || []).forEach(target => {
//       out.push({
//         topic,
//         payload,
//         mqtt_target: target
//       });
//     });
//   }
// }

// return [out];