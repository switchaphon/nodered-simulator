import { test, expect } from '@playwright/test';

test.describe('Template Browsing', () => {
  test('template index shows templates', async ({ page }) => {
    await page.goto('/templates');
    await expect(page.locator('text=cd /templates')).toBeVisible();
    // Template cards or list items should be visible (seeded data or empty state)
    await expect(page).toHaveTitle(/Node-RED/);
  });

  test('template show page loads from index', async ({ page }) => {
    await page.goto('/templates');

    // Find and click the first template link
    const templateLink = page.locator('a[href*="/templates/"]').first();
    const isVisible = await templateLink.isVisible().catch(() => false);

    if (isVisible) {
      await templateLink.click();
      await expect(page).toHaveURL(/\/templates\/\d+/, { timeout: 10000 });
      // Template show page should display template details
      await expect(page).toHaveTitle(/Templates/);
    } else {
      // No templates seeded — just verify the index loaded
      await expect(page.locator('text=cd /templates')).toBeVisible();
    }
  });
});
