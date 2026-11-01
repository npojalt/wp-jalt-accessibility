/**
 * Saving: a guest round trip through the cookie, no flash on load, HTML that is safe to serve from a page cache,
 * and a logged-in user's save through REST.
 *
 * @package
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
const { test, expect } = require( '@playwright/test' );
const { fixture, choose, cookie } = require( './helpers' );
const { STATE } = require( './paths' );

/**
 * Record, when <body> first appears, the attributes already on <html>: the head script must have run by then.
 *
 * @param {import('@playwright/test').Page} page
 */
const recordFirstPaint = ( page ) =>
	page.addInitScript( () => {
		new window.MutationObserver( ( records, observer ) => {
			if ( document.body ) {
				window.ja11yAtBody = {
					size: document.documentElement.getAttribute(
						'data-a11y-size'
					),
					colour: document.documentElement.getAttribute(
						'data-a11y-colour'
					),
					page: document.documentElement.style.getPropertyValue(
						'--a11y-page'
					),
				};
				observer.disconnect();
			}
		} ).observe( document, { childList: true, subtree: true } );
	} );

test.describe( 'storage', () => {
	test( 'guest: settings are kept in the cookie and applied before the body is parsed', async ( {
		page,
		context,
	} ) => {
		await page.goto( fixture() );
		await choose( page, 'Text size', '150%' );
		await page.getByRole( 'button', { name: 'All settings' } ).click();
		await choose( page, 'Colours', 'Cream' );
		await expect
			.poll( () => cookie( context ) )
			.toEqual( { size: '150', colour: 'cream' } );
		await recordFirstPaint( page );
		await page.reload();
		expect( await page.evaluate( () => window.ja11yAtBody ) ).toEqual( {
			size: '150',
			colour: 'cream',
			page: '#fbf3df',
		} );
		await expect( page.locator( 'html' ) ).toHaveAttribute(
			'data-a11y-size',
			'150'
		);
		// Reset all clears the cookie (and keeps it, so device settings are not adopted again).
		await page.locator( '.ja11y-launcher' ).click();
		await page.getByRole( 'button', { name: 'Reset All' } ).click();
		await expect( page.locator( 'html' ) ).not.toHaveAttribute(
			'data-a11y-size',
			/.*/
		);
		expect( await cookie( context ) ).toEqual( {} );
	} );

	test( 'a tampered cookie is ignored by the head script', async ( {
		page,
		context,
	} ) => {
		const url = new URL( fixture() );
		await context.addCookies( [
			{
				name: 'jalt_a11y',
				value: encodeURIComponent(
					'{"size":"150;background:red","colour":"custom","cv":["#000;}"]}'
				),
				domain: url.hostname,
				path: '/',
			},
		] );
		await page.goto( fixture() );
		await expect( page.locator( 'html' ) ).not.toHaveAttribute(
			'data-a11y-size',
			/.*/
		);
		await expect( page.locator( 'html' ) ).not.toHaveAttribute(
			'data-a11y-colour',
			/.*/
		);
	} );

	test( 'the HTML is the same whatever the visitor chose, so a page cache can serve it to everyone', async ( {
		browser,
	} ) => {
		const url = new URL( fixture() );
		const a = await browser.newContext();
		const b = await browser.newContext();
		await b.addCookies( [
			{
				name: 'jalt_a11y',
				value: encodeURIComponent( '{"size":"200","colour":"dark"}' ),
				domain: url.hostname,
				path: '/',
			},
		] );
		const strip = ( html ) => html.replace( /\s+/g, ' ' );
		const htmlA = strip(
			await ( await a.request.get( fixture() ) ).text()
		);
		const htmlB = strip(
			await ( await b.request.get( fixture() ) ).text()
		);
		expect( htmlA ).toContain( 'window.jaltA11yHead=' );
		expect( htmlB ).toBe( htmlA );
		// No visitor's setting is rendered onto <html> by the server (the inline CSS names the attributes, which is fine).
		expect( htmlA ).not.toMatch( /<html[^>]*data-a11y-/ );
		await a.close();
		await b.close();
	} );

	test( 'logged in: a change is saved through REST and mirrored into the cookie', async ( {
		browser,
	} ) => {
		const context = await browser.newContext( { storageState: STATE } );
		const page = await context.newPage();
		await page.goto( fixture() );
		await page.locator( '.ja11y-launcher' ).click();
		await page.getByRole( 'button', { name: 'Reset All' } ).click();
		const saved = page.waitForResponse(
			( r ) =>
				r.url().includes( 'jalt-accessibility/v1' ) &&
				r.url().includes( 'preference' )
		);
		await choose( page, 'Focus ring', 'Extra thick' );
		expect( ( await saved ).status() ).toBe( 200 );
		await expect
			.poll( () => cookie( context ) )
			.toMatchObject( { focus: 'thick', u: 1 } );

		// A browser of the same user without the cookie gets the server's values back.
		const fresh = await browser.newContext( { storageState: STATE } );
		await fresh.clearCookies( { name: 'jalt_a11y' } );
		const other = await fresh.newPage();
		await other.goto( fixture() );
		await expect( other.locator( 'html' ) ).toHaveAttribute(
			'data-a11y-focus',
			'thick'
		);
		await expect
			.poll( () => cookie( fresh ) )
			.toMatchObject( { focus: 'thick', u: 1 } );

		const dialog = page.getByRole( 'dialog', { name: 'Accessibility' } );
		if ( ! ( await dialog.isVisible() ) ) {
			await page.locator( '.ja11y-launcher' ).click();
		}
		await page.getByRole( 'button', { name: 'Reset All' } ).click();
		await expect( page.locator( 'html' ) ).not.toHaveAttribute(
			'data-a11y-focus',
			/.*/
		);
		await context.close();
		await fresh.close();
	} );
} );
