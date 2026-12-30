<?php

/**
 * Plugin Name:       CircleOne Yrityshakemisto
 * Plugin URI:        https://github.com/CircleOneFI/circleone-yrityshakemisto
 * Description:       Alueen yritysten hakemisto: palveluhaku, yrityshaku ja yritysten omat tunnukset tietojen päivittämiseen.
 * Version:           0.1.1
 * Requires at least: 7.1
 * Requires PHP:      8.4
 * Author:            CircleOne
 * Author URI:        https://circleone.fi/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       circleone-yrityshakemisto
 * Domain Path:       /languages
 * Update URI:        https://github.com/CircleOneFI/circleone-yrityshakemisto
 *
 * Copyright (C) 2026 CircleOne / Teemu Jönkkäri
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * @package CircleOneYrityshakemisto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COYH_VERSION', '0.1.1' );
define( 'COYH_FILE', __FILE__ );
define( 'COYH_DIR', __DIR__ );

/**
 * One administrator notice. This file keeps to old PHP syntax: it is the one
 * that has to run, and say what is wrong, on a server that is too old.
 *
 * @param string $message Plain text.
 * @param string $type    Notice type of WordPress: error, warning or info.
 */
function coyh_notice( $message, $type = 'error' ) {
	add_action(
		'admin_notices',
		static function () use ( $message, $type ) {
			if ( current_user_can( 'activate_plugins' ) ) {
				printf( '<div class="notice notice-%1$s"><p>%2$s</p></div>', esc_attr( $type ), esc_html( 'CircleOne Yrityshakemisto: ' . $message ) );
			}
		}
	);
}

/** Too old WordPress or PHP: only a notice, and no other file is loaded. */
function coyh_platform_is_supported() {
	return is_wp_version_compatible( '7.1' ) && is_php_version_compatible( '8.4' );
}

if ( ! coyh_platform_is_supported() ) {
	add_action(
		'init',
		static function () {
			coyh_notice( __( 'lisäosa vaatii WordPressin version 7.1 ja PHP:n version 8.4 tai uudemmat. Lisäosa ei ole toiminnassa.', 'circleone-yrityshakemisto' ) );
		}
	);
	return;
}

require_once COYH_DIR . '/includes/class-coyh-directory.php';
require_once COYH_DIR . '/includes/class-coyh-content.php';
require_once COYH_DIR . '/includes/class-coyh-fields.php';
require_once COYH_DIR . '/includes/class-coyh-block.php';
require_once COYH_DIR . '/includes/class-coyh-rest.php';
require_once COYH_DIR . '/includes/class-coyh-company-role.php';
require_once COYH_DIR . '/includes/class-coyh-updater.php';

// Updates come from the releases of the public GitHub repository, without a token.
( new Coyh_Updater( __FILE__, 'CircleOneFI/circleone-yrityshakemisto' ) )->register();

function coyh_has_acf_pro(): bool {
	return defined( 'ACF_PRO' ) && ACF_PRO && function_exists( 'acf_add_local_field_group' ) && function_exists( 'get_fields' );
}

/**
 * Runs when every plugin is loaded, so the order of the plugins does not matter.
 */
function coyh_boot(): void {
	add_action(
		'init',
		static function (): void {
			load_plugin_textdomain( 'circleone-yrityshakemisto', false, dirname( plugin_basename( COYH_FILE ) ) . '/languages' );
		},
		1
	);

	if ( ! coyh_has_acf_pro() ) {
		add_action( 'init', static fn() => coyh_notice( __( 'lisäosa vaatii ACF Pro -lisäosan. Lisäosa ei ole toiminnassa.', 'circleone-yrityshakemisto' ) ) );
		return;
	}

	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		require_once COYH_DIR . '/includes/class-coyh-cli.php';
		WP_CLI::add_command( 'yrityshakemisto', 'Coyh_Cli' );
	}

	Coyh_Directory::register();
	Coyh_Content::register();
	Coyh_Fields::register();
	Coyh_Block::register();
	Coyh_Rest::register();
	Coyh_Company_Role::register();
}
add_action( 'plugins_loaded', 'coyh_boot' );

function coyh_activate(): void {
	Coyh_Directory::flush();
}
register_activation_hook( __FILE__, 'coyh_activate' );

function coyh_deactivate(): void {
	Coyh_Directory::flush();
}
register_deactivation_hook( __FILE__, 'coyh_deactivate' );
