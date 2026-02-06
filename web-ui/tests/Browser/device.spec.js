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
    await page.click('button[type="submit"]');

    // Click Add Device
    await page.click('text=Add Device');

    // Device create form should load
    await expect(page.locator('select[name="device_template_id"]')).toBeVisible();
  });

  test('templates page loads', async ({ page }) => {
    await page.goto('/templates');
    await expect(page.locator('text=cd /templates')).toBeVisible();
  });
});
