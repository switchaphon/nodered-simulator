# How to Set Flow Context Variables in Node-RED

**Quick Guide:** Setting flow context variables for testing

---

## Method 1: Using the Debug Console (Recommended)

### Step 1: Open Node-RED Editor
Open your browser and go to: `http://127.0.0.1:1880`

### Step 2: Open the Debug Sidebar
Click the **bug icon** (🐛) on the right sidebar to open the debug panel.

```
┌────────────────────────────────────────┐
│  Node-RED Editor                       │
│                                        │
│  ┌──────────────────┐  ┌──────────┐  │
│  │                  │  │          │  │
│  │   Flow Canvas    │  │  Debug   │  │ ← Click "Debug" tab
│  │                  │  │  Panel   │  │
│  │                  │  │          │  │
│  └──────────────────┘  └──────────┘  │
└────────────────────────────────────────┘
```

### Step 3: Switch to Console Tab
At the top of the debug panel, you'll see tabs:
- **Debug** (default)
- **Console** ← Click this!

```
┌─────────────────────────────┐
│ Debug | Console             │ ← Click "Console" tab
├─────────────────────────────┤
│                             │
│  >  _                       │ ← Console input appears here
│                             │
└─────────────────────────────┘
```

### Step 4: Type Your Command
In the console input field (shows `> _`), type:

```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL")
```

Then press **Enter**.

### Step 5: Verify Output
You should see:
```
> flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL")
< undefined
```

The `undefined` means it worked! (That's normal for `.set()` operations)

### Step 6: Repeat for All Variables
Continue typing and pressing Enter for each:

```javascript
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0)
```
Press Enter

```javascript
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0)
```
Press Enter

### Step 7: Verify Your Settings
Check each value by typing:

```javascript
flow.get("prev_STATION888-001-WATERPUMP_MODE")
```
**Expected output:** `"NORMAL"`

```javascript
flow.get("prev_STATION888-001-WATERPUMP_ERROR")
```
**Expected output:** `0`

```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON")
```
**Expected output:** `0`

---

## Method 2: Using a Function Node (Alternative)

If you can't use the console, you can create a temporary function node:

### Step 1: Add a Function Node
1. Drag a **Function** node from the palette onto the canvas
2. Drag an **Inject** node onto the canvas
3. Connect Inject → Function

### Step 2: Configure Function Node
Double-click the Function node and enter this code:

```javascript
// Set test configuration
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);

// Return confirmation
return {
    payload: {
        mode: flow.get("prev_STATION888-001-WATERPUMP_MODE"),
        error: flow.get("prev_STATION888-001-WATERPUMP_ERROR"),
        status: flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON")
    }
};
```

### Step 3: Add Debug Node
1. Drag a **Debug** node onto the canvas
2. Connect Function → Debug
3. Click **Deploy**

### Step 4: Execute
Click the button on the Inject node

### Step 5: Check Debug Panel
You should see output like:
```json
{
  "mode": "NORMAL",
  "error": 0,
  "status": 0
}
```

---

## Method 3: Using HTTP API (Advanced)

You can also set flow context via Node-RED's API:

```bash
curl -X POST http://127.0.0.1:1880/flow/{flow-id}/context \
  -H "Content-Type: application/json" \
  -d '{
    "prev_STATION888-001-WATERPUMP_MODE": "NORMAL",
    "prev_STATION888-001-WATERPUMP_ERROR": 0,
    "prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON": 0
  }'
```

---

## Visual Guide: Finding the Console

### Full Screenshot Reference:

```
┌──────────────────────────────────────────────────────────────┐
│ Node-RED Editor                                    [≡] [☰]   │
├──────────────────────────────────────────────────────────────┤
│                                                              │
│  ┌────────────────────────────────────┐  ┌───────────────┐ │
│  │                                    │  │               │ │
│  │                                    │  │   Sidebar     │ │
│  │                                    │  │               │ │
│  │                                    │  │  ┌─────────┐  │ │
│  │        Flow Canvas                 │  │  │ Info    │  │ │
│  │                                    │  │  │ Debug ← │  │ │ Click here
│  │                                    │  │  │ Config  │  │ │
│  │                                    │  │  └─────────┘  │ │
│  │                                    │  │               │ │
│  └────────────────────────────────────┘  └───────────────┘ │
│                                                              │
└──────────────────────────────────────────────────────────────┘

After clicking Debug tab:

┌───────────────────────────────────────┐
│ Debug | Console ← Click here         │
├───────────────────────────────────────┤
│                                       │
│ >  flow.set("key", "value")          │ ← Type here
│ < undefined                           │
│                                       │
│ >  flow.get("key")                   │
│ < "value"                             │
│                                       │
│ > _                                   │ ← Cursor here
│                                       │
└───────────────────────────────────────┘
```

---

## Quick Copy-Paste Commands

For Test Case 1, copy these commands one by one into the Node-RED console:

```javascript
// 1. Set MODE to NORMAL
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL")

// 2. Set ERROR to 0 (no error)
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0)

// 3. Set pump status to 0 (OFF)
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0)

// 4. Verify MODE
flow.get("prev_STATION888-001-WATERPUMP_MODE")

// 5. Verify ERROR
flow.get("prev_STATION888-001-WATERPUMP_ERROR")

// 6. Verify STATUS
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON")
```

---

## For Other Test Cases

### Test Case 2: ERROR Mode
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL")
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 1)  // ← Set error flag
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0)
```

### Test Case 3: INTERRUPT1 Mode
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT1")  // ← Different mode
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0)
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0)
```

### Test Case 4: INTERRUPT2 Mode
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT2")  // ← Different mode
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0)
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0)
```

### Test Case 5: TIMEOUT Mode
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "TIMEOUT")  // ← Different mode
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0)
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0)
```

### Test Case 6: DISCARDED Mode
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "DISCARDED")  // ← Different mode
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0)
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0)
```

### Test Case 8: Switch OFF (pump currently ON)
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL")
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0)
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 1)  // ← Set to ON first
```

---

## Troubleshooting

### Problem: Can't find Console tab
**Solution:**
- Make sure you're in the Debug sidebar (bug icon 🐛)
- Look for tabs at the top: "Debug | Console"
- If still not visible, try clicking the Debug tab first, then look for Console

### Problem: Console shows "ReferenceError: flow is not defined"
**Solution:**
- The console might be in the wrong context
- Try using Method 2 (Function Node) instead
- Or restart Node-RED and try again

### Problem: Set command works but get returns null
**Solution:**
- Flow context might have been cleared
- Run the set commands again
- Check if you're using the correct flow context (not global or node context)

### Problem: Values don't persist after Node-RED restart
**Solution:**
- This is normal - flow context is in-memory by default
- You'll need to set the values again after each restart
- Or configure persistent context storage in settings.js

---

## Advanced: View All Flow Context Variables

To see all flow context variables:

```javascript
flow.keys()
```

This returns an array of all keys, like:
```javascript
[
  "_stations",
  "_device_templates",
  "prev_STATION888-001-WATERPUMP_MODE",
  "prev_STATION888-001-WATERPUMP_ERROR",
  "prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON"
]
```

To view a specific variable's value:
```javascript
flow.get("_stations")
```

---

## Quick Reference Card

| Action | Command |
|--------|---------|
| Set a string | `flow.set("key", "value")` |
| Set a number | `flow.set("key", 123)` |
| Set to zero | `flow.set("key", 0)` |
| Get a value | `flow.get("key")` |
| List all keys | `flow.keys()` |
| Delete a key | `flow.set("key", undefined)` |

---

## Video Tutorial (If Available)

If you prefer a video, search for:
"Node-RED flow context tutorial" or "Node-RED debug console"

Or check Node-RED documentation:
https://nodered.org/docs/user-guide/context

---

**That's it!** You're now ready to set flow context variables for testing! 🎉

**Next Step:** Go back to [MANUAL_TEST_PROCEDURE.md](MANUAL_TEST_PROCEDURE.md) and continue with Step 3.
