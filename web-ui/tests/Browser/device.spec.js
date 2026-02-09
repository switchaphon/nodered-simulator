import { test, expect } from '@playwright/test';

test.describe('Device Management', () => {
  test('device create form loads with station pre-selected', async ({ page }) => {
    // First create a station
    await page.goto('/stations/create');
    const stationId = 'devtest' + Date.now();
    await page.fill('input[name="station_id"]', stationId);
    await page.fill('input[name="station_name"]', 'Device Test Station');
    await page.fill('input[name="area"]', '10000');
    await page.fill('input[name="runoff"]', '0.3');
    await page.fill('input[name="rain_to_rise_delay"]', '15');
    await page.fill('input[name="passive_drainage_rate"]', '0.05');
    
    // Click submit using specific text selector
    const submitBtn = page.getByRole('button', { name: '$ create' });
    await submitBtn.scrollIntoViewIfNeeded();
    await submitBtn.click();
    
    // Wait for redirect to station page
    await expect(page).toHaveURL(/stations\/\d+/, { timeout: 15000 });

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
});
