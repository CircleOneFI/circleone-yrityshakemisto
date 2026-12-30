<?php
/**
 * What a user with the company role sees: after login their own company
 * details, and an admin without what they do not need. Other users are not
 * affected. This only tidies the view: the rights come from the role.
 *
 * @package CircleOneYrityshakemisto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Coyh_Company_Role {

	/** Name of the role, a contract with the users already on sites. */
	public const ROLE = 'company';

	private const LIST_PAGE = 'edit.php?post_type=company';

	public static function register(): void {
		add_filter( 'login_redirect', array( self::class, 'after_login' ), 20, 3 );
		add_action( 'wp_dashboard_setup', array( self::class, 'clear_dashboard' ), 999 );
		add_action( 'admin_menu', array( self::class, 'trim_menu' ), 999 );
		add_action( 'admin_head', array( self::class, 'trim_list' ) );
	}

	private static function applies_to( mixed $user ): bool {
		return $user instanceof WP_User && in_array( self::ROLE, (array) $user->roles, true );
	}

	public static function after_login( mixed $redirect_to, mixed $requested, mixed $user ): mixed {
		return self::applies_to( $user ) ? admin_url( self::LIST_PAGE ) : $redirect_to;
	}

	public static function clear_dashboard(): void {
		if ( self::applies_to( wp_get_current_user() ) ) {
			$GLOBALS['wp_meta_boxes']['dashboard'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress has no function to remove every box
		}
	}

	public static function trim_menu(): void {
		if ( ! self::applies_to( wp_get_current_user() ) ) {
			return;
		}
		foreach ( array( 'edit.php', 'edit.php?post_type=page', 'edit.php?post_type=service', 'edit.php?post_type=industry', 'edit-comments.php', 'tools.php' ) as $page ) {
			remove_menu_page( $page );
		}
		remove_submenu_page( self::LIST_PAGE, 'post-new.php?post_type=company' );
	}

	/** Adding, searching, filtering and quick edit in the list of companies. */
	public static function trim_list(): void {
		$screen = get_current_screen();
		if ( self::applies_to( wp_get_current_user() ) && $screen && Coyh_Directory::COMPANY === $screen->post_type ) {
			echo '<style>.page-title-action, .subsubsub, .search-box, .tablenav, .row-actions .inline { display: none !important; } #posts-filter { margin-top: 20px; }</style>';
		}
	}
}
