<?php
/**
 * Removes this plugin's settings when it is deleted from wp-admin.
 *
 * @package EZ37\Blocks
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'ez37_blocks_announcements' );
delete_option( 'ez37_blocks_announcements_mode' );
