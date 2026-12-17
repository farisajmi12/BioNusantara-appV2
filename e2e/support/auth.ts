import { expect } from '@playwright/test';
import type { Page } from '@playwright/test';

/** Akun yang dibuat oleh database/seeders/E2ESeeder.php */
export const PASSWORD = 'password123';
export const AKUN = {
    admin: 'admin@bionusantara.test',
    pakar: 'pakar@bionusantara.test',
    warga: 'warga@bionusantara.test',
};

/**
 * Masuk sebagai akun E2E lalu memastikan sudah berada di dashboard.
 */
export async function login(page: Page, email: string): Promise<void> {
    await page.goto('/login');
    await page.fill('#email', email);
    await page.fill('#password', PASSWORD);
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();

    await expect(page).toHaveURL(/\/dashboard/);
}
