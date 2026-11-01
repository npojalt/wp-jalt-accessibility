<?php
/**
 * Uploaded fonts: file names, faces, signatures and the escaped @font-face.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

use JALT\Accessibility\Feature\Registry;
use JALT\Accessibility\Fonts;

/**
 * Font tests.
 */
class Test_Fonts extends A11y_TestCase {
	/**
	 * Remove test files.
	 */
	public function tear_down(): void {
		foreach ( glob( Fonts::dir() . '/*' ) as $file ) {
			wp_delete_file( $file );
		}
		parent::tear_down();
	}

	/**
	 * Put font files in place as the upload handler would.
	 *
	 * @param string[] $names File names.
	 */
	private function upload( array $names ): void {
		wp_mkdir_p( Fonts::dir() );
		foreach ( $names as $name ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
			file_put_contents( Fonts::dir() . '/' . $name, 'wOF2' . $name );
		}
		update_option( Fonts::OPTION, $names );
		Fonts::flush();
	}

	/**
	 * File names: family before the first - or _, Bold/Italic/Oblique set the face, and the rank prefers exact names.
	 */
	public function test_parse_filename(): void {
		$p = Fonts::parse_filename( 'Andika-BoldItalic.woff2' );
		$this->assertSame( array( 'Andika', 'andika', 700, 'italic', 0, 'woff2' ), array( $p['family'], $p['slug'], $p['weight'], $p['style'], $p['rank'], $p['format'] ) );
		$this->assertSame( 400, Fonts::parse_filename( 'Andika_Regular.ttf' )['weight'] );
		$this->assertSame( 'truetype', Fonts::parse_filename( 'Andika_Regular.ttf' )['format'] );
		$this->assertSame( 'italic', Fonts::parse_filename( 'Andika-Oblique.otf' )['style'] );
		$this->assertSame( 1, Fonts::parse_filename( 'Andika-ExtraBold.woff' )['rank'] );
		$this->assertSame( 2, Fonts::parse_filename( 'Andika-Light.woff' )['rank'] );
		$this->assertSame( 'My Font', Fonts::parse_filename( 'My Font-Regular.woff2' )['family'] );
		$this->assertSame( 'myfont', Fonts::parse_filename( 'My Font-Regular.woff2' )['slug'] );
		foreach ( array( 'evil.php', 'a.woff2.php', 'x"y.woff2', 'x<y>.woff2', "a\n.woff2", '../a.woff2', 'a/b.woff2', '-Regular.woff2', 'font.svg', 'a.WOFF2x' ) as $bad ) {
			$this->assertNull( Fonts::parse_filename( $bad ), var_export( $bad, true ) );
		}
	}

	/**
	 * MIME types come from a fixed font map, never anything that could render as HTML.
	 */
	public function test_mimetype(): void {
		$this->assertSame( 'font/woff2', Fonts::mimetype( 'A.woff2' ) );
		$this->assertSame( 'font/woff', Fonts::mimetype( 'A.WOFF' ) );
		$this->assertSame( 'font/ttf', Fonts::mimetype( 'A.ttf' ) );
		$this->assertSame( 'font/otf', Fonts::mimetype( 'A.otf' ) );
		$this->assertNull( Fonts::mimetype( 'A.html' ) );
		$this->assertNull( Fonts::mimetype( 'A' ) );
	}

	/**
	 * A renamed non-font file is refused by its first bytes.
	 */
	public function test_signature(): void {
		$tmp = wp_tempnam( 'font' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
		file_put_contents( $tmp, '<html><script>alert(1)</script>' );
		$this->assertFalse( Fonts::has_font_signature( $tmp, 'Evil-Regular.woff2' ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
		file_put_contents( $tmp, 'wOF2rest' );
		$this->assertTrue( Fonts::has_font_signature( $tmp, 'Good-Regular.woff2' ) );
		$this->assertFalse( Fonts::has_font_signature( $tmp, 'Good-Regular.woff' ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
		file_put_contents( $tmp, "\x00\x01\x00\x00rest" );
		$this->assertTrue( Fonts::has_font_signature( $tmp, 'Good-Regular.ttf' ) );
		wp_delete_file( $tmp );
	}

	/**
	 * Uploaded families become font values; the exact face name wins over a near one.
	 */
	public function test_uploaded(): void {
		$this->upload( array( 'Andika-Bold.woff2', 'Andika-Regular.woff2', 'Andika-Light.woff2', 'Andika-Italic.woff2', 'Other_Book.woff' ) );
		$fonts = Fonts::uploaded();
		$this->assertSame( array( 'up_andika', 'up_other' ), array_keys( $fonts ) );
		$this->assertSame( 'Andika', $fonts['up_andika']['label'] );
		$this->assertCount( 3, $fonts['up_andika']['faces'] );
		$regular = $fonts['up_andika']['faces'][0];
		$this->assertSame( array( 400, 'normal' ), array( $regular['weight'], $regular['style'] ) );
		$this->assertStringContainsString( 'Andika-Regular.woff2', rawurldecode( $regular['url'] ) );
		$this->assertTrue( Registry::get( 'font' )->validate( 'up_andika' ) );
		$this->assertSame( 'Andika', Registry::get( 'font' )->value_label( 'up_andika' ) );
		$this->assertSame( '"jalt_a11y_up_andika", system-ui, sans-serif', Registry::get( 'font' )->css_properties( 'up_andika' )['--a11y-font'] );
	}

	/**
	 * A listed file that is missing on disk is not offered; a file not listed is never offered.
	 */
	public function test_only_listed_files(): void {
		$this->upload( array( 'Andika-Regular.woff2' ) );
		update_option( Fonts::OPTION, array( 'Andika-Regular.woff2', 'Ghost-Regular.woff2', 'evil.php' ) );
		Fonts::flush();
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
		file_put_contents( Fonts::dir() . '/Stray-Regular.woff2', 'wOF2' );
		$this->assertSame( array( 'up_andika' ), array_keys( Fonts::uploaded() ) );
		$this->assertSame( array( 'Andika-Regular.woff2', 'Ghost-Regular.woff2' ), Fonts::files() );
	}

	/**
	 * The @font-face rules are emitted only for an uploaded font, with the URL escaped for a CSS url().
	 */
	public function test_face_css(): void {
		$this->upload( array( 'My Font-Regular.woff2', 'My Font-Bold.woff2' ) );
		$css = Fonts::face_css( 'up_myfont' );
		$this->assertStringContainsString( '@font-face{font-family:"jalt_a11y_up_myfont";font-weight:400;font-style:normal;font-display:swap;src:url("', $css );
		$this->assertStringContainsString( 'font-weight:700', $css );
		$this->assertStringContainsString( 'format("woff2")', $css );
		$this->assertStringNotContainsString( ' Font', $css, 'spaces are percent-encoded' );
		$this->assertDoesNotMatchRegularExpression( '/url\("[^"]*[\s"\'()<>\\\\][^"]*"\)/', $css );
		$this->assertSame( '', Fonts::face_css( 'readable' ) );
		$this->assertSame( '', Fonts::face_css( 'up_missing' ) );
		$this->assertSame( 'a%22%29%7Bb', Fonts::css_url( 'a"){b' ) );
	}
}
