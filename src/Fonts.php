<?php
/**
 * The fonts a user may choose: bundled, device stacks and admin uploads.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility;

defined( 'ABSPATH' ) || exit;

/**
 * Font lists, uploaded font files, their @font-face rules and the endpoint that serves them.
 */
final class Fonts {
	/** Fonts shipped in assets/fonts with static @font-face rules in toolbar.css. */
	public const BUNDLED = array( 'readable', 'lexend', 'dyslexic', 'comic' );

	/** Font stacks of fonts installed on the device (nothing is downloaded). */
	public const DEVICE = array( 'sans', 'serif', 'mono', 'jagothic', 'jamincho', 'jakyokasho' );

	/** Display order of the built-in fonts. */
	public const ORDER = array( 'sans', 'serif', 'mono', 'readable', 'lexend', 'dyslexic', 'comic', 'jagothic', 'jamincho', 'jakyokasho' );

	/** Option listing the uploaded font file names. */
	public const OPTION = 'jalt_a11y_fonts';

	/** Most font files an admin may upload. */
	public const MAX_FILES = 20;

	/** Largest font file accepted, in bytes. */
	public const MAX_BYTES = 10485760;

	/** Query variable of the font endpoint. */
	public const QUERY_VAR = 'jalt-a11y-font';

	/** Accepted file names: nothing that could leave a CSS url() or an HTML attribute. */
	private const FILENAME = '/^[A-Za-z0-9 ._-]+\.(woff2|woff|ttf|otf)$/iD';

	/** Extension => [CSS format(), MIME type]. The only types the endpoint ever sends. */
	private const FORMATS = array(
		'woff2' => array( 'woff2', 'font/woff2' ),
		'woff'  => array( 'woff', 'font/woff' ),
		'ttf'   => array( 'truetype', 'font/ttf' ),
		'otf'   => array( 'opentype', 'font/otf' ),
	);

	/** Order of the formats in a src list: smallest first. */
	private const SRC_ORDER = array( 'woff2', 'woff', 'truetype', 'opentype' );

	/**
	 * Uploaded fonts, memoised per request.
	 *
	 * @var array<string, array{label: string, faces: array<int, array{url: string, weight: int, style: string, format: string}>}>|null
	 */
	private static ?array $uploaded = null;

	/**
	 * Built-in fonts the admin made available, in display order. The site default is always available and is not
	 * in the list.
	 *
	 * @return string[]
	 */
	public static function available(): array {
		$chosen = Settings::get( 'fonts' );
		if ( ! is_array( $chosen ) ) {
			return self::ORDER;
		}
		return array_values( array_intersect( self::ORDER, array_map( 'strval', $chosen ) ) );
	}

	/**
	 * Drop the memoised uploaded fonts.
	 *
	 * @return void
	 */
	public static function flush(): void {
		self::$uploaded = null;
	}

	/**
	 * Directory of the uploaded font files.
	 *
	 * @return string
	 */
	public static function dir(): string {
		$uploads = wp_upload_dir( null, false );
		return trailingslashit( $uploads['basedir'] ) . 'jalt-accessibility-fonts';
	}

	/**
	 * Uploaded font file names, in byte order.
	 *
	 * @return string[]
	 */
	public static function files(): array {
		$files = get_option( self::OPTION, array() );
		$files = is_array( $files ) ? array_values( array_filter( array_map( 'strval', $files ), static fn( string $f ): bool => null !== self::parse_filename( $f ) ) ) : array();
		usort( $files, 'strcmp' );
		return $files;
	}

	/**
	 * Fonts uploaded by the admin, keyed by font id up_<slug>.
	 *
	 * Files are taken in byte order of their names, so the first family per slug wins. Each family keeps one
	 * file per weight, style and format: the one whose name says exactly that face (Regular, Bold, Italic,
	 * BoldItalic), else the next best (see parse_filename()), so a full static family never shows Black or Light
	 * in place of Regular.
	 *
	 * @return array<string, array{label: string, faces: array<int, array{url: string, weight: int, style: string, format: string}>}>
	 */
	public static function uploaded(): array {
		if ( null !== self::$uploaded ) {
			return self::$uploaded;
		}
		$out  = array();
		$best = array();
		$dir  = self::dir();
		foreach ( self::files() as $name ) {
			$parsed = self::parse_filename( $name );
			$path   = $dir . '/' . $name;
			if ( null === $parsed || ! is_file( $path ) ) {
				continue;
			}
			$id = 'up_' . $parsed['slug'];
			if ( ! isset( $out[ $id ] ) ) {
				$out[ $id ] = array(
					'label' => $parsed['family'],
					'faces' => array(),
				);
			} elseif ( $out[ $id ]['label'] !== $parsed['family'] ) {
				continue; // A second family with the same slug: the first one wins.
			}
			$slot = $parsed['weight'] . ' ' . $parsed['style'] . ' ' . $parsed['format'];
			if ( isset( $best[ $id ][ $slot ] ) && $best[ $id ][ $slot ]['rank'] <= $parsed['rank'] ) {
				continue; // A file at least as good for this face came first.
			}
			$best[ $id ][ $slot ] = array(
				'rank' => $parsed['rank'],
				'face' => array(
					'url'    => self::url( $name, (string) filemtime( $path ) . '-' . (string) filesize( $path ) ),
					'weight' => $parsed['weight'],
					'style'  => $parsed['style'],
					'format' => $parsed['format'],
				),
			);
		}
		foreach ( $out as $id => &$font ) {
			$font['faces'] = array_column( $best[ $id ], 'face' );
			usort( $font['faces'], static fn( array $a, array $b ): int => self::face_order( $a ) <=> self::face_order( $b ) );
		}
		unset( $font );
		self::$uploaded = $out;
		return $out;
	}

	/**
	 * The endpoint URL of an uploaded file. The revision changes with the file, so it can be cached for good.
	 *
	 * @param string $name     File name.
	 * @param string $revision Anything that changes with the content.
	 * @return string
	 */
	public static function url( string $name, string $revision ): string {
		return add_query_arg(
			array(
				self::QUERY_VAR => rawurlencode( $name ),
				'rev'           => substr( md5( $revision ), 0, 8 ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Parse an uploaded font's file name: Family-BoldItalic.woff2 is family "Family", weight 700, italic. The part
	 * after the family decides the face: containing "Bold" means weight 700, otherwise 400; containing "Italic" or
	 * "Oblique" means italic. The rank says how exactly the name matches the face, lowest best: 0 for the face's
	 * own name (nothing, Regular, Bold, Italic, BoldItalic), 1 for a near name (Book, Normal, Roman; or a bold
	 * variant such as ExtraBold), 2 for any other (Light, Medium, Black, Condensed...).
	 *
	 * @param string $name File name.
	 * @return array{family: string, slug: string, weight: int, style: string, rank: int, format: string}|null Null when not accepted.
	 */
	public static function parse_filename( string $name ): ?array {
		if ( ! preg_match( self::FILENAME, $name, $m ) ) {
			return null;
		}
		$basename = substr( $name, 0, -strlen( $m[1] ) - 1 );
		$cut      = strcspn( $basename, '-_' );
		$family   = trim( substr( $basename, 0, $cut ) );
		$slug     = (string) preg_replace( '/[^a-z0-9_-]/', '', strtolower( $family ) );
		if ( '' === $family || '' === $slug ) {
			return null;
		}
		$rest   = (string) preg_replace( '/[^a-z0-9]/', '', strtolower( substr( $basename, $cut ) ) );
		$bold   = str_contains( $rest, 'bold' );
		$italic = str_contains( $rest, 'italic' ) || str_contains( $rest, 'oblique' );
		$core   = str_replace( array( 'italic', 'oblique' ), '', $rest );
		if ( $bold ) {
			$rank = 'bold' === $core ? 0 : 1;
		} elseif ( '' === $core || 'regular' === $core ) {
			$rank = 0;
		} else {
			$rank = in_array( $core, array( 'book', 'normal', 'roman' ), true ) ? 1 : 2;
		}
		return array(
			'family' => $family,
			'slug'   => $slug,
			'weight' => $bold ? 700 : 400,
			'style'  => $italic ? 'italic' : 'normal',
			'rank'   => $rank,
			'format' => self::FORMATS[ strtolower( $m[1] ) ][0],
		);
	}

	/**
	 * The font MIME type of a file name, by extension.
	 *
	 * @param string $filename File name.
	 * @return string|null Null when not a font extension.
	 */
	public static function mimetype( string $filename ): ?string {
		$dot = strrpos( $filename, '.' );
		if ( false === $dot ) {
			return null;
		}
		return self::FORMATS[ strtolower( substr( $filename, $dot + 1 ) ) ][1] ?? null;
	}

	/**
	 * Whether a file's first bytes are those of its font format (so a renamed HTML or script file is refused).
	 *
	 * @param string $path     File on disk.
	 * @param string $filename Its name, for the extension.
	 * @return bool
	 */
	public static function has_font_signature( string $path, string $filename ): bool {
		$ext = strtolower( (string) pathinfo( $filename, PATHINFO_EXTENSION ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- four bytes of a local upload.
		$magic = (string) file_get_contents( $path, false, null, 0, 4 );
		switch ( $ext ) {
			case 'woff2':
				return 'wOF2' === $magic;
			case 'woff':
				return 'wOFF' === $magic;
			case 'ttf':
				return "\x00\x01\x00\x00" === $magic || 'true' === $magic;
			case 'otf':
				return 'OTTO' === $magic || "\x00\x01\x00\x00" === $magic;
		}
		return false;
	}

	/**
	 * The @font-face rules of an uploaded font, one per weight and style; empty for any other id.
	 *
	 * @param string $id Font id.
	 * @return string
	 */
	public static function face_css( string $id ): string {
		$font = self::uploaded()[ $id ] ?? null;
		if ( null === $font ) {
			return '';
		}
		$byface = array();
		foreach ( $font['faces'] as $face ) {
			$key              = (int) $face['weight'] . ';font-style:' . ( 'italic' === $face['style'] ? 'italic' : 'normal' );
			$byface[ $key ][] = 'url("' . self::css_url( $face['url'] ) . '") format("' . $face['format'] . '")';
		}
		$css = '';
		foreach ( $byface as $key => $src ) {
			// The id is up_ plus a [a-z0-9_-] slug, the weight an int, the style and the formats constants.
			$css .= '@font-face{font-family:"jalt_a11y_' . $id . '";font-weight:' . $key . ';font-display:swap;src:' . implode( ',', $src ) . '}';
		}
		return $css;
	}

	/**
	 * Sort key of a face: weight, normal before italic, then the src order of its format (smallest first).
	 *
	 * @param array{weight: int, style: string, format: string} $face A face.
	 * @return int[]
	 */
	private static function face_order( array $face ): array {
		return array( $face['weight'], 'italic' === $face['style'] ? 1 : 0, (int) array_search( $face['format'], self::SRC_ORDER, true ) );
	}

	/**
	 * A URL made safe inside a double-quoted CSS url() within a style element: every character outside a plain
	 * URL set is percent-encoded.
	 *
	 * @param string $url A URL.
	 * @return string
	 */
	public static function css_url( string $url ): string {
		return (string) preg_replace_callback( '/[^A-Za-z0-9:\/._%~?=&-]/', static fn( array $m ): string => rawurlencode( $m[0] ), $url );
	}

	/**
	 * Serve an uploaded font file when the request asks for one, with its font MIME type and nothing else.
	 * Only file names listed in the option are served; anything else gets a 404.
	 *
	 * @return void
	 */
	public static function maybe_serve(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a public, read-only file request.
		if ( ! isset( $_GET[ self::QUERY_VAR ] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a public, read-only file request.
		$name = sanitize_text_field( wp_unslash( (string) $_GET[ self::QUERY_VAR ] ) );
		$path = self::dir() . '/' . $name;
		$mime = self::mimetype( $name );
		if ( null === $mime || ! in_array( $name, self::files(), true ) || ! is_file( $path ) ) {
			status_header( 404 );
			nocache_headers();
			exit;
		}
		header( 'Content-Type: ' . $mime );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Length: ' . (string) filesize( $path ) );
		header( 'Cache-Control: public, max-age=31536000, immutable' );
		header( 'Access-Control-Allow-Origin: *' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streams a listed font file.
		readfile( $path );
		exit;
	}
}
