<?php
/**
 * The post types and the user role. Their names, the capability type and the
 * role are a contract with the data already stored on sites: never rename.
 *
 * @package CircleOneYrityshakemisto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Coyh_Content {

	/** Post types as this plugin registered them, by name. */
	private static array $registered = array();

	public static function register(): void {
		self::$registered = array();
		add_action( 'init', array( self::class, 'register_types' ) );
		add_action( 'init', array( self::class, 'ensure_role' ) );
		add_action( 'admin_init', array( self::class, 'warn_about_foreign_types' ) );
	}

	public static function register_types(): void {
		self::register_type(
			Coyh_Directory::INDUSTRY,
			array(
				'supports'  => array( 'title', 'custom-fields' ),
				'menu_icon' => 'dashicons-portfolio',
				'labels'    => array(
					'name'          => __( 'Toimialat', 'circleone-yrityshakemisto' ),
					'singular_name' => __( 'Toimiala', 'circleone-yrityshakemisto' ),
					'add_new_item'  => __( 'Lisää toimiala', 'circleone-yrityshakemisto' ),
					'edit_item'     => __( 'Muokkaa toimialaa', 'circleone-yrityshakemisto' ),
				),
			)
		);
		self::register_type(
			Coyh_Directory::SERVICE,
			array(
				'supports'  => array( 'title', 'custom-fields' ),
				'menu_icon' => 'dashicons-portfolio',
				'labels'    => array(
					'name'          => __( 'Palvelut', 'circleone-yrityshakemisto' ),
					'singular_name' => __( 'Palvelu', 'circleone-yrityshakemisto' ),
					'add_new_item'  => __( 'Lisää palvelu', 'circleone-yrityshakemisto' ),
					'edit_item'     => __( 'Muokkaa palvelua', 'circleone-yrityshakemisto' ),
				),
			)
		);
		self::register_type(
			Coyh_Directory::COMPANY,
			array(
				'supports'        => array( 'title', 'custom-fields', 'author' ),
				'menu_icon'       => 'dashicons-building',
				'capability_type' => 'page',
				'hierarchical'    => true,
				'labels'          => array(
					'name'          => __( 'Yritykset', 'circleone-yrityshakemisto' ),
					'singular_name' => __( 'Yritys', 'circleone-yrityshakemisto' ),
					'add_new_item'  => __( 'Lisää yritys', 'circleone-yrityshakemisto' ),
					'edit_item'     => __( 'Muokkaa yritystä', 'circleone-yrityshakemisto' ),
				),
			)
		);
	}

	/** Leaves a type alone when another plugin or the theme already has it. */
	private static function register_type( string $type, array $args ): void {
		if ( post_type_exists( $type ) ) {
			return;
		}
		// Not public: a company has no page of its own.
		$object = register_post_type(
			$type,
			array(
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => true,
				'show_in_rest' => false, // otherwise /wp/v2/users lists the accounts of the companies to everyone
				'has_archive'  => false,
				...$args,
			)
		);
		if ( ! is_wp_error( $object ) ) {
			self::$registered[ $type ] = $object;
		}
	}

	/** The names are generic, so another plugin may use them, before or after this one. */
	public static function warn_about_foreign_types(): void {
		$foreign = array();
		foreach ( Coyh_Directory::TYPES as $type ) {
			if ( ( self::$registered[ $type ] ?? null ) !== get_post_type_object( $type ) ) {
				$foreign[] = $type;
			}
		}
		if ( $foreign ) {
			/* translators: %s: post type names */
			coyh_notice( sprintf( __( 'toinen lisäosa tai teema on rekisteröinyt samannimisen sisältötyypin (%s). Hakemisto ei välttämättä toimi oikein, ennen kuin toinen poistetaan käytöstä.', 'circleone-yrityshakemisto' ), implode( ', ', $foreign ) ), 'warning' );
		}
	}

	/**
	 * Creates the role when the site does not have it. An existing role is
	 * never changed. A new one gets what a contributor has, and the page
	 * capabilities a company needs to edit its own published details.
	 */
	public static function ensure_role(): void {
		if ( get_role( Coyh_Company_Role::ROLE ) ) {
			return;
		}
		add_role(
			Coyh_Company_Role::ROLE,
			__( 'Yritys', 'circleone-yrityshakemisto' ),
			array(
				'read'                 => true,
				'edit_posts'           => true,
				'delete_posts'         => true,
				'level_0'              => true,
				'level_1'              => true,
				'edit_pages'           => true,
				'edit_published_pages' => true,
			)
		);
	}
}
