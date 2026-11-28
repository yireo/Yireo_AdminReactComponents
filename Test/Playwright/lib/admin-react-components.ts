import {test, expect, APIResponse, Locator, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const TEST_PAGE_PATH = 'yireo_react_fixture/index/index';

export const PRODUCT = {
    sku: 'yireo-react-pw-product',
    name: 'Yireo React PW Product',
    price: 10,
    qty: 1000,
};

export const CUSTOMER = {
    email: 'yireo-react-pw@example.com',
    firstname: 'Yireo',
    lastname: 'Reacter',
    password: 'P@ssw0rd1234x',
};

export const ORDER_EMAIL = 'yireo-react-pw-order@example.com';

type AdminUser = {
    username: string,
    password: string,
    email: string,
    firstname: string,
    lastname: string,
    resources: string[],
};

const adminPassword = process.env.YIREO_REACT_ADMIN_PASSWORD || 'P@ssw0rd1234x';

export const ADMIN_USER: AdminUser = {
    username: 'yireo_react_admin',
    password: adminPassword,
    email: 'yireo_react_admin@example.com',
    firstname: 'Yireo',
    lastname: 'React',
    resources: [
        'Magento_Backend::admin',
        'Magento_Catalog::catalog',
        'Magento_Catalog::catalog_inventory',
        'Magento_Catalog::products',
        'Magento_Customer::customer',
        'Magento_Customer::manage',
        'Magento_Sales::sales',
        'Magento_Sales::sales_operation',
        'Magento_Sales::sales_order',
        'Magento_Sales::actions',
        'Magento_Sales::actions_view',
    ],
};

export const RESTRICTED_ADMIN_USER: AdminUser = {
    username: 'yireo_react_restricted',
    password: adminPassword,
    email: 'yireo_react_restricted@example.com',
    firstname: 'Yireo',
    lastname: 'Restricted',
    resources: ['Magento_Backend::admin'],
};

export const FIELDS = {
    customer: 'customer_id',
    product: 'product_id',
    order: 'order_id',
};

const address = {
    firstname: 'Yireo',
    lastname: 'Orderer',
    street: ['Main Street 1'],
    city: 'Amsterdam',
    postcode: '1000AA',
    country_id: 'NL',
    telephone: '0123456789',
    email: ORDER_EMAIL,
};

export const adminPath = (): string => (process.env.ADMIN_PATH ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configure(page: Page, theme: string, payload: Record<string, any> = {}): Promise<any> {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + process.env.TEST_TOKEN, {
        form: {config: JSON.stringify({theme, ...payload})},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeFalsy();

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);

    return data.result ?? {};
}

/**
 * Create the admin users, the product, the customer and an order, which all tests rely upon
 */
export async function setupTestData(page: Page, theme: string) {
    const result = await configure(page, theme, {
        product: PRODUCT,
        customer: {email: CUSTOMER.email, firstname: CUSTOMER.firstname, lastname: CUSTOMER.lastname},
        adminUser: [ADMIN_USER, RESTRICTED_ADMIN_USER],
        config: {
            'carriers/flatrate/active': 1,
            'carriers/flatrate/type': 'O',
            'carriers/flatrate/price': 5,
            'payment/checkmo/active': 1,
            'admin/captcha/enable': 0,
        },
    });

    expect(result.product?.errors ?? [], 'Product could not be created').toEqual([]);
    for (const adminUser of result.adminUser ?? []) {
        expect(adminUser.errors ?? [], `Admin user ${adminUser.username} could not be saved`).toEqual([]);
    }

    if (await searchOrdersAsAdmin(page) === 0) {
        await placeOrder(page, PRODUCT.sku);
    }
}

async function searchOrdersAsAdmin(page: Page): Promise<number> {
    await loginAsAdmin(page);
    const urls = await getAjaxUrls(page);
    const response = await page.request.get(urls.orderSearchAjaxUrl + '?search=' + encodeURIComponent(ORDER_EMAIL));
    expect(response.ok()).toBeTruthy();

    return (await response.json()).length;
}

async function restJson(page: Page, path: string, data: Record<string, any> = {}): Promise<any> {
    const response: APIResponse = await page.request.post('/rest/default/V1/' + path, {data});
    const body = await response.text();
    expect(response.ok(), `REST ${path} failed: ${body.slice(0, 500)}`).toBeTruthy();

    return JSON.parse(body);
}

/**
 * Place a guest order through the REST API, so that this works with any checkout
 */
export async function placeOrder(page: Page, sku: string): Promise<string> {
    const cartId = await restJson(page, 'guest-carts');
    await restJson(page, `guest-carts/${cartId}/items`, {cartItem: {sku, qty: 1, quote_id: cartId}});
    await restJson(page, `guest-carts/${cartId}/shipping-information`, {
        addressInformation: {
            shipping_address: address,
            billing_address: address,
            shipping_carrier_code: 'flatrate',
            shipping_method_code: 'flatrate',
        },
    });

    const orderId = await restJson(page, `guest-carts/${cartId}/payment-information`, {
        email: ORDER_EMAIL,
        paymentMethod: {method: 'checkmo'},
        billingAddress: address,
    });

    return String(orderId);
}

export async function loginAsAdmin(page: Page, user: AdminUser = ADMIN_USER) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() === 0) {
        return;
    }

    await usernameField.fill(user.username);
    await page.locator('#login').fill(user.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#username'), 'Admin login failed').toHaveCount(0);
}

export async function logoutAdmin(page: Page) {
    await page.context().clearCookies();
}

/**
 * Open the admin test page of the fixture module Yireo_AdminReactComponentsTestFixture and wait for all React components
 */
export async function openTestPage(page: Page, user: AdminUser = ADMIN_USER) {
    await loginAsAdmin(page, user);
    const response = await page.goto('/' + adminPath() + '/' + TEST_PAGE_PATH + '/');
    expect(response?.status(), 'Admin test page of Yireo_AdminReactComponentsTestFixture').toBe(200);
    await expect(page).toHaveTitle(/Admin React Components Test/);

    for (const fieldName of Object.values(FIELDS)) {
        await expect(getIdInput(page, fieldName)).toBeVisible();
    }
}

export async function getAjaxUrls(page: Page): Promise<Record<string, string>> {
    if (!page.url().includes('/' + TEST_PAGE_PATH)) {
        await page.goto('/' + adminPath() + '/' + TEST_PAGE_PATH + '/');
    }

    return page.evaluate(() => (window as any).yireo_react);
}

export function getField(page: Page, fieldName: string): Locator {
    return page.locator(`[data-yireo-react-field="${fieldName}"]`);
}

export function getIdInput(page: Page, fieldName: string): Locator {
    return getField(page, fieldName).locator(`input[name="${fieldName}"]`);
}

export function getItemLabel(page: Page, fieldName: string): Locator {
    return getField(page, fieldName).locator('.admin__addon-suffix span');
}

export function getSearchButton(page: Page, fieldName: string): Locator {
    return getField(page, fieldName).locator('.button').getByRole('button', {name: 'Search'});
}

export function getModal(page: Page): Locator {
    return page.locator('aside.modal-slide._show[role="dialog"]');
}

export function getModalSearchInput(page: Page): Locator {
    return getModal(page).locator('input.data-grid-search-control');
}

export function getRows(page: Page): Locator {
    return getModal(page).locator('table.data-grid tbody tr.data-row');
}

export function getHeaders(page: Page): Locator {
    return getModal(page).locator('table.data-grid thead th');
}

export function isSearchRequest(url: string, action: string): boolean {
    return url.includes('/yireo_react/ajax/' + action);
}

export async function openSearchPanel(page: Page, fieldName: string) {
    await getSearchButton(page, fieldName).click();
    await expect(getModal(page)).toBeVisible();
}

/**
 * Type a search term into the modal and wait for the debounced search request
 */
export async function searchInModal(page: Page, action: string, term: string) {
    const responsePromise = page.waitForResponse(response =>
        isSearchRequest(response.url(), action) && response.url().includes('search=' + encodeURIComponent(term))
    );
    await getModalSearchInput(page).fill(term);
    const response = await responsePromise;
    expect(response.ok()).toBeTruthy();

    return response;
}

export async function getKoValue(page: Page, fieldName: string): Promise<string> {
    return page.evaluate((name: string) => {
        return (window as any).require('uiRegistry').get('yireo_react_fixture_' + name).value();
    }, fieldName);
}

export {test, expect};
