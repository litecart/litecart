import { test as setup, expect } from '@playwright/test';
import { backendConfig } from './backend.config.js';

const authFile = 'playwright/.auth/admin.json';

setup('authenticate as admin', async ({ page }) => {
  await page.goto('login');

  // Fill login form
  await page.locator('input[name="username"]').fill(backendConfig.adminUser);
  await page.locator('input[name="password"]').fill(backendConfig.adminPass);
  await page.locator('form[name="login_form"]').evaluate((form) => form.submit());

  // Wait for dashboard to load
  await expect(page).toHaveTitle(/Dashboard/);

  // Save signed-in state
  await page.context().storageState({ path: authFile });
});

// Every new customer fires the webhooks of the shop, and the receiver of the
// tests is not there, so a webhook of an earlier run slows every test down.
// The webhooks of the tests are disabled before they start.
setup('disable the webhooks of an earlier run', async ({ page }) => {

  for (let attempt = 0; attempt < 20; attempt++) {

    await page.goto('integrations/webhooks');

    // A webhook that is disabled is marked as such in the row
    const rows = page.locator('tbody tr:not(.semi-transparent)', { hasText: '127.0.0.1:1/e2e' });

    const count = await rows.count();

    if (!count) return;

    for (let i = 0; i < count; i++) {
      await rows.nth(i).locator('input[name="webhooks[]"]').check();
    }

    await page.locator('button[name="disable"]').click();
    await page.waitForLoadState('load');
  }
});

