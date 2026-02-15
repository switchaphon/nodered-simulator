import { test, expect } from '@playwright/test';

test.describe('Navigation & Theme', () => {
  test('homepage redirects to stations', async ({ page }) => {
    await page.goto('/');
    await expect(page).toHaveURL(/\/stations/);
  });

  test('terminal navbar is visible', async ({ page }) => {
    await page.goto('/stations');

    // Terminal branding
    await expect(page.locator('header >> text=~/NodeRED Simulator')).toBeVisible();

    // Navigation links
    await expect(page.locator('text=cd /stations')).toBeVisible();
    await expect(page.locator('text=cd /templates')).toBeVisible();
  });

  test('dark mode toggle works', async ({ page }) => {
    await page.goto('/stations');

    // Find theme toggle button
    const toggleBtn = page.locator('button[aria-label="Toggle theme"]');
    await expect(toggleBtn).toBeVisible();

    // Click to toggle dark mode
    await toggleBtn.click();

    // Check that dark class is applied
    const htmlClass = await page.locator('html').getAttribute('class');
    const isDark = htmlClass?.includes('dark');

    // Toggle again
    await toggleBtn.click();

    const htmlClass2 = await page.locator('html').getAttribute('class');
    const isDark2 = htmlClass2?.includes('dark');

    // States should be different
    expect(isDark).not.toBe(isDark2);
  });

  test('global search modal opens with Cmd+K', async ({ page }) => {
    await page.goto('/stations');

    // Modal should be hidden initially
    const modal = page.locator('#search-modal');
    await expect(modal).toHaveClass(/hidden/);

    // Press Cmd+K to open
    await page.keyboard.press('Meta+k');
    await expect(modal).not.toHaveClass(/hidden/);

    // Press Escape to close
    await page.keyboard.press('Escape');
    await expect(modal).toHaveClass(/hidden/);
  });

  test('navigation between stations and templates', async ({ page }) => {
    await page.goto('/stations');

    // Click templates nav
    await page.click('text=cd /templates');
    await expect(page).toHaveURL(/\/templates/);

    // Click stations nav
    await page.click('text=cd /stations');
    await expect(page).toHaveURL(/\/stations/);
  });

  test('footer shows version info', async ({ page }) => {
    await page.goto('/stations');
    await expect(page.locator('footer >> text=/v\\d+\\.\\d+/')).toBeVisible();
  });
});
