/**
 * Files shared between the global setup and the specs.
 *
 * @package
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
const path = require( 'node:path' );

const DIR = path.join( __dirname, '../../test-results' );
require( 'node:fs' ).mkdirSync( DIR, { recursive: true } );

module.exports = {
	STATE: path.join( DIR, 'admin-state.json' ),
	FIXTURE_URL: path.join( DIR, 'fixture-url.txt' ),
};
