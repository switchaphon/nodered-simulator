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
 * Returns the device_id used.
 */
async function createDeviceOnStation(page, deviceName, deviceIdSuffix) {
  const addDeviceBtn = page.locator('text=Add Device');
  await expect(addDeviceBtn).toBeVisible({ timeout: 5000 });
  await addDeviceBtn.click();

  await expect(page.locator('text=Select a template...').first()).toBeVisible({ timeout: 10000 });

  const deviceId = 'dev-' + deviceIdSuffix + '-' + Date.now();
  await page.fill('input[name="device_id"]', deviceId);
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
  return deviceId;
}

/**
 * Helper: select an option from Alpine.js x-dropdown component.
 */
async function selectDropdownOption(page, name, labelText) {
  const dropdownContainer = page.locator(`input[name="${name}"]`).locator('..');
  const dropdownBtn = dropdownContainer.locator('button[type="button"]').first();
  await dropdownBtn.click();
  const option = dropdownContainer.locator(`button:has-text("${labelText}")`).first();
  await option.click();
}

test.describe('Device Index', () => {
  test('device index loads with device cards', async ({ page }) => {
    // Create a station and device so the index has data
    await createStation(page, 'devidx');
    const deviceId = await createDeviceOnStation(page, 'Index Card Test', 'idx');

    // Navigate to device index
    await page.goto('/devices');
    await expect(page.locator('text=ls devices or machines')).toBeVisible({ timeout: 5000 });

    // Device card should be visible with the data-testid
    const card = page.locator(`[data-testid="device-card-${deviceId}"]`);
    await expect(card).toBeVisible({ timeout: 5000 });
    // Card should contain the device name
    await expect(card.locator('text=Index Card Test').first()).toBeVisible();
  });

  test('device index search filters by name', async ({ page }) => {
    // Create station with two distinctly named devices
    await createStation(page, 'devsrch');
    const deviceIdA = await createDeviceOnStation(page, 'AlphaUniqueDevice', 'alpha');

    // Go back to station to add second device
    await page.goBack();
    await page.goBack();
    await expect(page.locator('text=Add Device')).toBeVisible({ timeout: 5000 });
    const deviceIdB = await createDeviceOnStation(page, 'BetaUniqueDevice', 'beta');

    // Navigate to device index
    await page.goto('/devices');
    await expect(page.locator('text=ls devices or machines')).toBeVisible({ timeout: 5000 });

    // Both should be visible initially
    await expect(page.locator(`[data-testid="device-card-${deviceIdA}"]`)).toBeVisible({ timeout: 5000 });
    await expect(page.locator(`[data-testid="device-card-${deviceIdB}"]`)).toBeVisible({ timeout: 5000 });

    // Search for "AlphaUnique"
    await page.fill('input[name="search"]', 'AlphaUnique');
    const runBtn = page.getByRole('button', { name: '$ run' });
    await runBtn.click();

    // Wait for filtered results
    await expect(page).toHaveURL(/search=AlphaUnique/, { timeout: 10000 });

    // Alpha should be visible, Beta should not
    await expect(page.locator(`[data-testid="device-card-${deviceIdA}"]`)).toBeVisible({ timeout: 5000 });
    await expect(page.locator(`[data-testid="device-card-${deviceIdB}"]`)).not.toBeVisible();
  });

  test('device index status filter shows online only', async ({ page }) => {
    // Create station with one device, then toggle it offline
    await createStation(page, 'devstat');
    const deviceIdOnline = await createDeviceOnStation(page, 'OnlineDevice', 'on');

    // Go back to station show page to create a second device
    await page.goBack();
    await page.goBack();
    await expect(page.locator('text=Add Device')).toBeVisible({ timeout: 5000 });
    const deviceIdOffline = await createDeviceOnStation(page, 'OfflineDevice', 'off');

    // Toggle the second device offline
    const offlineBtn = page.locator('form[action*="toggle-offline"] button:has-text("Offline")');
    await expect(offlineBtn).toBeVisible({ timeout: 5000 });
    await offlineBtn.click();
    await expect(page).toHaveURL(/devices\/\d+/, { timeout: 15000 });

    // Navigate to device index
    await page.goto('/devices');
    await expect(page.locator('text=ls devices or machines')).toBeVisible({ timeout: 5000 });

    // Select --online from the status dropdown
    await selectDropdownOption(page, 'status', '--online');

    // The dropdown auto-submits, wait for page reload with status filter
    await expect(page).toHaveURL(/status=online/, { timeout: 10000 });

    // Online device should be visible, offline device should not
    await expect(page.locator(`[data-testid="device-card-${deviceIdOnline}"]`)).toBeVisible({ timeout: 5000 });
    await expect(page.locator(`[data-testid="device-card-${deviceIdOffline}"]`)).not.toBeVisible();
  });
});
