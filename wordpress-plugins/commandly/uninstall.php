<?php
/**
 * Removes Commandly settings when the plugin is deleted.
 *
 * @package Commandly
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'commandly_settings' );
