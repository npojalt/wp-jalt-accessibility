/**
 * Log in once, keep the session for the logged-in specs, and create (or reuse) the fixture page.
 *
 * @package
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const { chromium } = require( '@playwright/test' );
const { STATE, FIXTURE_URL } = require( './paths' );

module.exports = async ( config ) => {
	const baseURL = config.projects[ 0 ].use.baseURL;
	const browser = await chromium.launch();
	const page = await browser.newPage( { baseURL } );
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', process.env.WP_USERNAME || 'admin' );
	await page.fill( '#user_pass', process.env.WP_PASSWORD || 'password' );
	// The auth cookie comes with the login redirect, so wait only for that navigation to commit: the dashboard's
	// own load can stall on its api.wordpress.org checks.
	await Promise.all( [
		page.waitForURL( ( u ) => ! u.pathname.endsWith( 'wp-login.php' ), {
			waitUntil: 'commit',
		} ),
		page.click( '#wp-submit' ),
	] );
	await page.context().storageState( { path: STATE } );

	// A site where the fixture page was created another way (wp-cli) names it, and the user need not be an editor.
	if ( process.env.WP_FIXTURE_URL ) {
		fs.writeFileSync( FIXTURE_URL, process.env.WP_FIXTURE_URL );
		await browser.close();
		return;
	}
	const nonce = await (
		await page.request.get( '/wp-admin/admin-ajax.php?action=rest-nonce' )
	).text();
	const content = fs.readFileSync(
		path.join( __dirname, 'fixture.html' ),
		'utf8'
	);
	const headers = { 'X-WP-Nonce': nonce };
	const found = await (
		await page.request.get(
			'/?rest_route=/wp/v2/pages&slug=a11y-fixture&status=any&context=edit',
			{ headers }
		)
	).json();
	const body = {
		title: 'A11y fixture',
		slug: 'a11y-fixture',
		status: 'publish',
		content,
	};
	const url =
		Array.isArray( found ) && found.length
			? '/?rest_route=/wp/v2/pages/' + found[ 0 ].id
			: '/?rest_route=/wp/v2/pages';
	const saved = await page.request.post( url, { headers, data: body } );
	if ( ! saved.ok() ) {
		throw new Error(
			'Could not save the fixture page: ' +
				saved.status() +
				' ' +
				( await saved.text() )
		);
	}
	fs.writeFileSync( FIXTURE_URL, ( await saved.json() ).link );
	await browser.close();
};
