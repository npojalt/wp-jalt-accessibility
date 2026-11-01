<?php
/**
 * The head script and the page configuration: site-wide data only, nothing visitor-specific in cacheable HTML.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Front;
use JALT\Accessibility\Preferences;

/**
 * Front tests.
 */
class Test_Front extends A11y_TestCase {
	/**
	 * The head script runs first in wp_head (before the stylesheets), the scripts are enqueued, the launcher in
	 * the footer.
	 */
	public function test_hooks(): void {
		$this->assertSame( 0, has_action( 'wp_head', array( Front::class, 'head_script' ) ) );
		$this->assertSame( 10, has_action( 'wp_enqueue_scripts', array( Front::class, 'enqueue' ) ) );
		$this->assertSame( 10, has_action( 'wp_footer', array( Front::class, 'footer' ) ) );
		$this->assertSame( 10, has_action( 'wp_login', array( Preferences::class, 'on_login' ) ) );
	}

	/**
	 * The head script prints the site-wide config and the script, and is the same for a guest and for a user
	 * with saved settings (so a page cache can never bake one visitor's settings into another's page).
	 */
	public function test_head_is_not_visitor_specific(): void {
		$guest = get_echo( array( Front::class, 'head_script' ) );
		$this->assertStringContainsString( 'window.jaltA11yHead=', $guest );
		$this->assertStringContainsString( 'id="jalt-a11y-head"', $guest );
		$this->assertStringContainsString( 'const readCookie', $guest );

		$user = self::factory()->user->create();
		Preferences::set( $user, 'size', '200' );
		wp_set_current_user( $user );
		$_COOKIE[ Preferences::COOKIE ] = rawurlencode( '{"size":"300"}' );
		$this->assertSame( $guest, get_echo( array( Front::class, 'head_script' ) ) );
		unset( $_COOKIE[ Preferences::COOKIE ] );
	}

	/**
	 * The head config holds what validation needs: defaults, ranges, locks, allowlists, schemes.
	 */
	public function test_head_config(): void {
		$this->settings(
			array(
				'locks'    => array( 'colour' => true ),
				'defaults' => array(
					'size'   => '120',
					'colour' => 'cream',
				),
				'disabled' => array( 'cursor' ),
			)
		);
		$c = Front::head_config();
		$this->assertSame( 'jalt_a11y', $c['c'] );
		$this->assertSame( 2000, $c['m'] );
		$this->assertArrayNotHasKey( 'cursor', $c['f'] );
		$this->assertSame(
			array(
				'd' => '100',
				's' => '120',
				'k' => 0,
				'r' => array( 1, 1000 ),
				'p' => array( '--a11y-size', 1, '' ),
			),
			$c['f']['size']
		);
		$this->assertSame( 1, $c['f']['colour']['k'] );
		$this->assertSame( 'cream', $c['f']['colour']['s'] );
		$this->assertContains( 'highcontrast', $c['f']['colour']['v'] );
		$this->assertCount( 9, $c['sc']['highcontrast'] );
		$this->assertSame( 'jalt_a11y_readable, system-ui, sans-serif', $c['fs']['readable'] );
		$this->assertSame( array( '--a11y-lh', 100, '' ), $c['f']['lineheight']['p'] );
	}

	/**
	 * The page config gives REST details and the user's own settings to logged-in users only.
	 */
	public function test_config_user_part(): void {
		wp_set_current_user( 0 );
		$c = Front::config();
		$this->assertNull( $c['rest'] );
		$this->assertNull( $c['user'] );
		$this->assertSame( 'jalt_a11y', $c['cookie']['name'] );
		$this->assertSame( 'spacing', $c['tiles'][2]['id'] );
		$this->assertSame( array( 'lineheight', 'letterspacing', 'wordspacing' ), $c['tiles'][2]['members'] );

		$user = self::factory()->user->create();
		Preferences::set( $user, 'focus', 'ring' );
		wp_set_current_user( $user );
		$c = Front::config();
		$this->assertStringEndsWith( 'jalt-accessibility/v1', $c['rest']['root'] );
		$this->assertSame( 1, wp_verify_nonce( $c['rest']['nonce'], 'wp_rest' ) );
		$this->assertSame( 'ring', $c['user']['mirror']['focus'] );
		$this->assertTrue( $c['user']['initialised'] );
	}

	/**
	 * Nothing is printed in feeds, embeds or admin, or when every feature is disabled.
	 */
	public function test_inactive(): void {
		$this->settings( array( 'disabled' => array_keys( \JALT\Accessibility\Feature\Registry::all() ) ) );
		$this->assertFalse( Front::active() );
		$this->assertSame( '', get_echo( array( Front::class, 'head_script' ) ) );
		$this->settings( array() );
		set_current_screen( 'dashboard' );
		$this->assertFalse( Front::active() );
		set_current_screen( 'front' );
	}

	/**
	 * The launcher is hidden until the script runs, and labelled; the admin bar mode drops it for users who have
	 * the admin bar.
	 */
	public function test_footer(): void {
		$html = get_echo( array( Front::class, 'footer' ) );
		$this->assertStringContainsString( 'class="ja11y-launcher" aria-controls="jalt-accessibility-panel" aria-expanded="false" aria-label="Accessibility settings"', $html );
		$this->assertStringContainsString( ' hidden>', $html );
		$this->assertStringContainsString( 'id="jalt-accessibility-panel" class="ja11y-panel" role="dialog" aria-modal="true"', $html );

		$this->settings( array( 'launcher' => 'adminbar' ) );
		wp_set_current_user( self::factory()->user->create() );
		add_filter( 'show_admin_bar', '__return_true' );
		$this->assertStringNotContainsString( 'ja11y-launcher', get_echo( array( Front::class, 'footer' ) ) );
		remove_filter( 'show_admin_bar', '__return_true' );
	}

	/**
	 * The shortcode and block render an escaped button that opens the panel.
	 */
	public function test_shortcode_and_block(): void {
		$this->assertSame(
			'<button type="button" class="ja11y-trigger wp-element-button" aria-controls="jalt-accessibility-panel" aria-expanded="false">Make it &lt;b&gt;big&lt;/b&gt;</button>',
			do_shortcode( '[jalt_accessibility label="Make it <b>big</b>"]' )
		);
		$this->assertStringContainsString( '>Accessibility settings</button>', do_shortcode( '[jalt_accessibility]' ) );
		$this->assertTrue( WP_Block_Type_Registry::get_instance()->is_registered( 'jalt-accessibility/launcher' ) );
		$this->assertStringContainsString( 'ja11y-trigger', do_blocks( '<!-- wp:jalt-accessibility/launcher {"label":"Open"} /-->' ) );
	}
}
