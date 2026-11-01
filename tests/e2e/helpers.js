/**
 * Helpers for the browser specs.
 *
 * @package
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
const fs = require( 'node:fs' );
const { expect } = require( '@playwright/test' );
const { FIXTURE_URL } = require( './paths' );

/**
 * The fixture page's URL (created by the global setup).
 *
 * @return {string} URL.
 */
const fixture = () => fs.readFileSync( FIXTURE_URL, 'utf8' ).trim();

/**
 * Collect console errors and page errors; call the returned function to assert there were none.
 *
 * @param {import('@playwright/test').Page} page
 * @return {() => void} Assertion.
 */
const watchConsole = ( page ) => {
	const errors = [];
	page.on( 'console', ( m ) => {
		if ( m.type() === 'error' ) {
			errors.push( m.text() );
		}
	} );
	page.on( 'pageerror', ( e ) => errors.push( String( e ) ) );
	return () => expect( errors ).toEqual( [] );
};

/**
 * Open the panel with the floating launcher.
 *
 * @param {import('@playwright/test').Page} page
 * @return {import('@playwright/test').Locator} The dialog.
 */
const openPanel = async ( page ) => {
	await page.locator( '.ja11y-launcher' ).click();
	const dialog = page.getByRole( 'dialog', { name: 'Accessibility' } );
	await expect( dialog ).toBeVisible();
	return dialog;
};

/**
 * Choose an option from a tile's drawer or view.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string}                          tile   tile label, e.g. "Text size"
 * @param {string}                          option option label, e.g. "200%"
 */
const choose = async ( page, tile, option ) => {
	const dialog = page.getByRole( 'dialog', { name: 'Accessibility' } );
	if ( ! ( await dialog.isVisible() ) ) {
		await openPanel( page );
	}
	await dialog.locator( '.ja11y-tile', { hasText: tile } ).first().click();
	await dialog.getByRole( 'radio', { name: option, exact: true } ).click();
};

/**
 * A computed style of the first element matching a data-test id.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string}                          id
 * @param {string}                          prop CSS property
 * @return {Promise<string>} The value.
 */
const css = ( page, id, prop ) =>
	page
		.locator( `[data-test="${ id }"]` )
		.first()
		.evaluate(
			( el, p ) => window.getComputedStyle( el ).getPropertyValue( p ),
			prop
		);

/**
 * The jalt_a11y cookie's data.
 *
 * @param {import('@playwright/test').BrowserContext} context
 * @return {Promise<Object|null>} Cookie data.
 */
const cookie = async ( context ) => {
	const c = ( await context.cookies() ).find(
		( x ) => x.name === 'jalt_a11y'
	);
	return c ? JSON.parse( decodeURIComponent( c.value ) ) : null;
};

module.exports = { fixture, watchConsole, openPanel, choose, css, cookie };
