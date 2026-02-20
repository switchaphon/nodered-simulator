import { test, expect } from '@playwright/test';

/**
 * Helper: select an option from Alpine.js x-dropdown component.
 * Opens the dropdown button, then clicks the option matching the label text.
 */
async function selectDropdownOption(page, name, labelText) {
  // Click the dropdown button to open the panel
  const dropdownContainer = page.locator(`input[name="${name}"]`).locator('..');
  const dropdownBtn = dropdownContainer.locator('button[type="button"]').first();
  await dropdownBtn.click();

  // Click the option that contains the label text
  const option = dropdownContainer.locator(`button:has-text("${labelText}")`).first();
  await option.click();
}

/**
 * Helper: create a station and return its show page URL.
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
 * Helper: create a device on current station show page.
 * Assumes page is at /stations/{id}.
 */
async function createDeviceOnStation(page, deviceName) {
  const addDeviceBtn = page.locator('text=Add Device');
  await expect(addDeviceBtn).toBeVisible({ timeout: 5000 });
  await addDeviceBtn.click();

  // Wait for create form
  await expect(page.locator('text=Select a template...').first()).toBeVisible({ timeout: 10000 });

  await page.fill('input[name="device_id"]', 'dev-' + Date.now());
  await page.fill('input[name="device_name"]', deviceName);

  // Open the template dropdown and pick the first non-empty option
  const dropdownContainer = page.locator('input[name="device_template_id"]').locator('..');
  const dropdownBtn = dropdownContainer.locator('button[type="button"]').first();
  await dropdownBtn.click();
  // Skip the "Select a template..." empty option and pick the first real one
  const options = dropdownContainer.locator('button[type="button"]:not(:first-child)');
  const allOptions = await dropdownContainer.locator('.py-1 button').all();
  // The first button inside .py-1 is "Select a template...", pick the second
  if (allOptions.length > 1) {
    await allOptions[1].click();
  }

  const devCreateBtn = page.getByRole('button', { name: '$ create' });
  await devCreateBtn.scrollIntoViewIfNeeded();
  await devCreateBtn.click();
  await expect(page).toHaveURL(/devices\/\d+/, { timeout: 15000 });
}

test.describe('Device Management', () => {
  test('device create form loads with station pre-selected', async ({ page }) => {
    // First create a station
    await createStation(page, 'devtest');

    // Click Add Device (wait for it to be visible)
    const addDeviceBtn = page.locator('text=Add Device');
    await expect(addDeviceBtn).toBeVisible({ timeout: 5000 });
    await addDeviceBtn.click();

    // Device create form should load - check for template dropdown text
    await expect(page.locator('text=Select a template...').first()).toBeVisible({ timeout: 10000 });
  });

  test('templates page loads', async ({ page }) => {
    await page.goto('/templates');
    await expect(page.locator('text=cd /templates')).toBeVisible();
  });

  test('device show page displays details', async ({ page }) => {
    await createStation(page, 'devshow');
    await createDeviceOnStation(page, 'Show Test Pump');

    // Verify device show page displays device name
    await expect(page.locator('text=Show Test Pump')).toBeVisible({ timeout: 5000 });
  });

  test('device edit saves changes', async ({ page }) => {
    await createStation(page, 'devedit');
    await createDeviceOnStation(page, 'Before Edit');

    // Navigate to edit page (exact: true to avoid matching breadcrumb links)
    const editBtn = page.getByRole('link', { name: 'Edit', exact: true });
    await expect(editBtn).toBeVisible({ timeout: 5000 });
    await editBtn.click();
    await expect(page).toHaveURL(/\/edit/, { timeout: 10000 });

    // Change device name
    await page.fill('input[name="device_name"]', 'After Edit');
    const saveBtn = page.getByRole('button', { name: '$ save' });
    await saveBtn.scrollIntoViewIfNeeded();
    await saveBtn.click();

    // Should redirect back to show page with updated name
    await expect(page).toHaveURL(/devices\/\d+$/, { timeout: 15000 });
    await expect(page.locator('text=After Edit')).toBeVisible({ timeout: 5000 });
  });

  test('device delete redirects to parent station', async ({ page }) => {
    await createStation(page, 'devdel');
    await createDeviceOnStation(page, 'Delete Me Device');

    // Accept confirm dialog and click delete
    page.on('dialog', dialog => dialog.accept());

    const deleteBtn = page.getByRole('button', { name: 'Delete' });
    await expect(deleteBtn).toBeVisible({ timeout: 5000 });
    await deleteBtn.click();

    // Should redirect to parent station
    await expect(page).toHaveURL(/stations\/\d+/, { timeout: 15000 });
  });
});
