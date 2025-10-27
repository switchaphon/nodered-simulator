# Quick Start: Setting Flow Context in Node-RED

**Visual guide with exact clicks needed**

---

## 🎯 Your Goal:
Set these three variables for Test Case 1:
- `prev_STATION888-001-WATERPUMP_MODE` = `"NORMAL"`
- `prev_STATION888-001-WATERPUMP_ERROR` = `0`
- `prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON` = `0`

---

## 📍 Step-by-Step Clicks

### Click 1: Open Node-RED
Go to: **http://127.0.0.1:1880**

---

### Click 2: Open Debug Sidebar
**Look for this icon on the RIGHT side:** 🐛 (bug icon)

```
Your screen should look like this:

┌───────────────────────────────────────────────────────────┐
│  [☰] Node-RED                              [Deploy] [≡]   │
├───────────────────────────────────────────────────────────┤
│                                                           │
│  Main flow canvas (middle)          Right sidebar →      │
│                                                           │
│                                      Look for icons:      │
│                                      📊 (chart)           │
│                                      🐛 (bug) ← CLICK!    │
│                                      ⚙️  (gear)           │
│                                                           │
└───────────────────────────────────────────────────────────┘
```

**👆 Click the BUG icon (🐛)**

---

### Click 3: Switch to Console Tab
After clicking the bug icon, you'll see the debug panel open.

**At the top of the panel, look for two tabs:**

```
┌────────────────────────────────┐
│ Debug | Console                │  ← You see these two tabs
├────────────────────────────────┤
│                                │
│  (Debug messages appear here)  │
│                                │
└────────────────────────────────┘
```

**👆 Click "Console"** (the second tab)

After clicking, it changes to:

```
┌────────────────────────────────┐
│ Debug | Console                │  ← Console is now highlighted
├────────────────────────────────┤
│                                │
│  >  _                          │  ← You see this prompt!
│                                │
└────────────────────────────────┘
```

---

### Type 4: Enter Your Commands

Now you'll see a **prompt with `> _`**

**Type these commands ONE BY ONE, pressing Enter after each:**

#### Command 1:
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL")
```
Press **Enter**

**You should see:**
```
> flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL")
< undefined
```
✅ "undefined" means SUCCESS!

---

#### Command 2:
```javascript
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0)
```
Press **Enter**

**You should see:**
```
> flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0)
< undefined
```
✅ Success!

---

#### Command 3:
```javascript
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0)
```
Press **Enter**

**You should see:**
```
> flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0)
< undefined
```
✅ Success!

---

### Verify 5: Check Your Settings

Now verify everything was set correctly:

#### Check 1:
```javascript
flow.get("prev_STATION888-001-WATERPUMP_MODE")
```
Press **Enter**

**Expected result:**
```
> flow.get("prev_STATION888-001-WATERPUMP_MODE")
< "NORMAL"
```
✅ Should show `"NORMAL"` (with quotes)

---

#### Check 2:
```javascript
flow.get("prev_STATION888-001-WATERPUMP_ERROR")
```
Press **Enter**

**Expected result:**
```
> flow.get("prev_STATION888-001-WATERPUMP_ERROR")
< 0
```
✅ Should show `0`

---

#### Check 3:
```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON")
```
Press **Enter**

**Expected result:**
```
> flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON")
< 0
```
✅ Should show `0`

---

## ✅ Done! Your Console Should Look Like This:

```
┌──────────────────────────────────────────────────────────┐
│ Debug | Console                                          │
├──────────────────────────────────────────────────────────┤
│                                                          │
│ > flow.set("prev_STATION888-001-WATERPUMP_MODE", "NO... │
│ < undefined                                              │
│                                                          │
│ > flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0)    │
│ < undefined                                              │
│                                                          │
│ > flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUM... │
│ < undefined                                              │
│                                                          │
│ > flow.get("prev_STATION888-001-WATERPUMP_MODE")        │
│ < "NORMAL"                                               │
│                                                          │
│ > flow.get("prev_STATION888-001-WATERPUMP_ERROR")       │
│ < 0                                                      │
│                                                          │
│ > flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUM... │
│ < 0                                                      │
│                                                          │
│ > _                                                      │ ← Ready for next command
│                                                          │
└──────────────────────────────────────────────────────────┘
```

---

## 🎉 Success! What's Next?

You've successfully configured the test environment!

**Now you're ready to send a test command.**

### Next Step: Send Test Command

You have 3 options:

#### Option A: Using Web UI (Easiest)
1. Open http://127.0.0.1:8001
2. Find station `station888`
3. Find device `001-WATERPUMP`
4. Click "Send Command"
5. Set switch_on to `1` (ON)
6. Send!

#### Option B: Using MQTT Tool
Use MQTT Explorer or any MQTT client:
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

#### Option C: Using Inject Node in Node-RED
Create a simple inject node that publishes to MQTT topic.

---

## 📊 What to Watch For

After sending the command, watch the **Debug** tab (switch back from Console):

1. Switch back to **Debug** tab (click "Debug" instead of "Console")
2. You should see messages appearing every 3 seconds
3. Look for:
   - KEEPALIVE messages
   - INITIATED message
   - More KEEPALIVE messages
   - **data_stream message** ← IMPORTANT!
   - SUCCESS message

**The data_stream MUST appear BEFORE SUCCESS!** ⭐

---

## 🔍 Troubleshooting

### "I don't see the Console tab"
- Make sure you clicked the bug icon (🐛) first
- Try clicking on "Debug" tab, then look for "Console" tab next to it
- Some Node-RED versions might have it in a different location

### "I see ReferenceError: flow is not defined"
- You might be in the wrong context
- Try refreshing the page and starting over
- Or use the Function Node method (see HOW_TO_SET_FLOW_CONTEXT.md)

### "The command doesn't work"
- Make sure you copied the ENTIRE command
- Check for typos (especially the quotes)
- Try typing it manually instead of copy-pasting

### "I see undefined but get() returns null"
- The variable might not be set in the current flow context
- Try running the set() command again
- Check if you're on the right flow

---

## 📚 More Help

See the full guide: **[HOW_TO_SET_FLOW_CONTEXT.md](HOW_TO_SET_FLOW_CONTEXT.md)**

---

## 🎬 Ready to Test!

Once you've set the variables and verified them, you're ready to proceed with Test Case 1!

Go back to: **[MANUAL_TEST_PROCEDURE.md](MANUAL_TEST_PROCEDURE.md)** and continue from Step 4.

---

**Last Updated:** 2025-10-27
**Tested on:** Node-RED v3.x
