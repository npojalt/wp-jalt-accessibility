<?php
/**
 * Thrown when a user tries to change a feature the admin locked.
 *
 * @package   JALT\Accessibility
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */

declare( strict_types = 1 );

namespace JALT\Accessibility;

defined( 'ABSPATH' ) || exit;

/**
 * A locked feature.
 */
final class LockedException extends \RuntimeException {
}
