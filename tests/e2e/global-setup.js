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
	// Loading the form sets WordPress's test cookie, which the login POST requires.
	await page.goto( '/wp-login.php' );
	// The auth cookies come with the login's own redirect, so post the form without following it: the dashboard it
	// redirects to can stall on its api.wordpress.org checks.
	const login = await page.request.post( '/wp-login.php', {
		form: {
			log: process.env.WP_USERNAME || 'admin',
			pwd: process.env.WP_PASSWORD || 'password',
			'wp-submit': 'Log In',
			testcookie: '1',
		},
		maxRedirects: 0,
	} );
	const cookies = await page.context().cookies();
	if (
		login.status() !== 302 ||
		! cookies.some( ( c ) => c.name.startsWith( 'wordpress_logged_in_' ) )
	) {
		await browser.close();
		throw new Error( 'Login failed: HTTP ' + login.status() );
	}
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
