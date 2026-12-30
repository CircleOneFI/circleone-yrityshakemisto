<?php

/**
 * Removes only the plugin's own caches. Companies, industries, services,
 * their fields, the users and the role stay.
 *
 * @package CircleOneYrityshakemisto
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-coyh-directory.php';
require_once __DIR__ . '/includes/class-coyh-updater.php';

Coyh_Directory::flush();
( new Coyh_Updater( __DIR__ . '/circleone-yrityshakemisto.php', 'CircleOneFI/circleone-yrityshakemisto' ) )->forget();
