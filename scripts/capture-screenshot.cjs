#!/usr/bin/env node

/**
 * capture-screenshot.cjs
 *
 * Captures full-page screenshots of one or more URLs using Playwright.
 * Supports authentication (login form) before capturing protected pages.
 *
 * Usage:
 *   node scripts/capture-screenshot.cjs <url|json> <outputDir> [width] [height]
 *
 * JSON format with auth:
 *   {
 *     "auth": {
 *       "loginUrl": "https://example.com/login",
 *       "username": "admin@example.com",
 *       "password": "secret123",
 *       "usernameSelector": "input[name=email]",
 *       "passwordSelector": "input[name=password]",
 *       "submitSelector": "button[type=submit]"
 *     },
 *     "pages": [
 *       {"url":"https://example.com/dashboard","name":"dashboard"},
 *       {"url":"https://example.com/analytics","name":"analytics"}
 *     ]
 *   }
 *
 * JSON format without auth:
 *   [{"url":"https://example.com","name":"home"}]
 */

const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');

async function performLogin(page, auth) {
    const {
        loginUrl,
        username,
        password,
        usernameSelector = 'input[type=email], input[name=email], input[name=username], input[type=text]:first-of-type',
        passwordSelector = 'input[type=password], input[name=password]',
        submitSelector = 'button[type=submit], input[type=submit], button:has-text("Iniciar"), button:has-text("Login"), button:has-text("Entrar")',
    } = auth;

    console.error(`[auth] Navigating to login: ${loginUrl}`);
    await page.goto(loginUrl, { waitUntil: 'networkidle', timeout: 30000 });
    await page.waitForTimeout(1500);

    // Fill username
    const usernameInput = await page.$(usernameSelector);
    if (usernameInput) {
        await usernameInput.click();
        await usernameInput.fill(username);
        console.error('[auth] Username filled');
    } else {
        console.error('[auth] WARNING: Username input not found');
        return false;
    }

    // Fill password
    const passwordInput = await page.$(passwordSelector);
    if (passwordInput) {
        await passwordInput.click();
        await passwordInput.fill(password);
        console.error('[auth] Password filled');
    } else {
        console.error('[auth] WARNING: Password input not found');
        return false;
    }

    await page.waitForTimeout(500);

    // Click submit
    const submitBtn = await page.$(submitSelector);
    if (submitBtn) {
        await submitBtn.click();
        console.error('[auth] Submit clicked');
    } else {
        // Try pressing Enter
        await passwordInput.press('Enter');
        console.error('[auth] Enter pressed (no submit button found)');
    }

    // Wait for navigation after login
    await page.waitForTimeout(3000);
    await page.waitForLoadState('networkidle').catch(() => {});

    // Check if login was successful (not still on login page)
    const currentUrl = page.url();
    const isStillOnLogin = currentUrl.includes('login') || currentUrl.includes('signin') || currentUrl.includes('auth');

    if (isStillOnLogin) {
        console.error('[auth] WARNING: Still on login page — credentials may be wrong');
        // Take a screenshot of the login page for debugging
        return false;
    }

    console.error(`[auth] Login successful! Redirected to: ${currentUrl}`);
    return true;
}

async function capturePage(context, url, outputPath) {
    const page = await context.newPage();

    try {
        await page.goto(url, {
            waitUntil: 'networkidle',
            timeout: 30000,
        });

        // Wait for render
        await page.waitForTimeout(2000);

        // Dismiss cookie banners
        try {
            const cookieSelectors = [
                '[data-testid="cookie-accept"]',
                '.cookie-banner button',
                '[aria-label="Accept cookies"]',
                '[aria-label="Aceptar cookies"]',
                'button:has-text("Aceptar")',
                'button:has-text("Accept")',
                'button:has-text("Got it")',
                'button:has-text("Entendido")',
            ];
            for (const selector of cookieSelectors) {
                const btn = await page.$(selector);
                if (btn) {
                    await btn.click();
                    await page.waitForTimeout(500);
                    break;
                }
            }
        } catch { /* ignore */ }

        // Scroll to bottom to trigger lazy-loaded images
        await page.evaluate(async () => {
            await new Promise((resolve) => {
                let totalHeight = 0;
                const distance = 300;
                const timer = setInterval(() => {
                    window.scrollBy(0, distance);
                    totalHeight += distance;
                    if (totalHeight >= document.body.scrollHeight) {
                        clearInterval(timer);
                        resolve();
                    }
                }, 100);
            });
        });

        // Wait for lazy images
        await page.waitForTimeout(1500);

        // Scroll back to top
        await page.evaluate(() => window.scrollTo(0, 0));
        await page.waitForTimeout(500);

        // Capture full-page screenshot
        await page.screenshot({
            path: outputPath,
            fullPage: true,
            type: 'png',
        });

        return { success: true, path: outputPath, url };

    } catch (error) {
        return { success: false, error: error.message, url };
    } finally {
        await page.close();
    }
}

async function main() {
    const [inputArg, outputDir, width = '1440', height = '900'] = process.argv.slice(2);

    if (!inputArg || !outputDir) {
        console.error('Usage: node capture-screenshot.cjs <url|json> <outputDir> [width] [height]');
        process.exit(1);
    }

    // Parse input
    let config;
    try {
        const parsed = JSON.parse(inputArg);
        if (Array.isArray(parsed)) {
            config = { pages: parsed, auth: null };
        } else if (parsed.pages) {
            config = parsed;
        } else {
            config = { pages: [parsed], auth: null };
        }
    } catch {
        // Not JSON — treat as single URL
        config = { pages: [{ url: inputArg, name: 'screenshot' }], auth: null };
    }

    const { auth, pages } = config;

    // Ensure output directory exists
    fs.mkdirSync(outputDir, { recursive: true });

    let browser;
    try {
        browser = await chromium.launch({
            headless: true,
            args: [
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-gpu',
            ],
        });

        const context = await browser.newContext({
            viewport: {
                width: parseInt(width, 10),
                height: parseInt(height, 10),
            },
            userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            locale: 'es-ES',
            timezoneId: 'America/Argentina/Buenos_Aires',
        });

        // Perform login if auth is provided
        let authSuccess = true;
        if (auth && auth.loginUrl && auth.username && auth.password) {
            const loginPage = await context.newPage();
            authSuccess = await performLogin(loginPage, auth);
            await loginPage.close();

            if (!authSuccess) {
                console.error('[auth] Login failed — capturing pages anyway (may show login screen)');
            }
        }

        const results = [];

        for (const pageDef of pages) {
            const url = typeof pageDef === 'string' ? pageDef : pageDef.url;
            const name = (typeof pageDef === 'string' ? 'screenshot' : pageDef.name) || 'screenshot';
            const filename = `${name}.png`;
            const outputPath = path.join(outputDir, filename);

            const result = await capturePage(context, url, outputPath);
            results.push({ ...result, name, filename });

            // Small delay between pages
            if (pages.length > 1) {
                await new Promise(r => setTimeout(r, 1000));
            }
        }

        console.log(JSON.stringify({
            success: results.every(r => r.success),
            authUsed: !!auth,
            authSuccess,
            pages: results,
            total: results.length,
            successful: results.filter(r => r.success).length,
            failed: results.filter(r => !r.success).length,
        }));

    } catch (error) {
        console.error(JSON.stringify({
            success: false,
            error: error.message,
        }));
        process.exit(1);
    } finally {
        if (browser) {
            await browser.close();
        }
    }
}

main();
