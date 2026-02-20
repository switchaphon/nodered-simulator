import { test, expect } from '@playwright/test';

/**
 * Helper: create a station and navigate to its show page.
 */
async function createStation(page, prefix) {
  await page.goto('/stations/create');
  const stationId = prefix + Date.now();
  await page.fill('input[name="station_code"]', stationId);
  await page.fill('input[name="station_name"]', prefix + ' Station');
  await page.fill('input[name="area"]', '10000');
  await page.fill('input[name="runoff"]', '0.3');
  await page.fill('input[name="rain_to_rise_delay"]', '15');
  await page.fill('input[name="passive_drainage_rate"]', '0.05');
  const createBtn = page.getByRole('button', { name: '$ create' });
  await createBtn.scrollIntoViewIfNeeded();
  await createBtn.click();
  await expect(page).toHaveURL(/stations\/\d+/, { timeout: 15000 });
  return stationId;
}

/**
 * Helper: create a device on the current station show page.
 * Returns the device show page URL.
 */
async function createDeviceOnStation(page, deviceName) {
  const addDeviceBtn = page.locator('text=Add Device');
  await expect(addDeviceBtn).toBeVisible({ timeout: 5000 });
  await addDeviceBtn.click();

  await expect(page.locator('text=Select a template...').first()).toBeVisible({ timeout: 10000 });

  await page.fill('input[name="device_id"]', 'dev-' + Date.now());
  await page.fill('input[name="device_name"]', deviceName);

  // Open the template dropdown and pick the first real option
  const dropdownContainer = page.locator('input[name="device_template_id"]').locator('..');
  const dropdownBtn = dropdownContainer.locator('button[type="button"]').first();
  await dropdownBtn.click();
  const allOptions = await dropdownContainer.locator('.py-1 button').all();
  if (allOptions.length > 1) {
    await allOptions[1].click();
  }

  const devCreateBtn = page.getByRole('button', { name: '$ create' });
  await devCreateBtn.scrollIntoViewIfNeeded();
  await devCreateBtn.click();
  await expect(page).toHaveURL(/devices\/\d+/, { timeout: 15000 });
}

test.describe('Sensor Management', () => {
  test('sensor table displays on device show', async ({ page }) => {
    await createStation(page, 'sensor');
    await createDeviceOnStation(page, 'Sensor Display Test');

    // The sensors.json card should be visible with a table
    await expect(page.locator('text=sensors.json').first()).toBeVisible({ timeout: 5000 });
    // Table should have sensor key cells (orange monospace text in first column)
    const sensorRows = page.locator('table tbody tr');
    await expect(sensorRows.first()).toBeVisible({ timeout: 5000 });
  });

  test('sensor edit mode opens and cancels', async ({ page }) => {
    await createStation(page, 'sensedit');
    await createDeviceOnStation(page, 'Edit Cancel Test');

    await expect(page.locator('text=sensors.json').first()).toBeVisible({ timeout: 5000 });

    // Click edit on the first sensor row
    const editBtn = page.locator('table tbody tr').first().locator('button:has-text("edit")');
    await expect(editBtn).toBeVisible({ timeout: 5000 });
    await editBtn.click();

    // Edit mode: "editing" badge and input fields should appear
    await expect(page.locator('text=editing').first()).toBeVisible({ timeout: 3000 });
    await expect(page.locator('#edit-initial-0')).toBeVisible({ timeout: 3000 });

    // Click cancel
    const cancelBtn = page.locator('table tbody tr').first().locator('button:has-text("cancel")');
    await cancelBtn.click();

    // Should return to display mode — "editing" badge gone, edit input gone
    await expect(page.locator('#edit-initial-0')).not.toBeVisible({ timeout: 3000 });
  });

  test('sensor edit saves override', async ({ page }) => {
    await createStation(page, 'sensave');
    await createDeviceOnStation(page, 'Save Override Test');

    await expect(page.locator('text=sensors.json').first()).toBeVisible({ timeout: 5000 });

    // Click edit on the first sensor row
    const editBtn = page.locator('table tbody tr').first().locator('button:has-text("edit")');
    await editBtn.click();
    await expect(page.locator('#edit-initial-0')).toBeVisible({ timeout: 3000 });

    // Change initial_value to 5 (must be within min..max range; first sensor has min=0, max=20)
    await page.fill('#edit-initial-0', '5');

    // Click save — this submits the hidden form and reloads the page
    const saveBtn = page.locator('table tbody tr').first().locator('button:has-text("save")');
    await saveBtn.click();

    // Wait for page reload (back to device show)
    await expect(page).toHaveURL(/devices\/\d+/, { timeout: 15000 });

    // The "Overridden" badge should now appear in the first sensor row
    await expect(page.locator('table tbody tr').first().locator('text=Overridden')).toBeVisible({ timeout: 5000 });
  });

  test('sensor reset removes override', async ({ page }) => {
    await createStation(page, 'senreset');
    await createDeviceOnStation(page, 'Reset Override Test');

    await expect(page.locator('text=sensors.json').first()).toBeVisible({ timeout: 5000 });

    // First, create an override by editing
    const editBtn = page.locator('table tbody tr').first().locator('button:has-text("edit")');
    await editBtn.click();
    await expect(page.locator('#edit-initial-0')).toBeVisible({ timeout: 3000 });
    await page.fill('#edit-initial-0', '7');
    const saveBtn = page.locator('table tbody tr').first().locator('button:has-text("save")');
    await saveBtn.click();
    await expect(page).toHaveURL(/devices\/\d+/, { timeout: 15000 });
    await expect(page.locator('table tbody tr').first().locator('text=Overridden')).toBeVisible({ timeout: 5000 });

    // Now click reset on the first sensor row
    const resetBtn = page.locator('table tbody tr').first().locator('button:has-text("reset")');
    await expect(resetBtn).toBeVisible({ timeout: 5000 });
    await resetBtn.click();

    // Wait for page reload
    await expect(page).toHaveURL(/devices\/\d+/, { timeout: 15000 });

    // The "Default" badge should return
    await expect(page.locator('table tbody tr').first().locator('text=Default')).toBeVisible({ timeout: 5000 });
  });

  test('device offline toggle works', async ({ page }) => {
    await createStation(page, 'senoff');
    await createDeviceOnStation(page, 'Offline Toggle Test');

    // Device name should be green (online) initially
    const heading = page.locator('h1:has-text("Offline Toggle Test")');
    await expect(heading).toBeVisible({ timeout: 5000 });
    await expect(heading).toHaveClass(/text-accent-green/);

    // The "Online" label should be highlighted (active), "Offline" should be a button
    const offlineBtn = page.locator('form[action*="toggle-offline"] button:has-text("Offline")');
    await expect(offlineBtn).toBeVisible({ timeout: 5000 });
    await offlineBtn.click();

    // Wait for page reload
    await expect(page).toHaveURL(/devices\/\d+/, { timeout: 15000 });

    // After toggle: device name should be red (destructive) and "Offline" label highlighted
    const headingAfter = page.locator('h1:has-text("Offline Toggle Test")');
    await expect(headingAfter).toHaveClass(/text-destructive/, { timeout: 5000 });
  });
});
