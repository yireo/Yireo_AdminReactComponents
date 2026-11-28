import {
    test,
    expect,
    ADMIN_USER,
    CUSTOMER,
    FIELDS,
    ORDER_EMAIL,
    PRODUCT,
    RESTRICTED_ADMIN_USER,
    adminPath,
    configure,
    getAjaxUrls,
    getHeaders,
    getIdInput,
    getItemLabel,
    getKoValue,
    getModal,
    getModalSearchInput,
    getRows,
    isSearchRequest,
    loginAsAdmin,
    logoutAdmin,
    openSearchPanel,
    openTestPage,
    searchInModal,
    setupTestData,
} from './admin-react-components';
import {Page} from '@playwright/test';

const configuredThemes: string[] = [];

async function getProductId(page: Page): Promise<string> {
    const urls = await getAjaxUrls(page);
    const response = await page.request.get(urls.productSearchAjaxUrl + '?search=' + encodeURIComponent(PRODUCT.sku));
    const product = (await response.json()).find((item: any) => item.sku === PRODUCT.sku);
    expect(product, `Product ${PRODUCT.sku} found via search`).toBeDefined();

    return String(product.id);
}

/**
 * Shared test cases for Luma and Hyva: the React components only live in the Admin Panel, so the storefront theme
 * should never make a difference, while the storefront itself should never expose them
 */
export function defineAdminReactComponentsTests(theme: string) {
    test.beforeEach(async function ({page}) {
        if (configuredThemes.includes(theme)) {
            return;
        }

        await setupTestData(page, theme);
        await logoutAdmin(page);
        configuredThemes.push(theme);
    });

    test.describe('in the Admin Panel', function () {
        test('renders all React components on the test page', async function ({page}) {
            const pageErrors: string[] = [];
            page.on('pageerror', error => pageErrors.push(error.message));

            await openTestPage(page);

            const urls = await page.evaluate(() => (window as any).yireo_react);
            expect(Object.keys(urls).sort()).toEqual([
                'customerLabelAjaxUrl',
                'customerSearchAjaxUrl',
                'orderLabelAjaxUrl',
                'orderSearchAjaxUrl',
                'productLabelAjaxUrl',
                'productSearchAjaxUrl',
            ]);
            for (const url of Object.values(urls) as string[]) {
                expect(url).toContain('/yireo_react/ajax/');
            }

            expect(await page.evaluate(() => typeof (window as any).renderReactComponent)).toBe('function');
            await expect(page.getByText('Loading ...')).toHaveCount(0);
            await expect(getItemLabel(page, FIELDS.product)).toHaveText('No product data found');
            await expect(getItemLabel(page, FIELDS.customer)).toHaveText('No customer data found');
            await expect(getItemLabel(page, FIELDS.order)).toHaveText('No order data found');
            expect(pageErrors).toEqual([]);
        });

        test('loads the label when typing an ID and strips non-digits', async function ({page}) {
            await openTestPage(page);
            const productId = await getProductId(page);

            const labelResponse = page.waitForResponse(response => isSearchRequest(response.url(), 'productLabel'));
            await getIdInput(page, FIELDS.product).fill(productId);
            expect((await labelResponse).ok()).toBeTruthy();
            await expect(getItemLabel(page, FIELDS.product)).toHaveText(`${PRODUCT.name} (${PRODUCT.sku})`);
            expect(await getKoValue(page, FIELDS.product)).toBe(productId);

            await getIdInput(page, FIELDS.product).fill('99999999');
            await expect(getItemLabel(page, FIELDS.product)).toHaveText('No product found');

            await getIdInput(page, FIELDS.product).fill('');
            await getIdInput(page, FIELDS.product).pressSequentially('a1b2');
            await expect(getIdInput(page, FIELDS.product)).toHaveValue('12');
        });

        test('opens and closes the search panel', async function ({page}) {
            await openTestPage(page);

            await openSearchPanel(page, FIELDS.product);
            await expect(getModal(page).locator('h1.modal-header')).toHaveText('Search for products');
            await expect(page.locator('.modals-overlay')).toBeVisible();
            await expect(page.locator('body')).toHaveClass(/__has_modal/);

            await getModal(page).locator('button.action-close').click();
            await expect(getModal(page)).toHaveCount(0);
            await expect(page.locator('body')).not.toHaveClass(/__has_modal/);

            await openSearchPanel(page, FIELDS.customer);
            await expect(getModal(page).locator('h1.modal-header')).toHaveText('Search for customers');
            await getModal(page).getByRole('button', {name: 'Cancel'}).click();
            await expect(getModal(page)).toHaveCount(0);
            await expect(page.locator('body')).not.toHaveClass(/__has_modal/);
        });

        test('debounces the search and shows product rows', async function ({page}) {
            await openTestPage(page);
            await openSearchPanel(page, FIELDS.product);
            await expect(getHeaders(page)).toHaveText(['ID', 'Name', 'SKU', 'Actions']);

            const searchTerms: string[] = [];
            page.on('request', request => {
                if (isSearchRequest(request.url(), 'productSearch')) {
                    const search = new URL(request.url()).searchParams.get('search') ?? '';
                    if (search !== '') {
                        searchTerms.push(search);
                    }
                }
            });

            const term = PRODUCT.sku;
            const responsePromise = page.waitForResponse(response =>
                isSearchRequest(response.url(), 'productSearch') && response.url().includes('search=' + term)
            );
            await getModalSearchInput(page).pressSequentially(term, {delay: 20});
            await responsePromise;

            expect(searchTerms).toEqual([term]);
            const row = getRows(page).filter({hasText: PRODUCT.sku});
            await expect(row).toHaveCount(1);
            await expect(row.locator('td').nth(1)).toHaveText(PRODUCT.name);
            await expect(row.locator('td').nth(2)).toHaveText(PRODUCT.sku);
        });

        test('shows customer rows with group and website', async function ({page}) {
            await openTestPage(page);
            await openSearchPanel(page, FIELDS.customer);
            await expect(getHeaders(page)).toHaveText(['ID', 'Name', 'Email', 'Group', 'Website', 'Actions']);

            await searchInModal(page, 'customerSearch', CUSTOMER.email);
            const row = getRows(page).filter({hasText: CUSTOMER.email});
            await expect(row).toHaveCount(1);
            await expect(row.locator('td').nth(1)).toHaveText(`${CUSTOMER.firstname} ${CUSTOMER.lastname}`);
            await expect(row.locator('td').nth(3)).toHaveText('General');
            await expect(row.locator('td').nth(4)).toHaveText('Main Website');
        });

        test('selects an order and shows its label', async function ({page}) {
            await openTestPage(page);
            await openSearchPanel(page, FIELDS.order);
            await expect(getHeaders(page)).toHaveText(['ID', 'Increment ID', 'Customer Email', 'Created At', 'Actions']);

            await searchInModal(page, 'orderSearch', ORDER_EMAIL);
            const row = getRows(page).filter({hasText: ORDER_EMAIL}).first();
            await expect(row).toBeVisible();
            const orderId = (await row.locator('td').first().textContent())!.trim();
            const incrementId = (await row.locator('td').nth(1).textContent())!.trim();

            await row.getByRole('button', {name: 'Select'}).click();
            await expect(getModal(page)).toHaveCount(0);
            await expect(getIdInput(page, FIELDS.order)).toHaveValue(orderId);
            await expect(getItemLabel(page, FIELDS.order)).toContainText(incrementId);
            await expect(getItemLabel(page, FIELDS.order)).toContainText(ORDER_EMAIL);
            expect(await getKoValue(page, FIELDS.order)).toBe(orderId);
        });

        test('sorts by clicking a column header', async function ({page}) {
            await openTestPage(page);
            await openSearchPanel(page, FIELDS.product);
            await searchInModal(page, 'productSearch', PRODUCT.sku);

            const sortRequest = (direction: string) => page.waitForRequest(request =>
                isSearchRequest(request.url(), 'productSearch')
                && request.url().includes('sortField=sku')
                && request.url().includes('sortDirection=' + direction)
            );

            let requestPromise = sortRequest('DESC');
            await getHeaders(page).getByRole('button', {name: 'SKU'}).click();
            await requestPromise;

            requestPromise = sortRequest('ASC');
            await getHeaders(page).getByRole('button', {name: 'SKU'}).click();
            await requestPromise;

            await expect(getRows(page).filter({hasText: PRODUCT.sku})).toHaveCount(1);
        });

        test('selects a product by clicking its row', async function ({page}) {
            await openTestPage(page);
            const productId = await getProductId(page);

            await openSearchPanel(page, FIELDS.product);
            await searchInModal(page, 'productSearch', PRODUCT.sku);
            await getRows(page).filter({hasText: PRODUCT.sku}).locator('td').nth(1).click();

            await expect(getModal(page)).toHaveCount(0);
            await expect(page.locator('body')).not.toHaveClass(/__has_modal/);
            await expect(getIdInput(page, FIELDS.product)).toHaveValue(productId);
            await expect(getItemLabel(page, FIELDS.product)).toHaveText(`${PRODUCT.name} (${PRODUCT.sku})`);
            expect(await getKoValue(page, FIELDS.product)).toBe(productId);
        });

        test('shows a message when nothing is found', async function ({page}) {
            await openTestPage(page);
            await openSearchPanel(page, FIELDS.product);
            await searchInModal(page, 'productSearch', 'doesnotexist' + Date.now());

            await expect(getRows(page)).toHaveText(['No items found']);
        });

        test('shows an error when the search fails', async function ({page}) {
            await openTestPage(page);
            await page.route(url => isSearchRequest(url.toString(), 'productSearch'), route => route.fulfill({
                status: 500,
                contentType: 'application/json',
                body: '{}',
            }));

            await openSearchPanel(page, FIELDS.product);
            await getModalSearchInput(page).fill(PRODUCT.sku);

            await expect(getModal(page).getByText(/^Error/)).toBeVisible();
            await expect(getModal(page).locator('table.data-grid')).toHaveCount(0);
        });

        test('does not disclose data to an admin without ACL resources', async function ({page}) {
            await openTestPage(page, RESTRICTED_ADMIN_USER);
            const urls = await getAjaxUrls(page);

            for (const url of [urls.productSearchAjaxUrl, urls.customerSearchAjaxUrl, urls.orderSearchAjaxUrl]) {
                const response = await page.request.get(url + '?search=' + encodeURIComponent(PRODUCT.sku), {maxRedirects: 0});
                expect(response.status(), url).not.toBe(200);
                expect(await response.text()).not.toContain(PRODUCT.sku);
            }

            await openSearchPanel(page, FIELDS.product);
            await getModalSearchInput(page).fill(PRODUCT.sku);
            await expect(getModal(page).getByText(/^Error/)).toBeVisible();
            await expect(getModal(page)).not.toContainText(PRODUCT.name);
        });
    });

    test.describe('on the storefront', function () {
        test('does not load the React components', async function ({page}) {
            const reactScripts: string[] = [];
            page.on('request', request => {
                if (request.url().includes('Yireo_AdminReactComponents')) {
                    reactScripts.push(request.url());
                }
            });

            const response = await page.goto('/?yireo_react=' + Date.now());
            expect(response?.status()).toBe(200);
            await page.waitForLoadState('load');

            expect(await page.evaluate(() => typeof (window as any).yireo_react)).toBe('undefined');
            expect(await page.evaluate(() => typeof (window as any).renderReactComponent)).toBe('undefined');
            expect(reactScripts).toEqual([]);
        });

        test('does not expose the AJAX endpoints', async function ({page}) {
            for (const action of ['productSearch', 'productLabel', 'customerSearch', 'customerLabel', 'orderSearch', 'orderLabel']) {
                const response = await page.request.get(`/yireo_react/ajax/${action}?search=${PRODUCT.sku}&id=1`);
                expect(response.status(), action).toBe(404);
                expect(await response.text(), action).not.toContain(`"sku":"${PRODUCT.sku}"`);
            }
        });

        test('does not disclose admin data to a logged-in customer', async function ({page}) {
            await configure(page, theme, {customer: {email: CUSTOMER.email, password: CUSTOMER.password, login: true}});

            const path = `/${adminPath()}/yireo_react/ajax/productSearch?search=${PRODUCT.sku}`;
            const response = await page.request.get(path);
            expect(await response.text()).not.toContain(`"sku":"${PRODUCT.sku}"`);

            await loginAsAdmin(page, ADMIN_USER);
            await logoutAdmin(page);
            const anonymousResponse = await page.request.get(path);
            expect(await anonymousResponse.text()).not.toContain(`"sku":"${PRODUCT.sku}"`);
        });
    });
}
