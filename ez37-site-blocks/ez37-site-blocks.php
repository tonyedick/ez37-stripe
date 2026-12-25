<?php
/**
 * Plugin Name:       EZ37 Site Blocks
 * Description:       Editor-friendly content blocks for the EZ37 Solutions website. First block: the announcement bar (edited from wp-admin, no HTML).
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            EZ37 Solutions
 * License:           Proprietary
 * Text Domain:       ez37-site-blocks
 *
 * @package EZ37\Blocks
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

define( 'EZ37_BLOCKS_VERSION', '0.1.0' );
define( 'EZ37_BLOCKS_FILE', __FILE__ );
define( 'EZ37_BLOCKS_DIR', plugin_dir_path( __FILE__ ) );
define( 'EZ37_BLOCKS_URL', plugin_dir_url( __FILE__ ) );

require_once EZ37_BLOCKS_DIR . 'src/Announcements.php';
require_once EZ37_BLOCKS_DIR . 'src/AnnouncementsAdmin.php';
require_once EZ37_BLOCKS_DIR . 'src/SiteStyles.php';
require_once EZ37_BLOCKS_DIR . 'src/Leads.php';
require_once EZ37_BLOCKS_DIR . 'src/LeadForms.php';
require_once EZ37_BLOCKS_DIR . 'src/SiteUpdates.php';

add_action(
	'plugins_loaded',
	static function (): void {
		\EZ37\Blocks\Announcements::boot();
		\EZ37\Blocks\SiteStyles::boot();
		\EZ37\Blocks\Leads::boot();
		\EZ37\Blocks\LeadForms::boot();
		if ( is_admin() ) {
			\EZ37\Blocks\AnnouncementsAdmin::boot();
			\EZ37\Blocks\SiteUpdates::boot();
		}
	}
);
