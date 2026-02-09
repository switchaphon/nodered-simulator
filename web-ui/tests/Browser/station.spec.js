import { test, expect } from '@playwright/test';

test.describe('Station CRUD', () => {
  test('stations index loads with terminal UI', async ({ page }) => {
    await page.goto('/stations');
    await expect(page).toHaveTitle(/Node-RED/);
    await expect(page.locator('header >> text=~/NodeRED Simulator')).toBeVisible();
    await expect(page.locator('text=cd /stations')).toBeVisible();
  });

  test('create station form loads', async ({ page }) => {
    await page.goto('/stations/create');
    await expect(page.locator('input[name="station_id"]')).toBeVisible();
    await expect(page.locator('input[name="station_name"]')).toBeVisible();
    await expect(page.locator('input[name="area"]')).toBeVisible();
  });

  test('create station and see flash message', async ({ page }) => {
    await page.goto('/stations/create');
    const stationId = 'teststation' + Date.now();
    await page.fill('input[name="station_id"]', stationId);
    await page.fill('input[name="station_name"]', 'Test Station');
    await page.fill('input[name="area"]', '15000');
    await page.fill('input[name="runoff"]', '0.35');
    await page.fill('input[name="rain_to_rise_delay"]', '20');
    await page.fill('input[name="passive_drainage_rate"]', '0.05');
    
    // Click submit button using specific text selector
    const submitBtn = page.getByRole('button', { name: '$ create' });
    await submitBtn.scrollIntoViewIfNeeded();
    await submitBtn.click();

    // Wait for URL to change (indicating successful submission)
    await expect(page).toHaveURL(/stations\/\d+/, { timeout: 15000 });

    // Should see success flash message
    await expect(page.locator('text=Station created successfully.')).toBeVisible({ timeout: 5000 });
  });

  test('station show page displays details', async ({ page }) => {
    // Create a station first
    await page.goto('/stations/create');
    const stationId = 'showtest' + Date.now();
    await page.fill('input[name="station_id"]', stationId);
    await page.fill('input[name="station_name"]', 'Show Test Station');
    await page.fill('input[name="area"]', '10000');
    await page.fill('input[name="runoff"]', '0.3');
    await page.fill('input[name="rain_to_rise_delay"]', '15');
    await page.fill('input[name="passive_drainage_rate"]', '0.05');
    
    // Click submit using specific text selector
    const submitBtn = page.getByRole('button', { name: '$ create' });
    await submitBtn.scrollIntoViewIfNeeded();
    await submitBtn.click();

    // Wait for URL to change
    await expect(page).toHaveURL(/stations\/\d+/, { timeout: 15000 });

    // Should show station details
    await expect(page.locator(`text=${stationId}`)).toBeVisible({ timeout: 5000 });
    await expect(page.locator('text=Add Device')).toBeVisible();
  });
});
