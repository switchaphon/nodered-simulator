# Setup Test Environment Using Function Node

**For Node-RED versions without Console tab**

---

## 🎯 What We're Going to Do:

Create a simple flow with 2 nodes:
1. **Inject Node** - Button to trigger the setup
2. **Function Node** - Sets the flow context variables

**Time needed:** 5 minutes

---

## 📋 Step-by-Step Instructions

### Step 1: Open Node-RED (1 minute)

Open your browser and go to: **http://127.0.0.1:1880**

---

### Step 2: Add an Inject Node (1 minute)

#### 2.1 Find the Inject Node
Look at the **left sidebar** (node palette), find the "common" section

```
┌────────────────┐
│  Node Palette  │
│                │
│  📍 common     │
│    inject      │ ← This one!
│    debug       │
│    function    │
│    ...         │
└────────────────┘
```

#### 2.2 Drag to Canvas
**Drag** the **inject** node onto the canvas (middle area)

---

### Step 3: Add a Function Node (1 minute)

#### 3.1 Find the Function Node
In the same left sidebar, find **function** (under "common" or "function" section)

#### 3.2 Drag to Canvas
**Drag** the **function** node onto the canvas, next to the inject node

---

### Step 4: Add a Debug Node (1 minute)

#### 4.1 Find the Debug Node
In the left sidebar, find **debug**

#### 4.2 Drag to Canvas
**Drag** the **debug** node onto the canvas

---

### Step 5: Connect the Nodes (30 seconds)

Now connect them in a line:

```
┌────────┐     ┌──────────┐     ┌───────┐
│ inject │ --> │ function │ --> │ debug │
└────────┘     └──────────┘     └───────┘
```

#### How to Connect:
1. Click and hold the **small circle** on the right side of the inject node
2. Drag to the **left side** of the function node
3. Release

Repeat:
1. Click the **small circle** on the right of the function node
2. Drag to the **left side** of the debug node
3. Release

---

### Step 6: Configure the Function Node (2 minutes)

#### 6.1 Open Function Editor
**Double-click** the **function** node

You'll see a dialog box open with:
- Name field at the top
- Code editor in the middle
- Setup, Close tabs
- Done/Cancel buttons at bottom

#### 6.2 Set the Name
In the **Name** field, type: `Setup Test Case 1`

#### 6.3 Copy the Code
**Delete any existing code** in the editor, then **copy and paste** this:

```javascript
// Setup Test Case 1: NORMAL mode, no error, pump OFF
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);

// Verify and return results
const result = {
    mode: flow.get("prev_STATION888-001-WATERPUMP_MODE"),
    error: flow.get("prev_STATION888-001-WATERPUMP_ERROR"),
    pumpStatus: flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON")
};

node.warn("Test environment configured:");
node.warn(JSON.stringify(result, null, 2));

return { payload: result };
```

#### 6.4 Click Done
Click the **Done** button at the bottom right

---

### Step 7: Deploy the Flow (30 seconds)

#### 7.1 Click Deploy
Look at the **top right** of the screen for a red **Deploy** button

#### 7.2 Wait for Confirmation
You should see "Successfully deployed" message

---

### Step 8: Execute the Setup (30 seconds)

#### 8.1 Open Debug Panel
Click the **bug icon (🐛)** on the right sidebar to open the debug panel

#### 8.2 Clear Debug Messages
Click the **trash/clear icon** at the top of the debug panel

#### 8.3 Click the Inject Button
Look at the inject node on your canvas - it has a **small blue square button** on its left side

**Click it!**

---

### Step 9: Verify Setup (1 minute)

#### 9.1 Check Debug Output
In the debug panel, you should see:

```
"Test environment configured:"
{
  "mode": "NORMAL",
  "error": 0,
  "pumpStatus": 0
}
```

#### 9.2 Verify Values
✅ **mode** should be `"NORMAL"`
✅ **error** should be `0`
✅ **pumpStatus** should be `0`

If you see all these values, **SUCCESS!** Your test environment is ready!

---

## 🎉 You're Ready to Test!

### What You Just Did:
✅ Created a setup flow with 3 nodes
✅ Set all required flow context variables
✅ Verified they were set correctly

### Next Step: Send a Test Command

Now you need to send the actual test command. You have 3 options:

---

## Option A: Send Command via Web UI (Easiest)

### Step 1: Start Web UI (if not running)
```bash
cd web-ui
php artisan serve --port=8001
```

### Step 2: Open Web UI
Go to: **http://127.0.0.1:8001**

### Step 3: Send Command
1. Find station **station888**
2. Find device **001-WATERPUMP**
3. Click "Send Command" or similar button
4. Set `switch_on: 1` (turn ON)
5. Click Send

### Step 4: Watch Debug Panel
Switch back to Node-RED and watch the debug panel for messages!

---

## Option B: Send Command via Function Node (Recommended if no Web UI)

### Create Another Function Node:

#### B.1 Add New Nodes
Add:
- 1 inject node
- 1 function node
- 1 mqtt out node

Connect: inject → function → mqtt out

#### B.2 Configure Function Node
Double-click function node and paste:

```javascript
const timestamp = Date.now();
const commandId = `test-001-${timestamp}`;

return {
    topic: "data_command/station888/water_pump",
    payload: {
        id: commandId,
        status: "CREATED",
        serial: "STATION888-001-WATERPUMP",
        stationCode: "station888",
        measurement: "WATER_PUMP",
        switch_on: 1,
        timestamp: timestamp
    }
};
```

#### B.3 Configure MQTT Out Node
Double-click mqtt out node:
- Server: dev.rpro.digitalsmart.city:1883
- Leave topic blank (set by msg.topic)
- Click Done

#### B.4 Deploy and Click
Click Deploy, then click the inject button

---

## Option C: Send Command via MQTT Tool

Use MQTT Explorer or similar:
- **Topic:** `data_command/station888/water_pump`
- **Payload:**
```json
{
  "id": "test-001",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012345678
}
```

---

## 📊 What to Watch For (After Sending Command)

In the Node-RED debug panel, you should see messages appearing:

### Expected Message Sequence:

```
t=0s    → KEEPALIVE #1
t=3s    → KEEPALIVE #2
t=9s    → INITIATED
t=9s    → KEEPALIVE #3
t=12s   → KEEPALIVE #4
t=19s   → data_stream ⭐ MUST appear here!
t=20s   → SUCCESS
```

**⭐ Critical:** data_stream MUST appear BEFORE SUCCESS

### Look for Debug Warnings:

You should also see warnings in debug panel like:
```
"Looking for device with commu_id: 001-WATERPUMP in station station888"
"Successfully prepared data_stream trigger for device 001-WATERPUMP"
"Triggered data_stream (simulate_mode: true/false)"
"Final status: SUCCESS (data_stream scheduled with updated status)"
```

---

## 🔧 Complete Test Flow Example

Here's what your complete test setup might look like:

```
┌──────────┐     ┌──────────────┐     ┌───────┐
│ Setup    │ --> │ Setup Test   │ --> │ debug │
│ Inject   │     │ Case 1 Func  │     └───────┘
└──────────┘     └──────────────┘

┌──────────┐     ┌──────────────┐     ┌──────────┐
│ Send Cmd │ --> │ Build WATER_ │ --> │ mqtt out │
│ Inject   │     │ PUMP Command │     └──────────┘
└──────────┘     └──────────────┘
```

---

## 🎯 For Other Test Cases

### Test Case 2: ERROR Mode
Change the function code to:
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 1);  // ← Error flag!
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

### Test Case 3: INTERRUPT1 Mode
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT1");  // ← Different mode
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

---

## 💡 Pro Tips

### Tip 1: Create Multiple Setup Buttons
Create one inject+function combo for each test case:
- "Setup TC1: NORMAL"
- "Setup TC2: ERROR"
- "Setup TC3: INTERRUPT1"
- etc.

### Tip 2: Add Status Node
Add a "status" node to show when setup is complete

### Tip 3: Group Related Nodes
Use groups (if available) to organize setup nodes vs command nodes

---

## 🐛 Troubleshooting

### Problem: Don't see any output in debug panel
**Solution:**
- Make sure debug panel is open (bug icon 🐛)
- Check the debug node is enabled (not showing "disabled" text)
- Look at the debug node - there should be a green dot below it when active

### Problem: "flow is not defined" error
**Solution:**
- This shouldn't happen in a function node
- If it does, try restarting Node-RED
- Check you're using a "function" node, not a "template" node

### Problem: Setup works but values are null
**Solution:**
- Click the inject button again
- Check the function node code has no typos
- Verify you clicked Deploy after editing

### Problem: After sending command, nothing happens
**Solution:**
- Check MQTT broker connection
- Verify the mqtt out node is configured correctly
- Check Node-RED logs for errors
- Make sure the command WATER_PUMP function node exists in your flow

---

## 📸 Visual Reference

Your final setup should look like this:

```
Setup Flow (runs ONCE before testing):
┌──────────────────────────────────────────────┐
│                                              │
│  [inject] --> [Setup TC1] --> [debug]       │
│                                              │
└──────────────────────────────────────────────┘

Command Flow (runs to send test):
┌──────────────────────────────────────────────┐
│                                              │
│  [inject] --> [Build Cmd] --> [mqtt out]    │
│                                              │
└──────────────────────────────────────────────┘
```

---

## ✅ Verification Checklist

Before testing, verify:
- ☐ Setup function node created
- ☐ Setup function has correct code
- ☐ Nodes are connected
- ☐ Flow is deployed
- ☐ Clicked inject button for setup
- ☐ Debug panel shows correct values
- ☐ mode = "NORMAL"
- ☐ error = 0
- ☐ pumpStatus = 0

---

**You're now ready to test!** 🚀

**Next:** Send a command using one of the options above, then watch the debug panel for the message sequence.

---

**Created:** 2025-10-27
**For Node-RED:** All versions (including those without Console tab)
