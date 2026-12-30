<?php
/**
 * The plugin's own read-only routes.
 *
 * @package CircleOneYrityshakemisto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Coyh_Rest {

	public const ROUTES = 'circleone-yrityshakemisto/v1';

	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ), 10, 0 );
	}

	public static function register_routes(): void {
		self::route( self::ROUTES, '/companies', array( 'Coyh_Directory', 'companies' ) );
		self::route( self::ROUTES, '/services', static fn(): array => array_map( array( self::class, 'service' ), Coyh_Directory::services() ) );
		self::route( self::ROUTES, '/industries', array( 'Coyh_Directory', 'industries' ) );
	}

	/** A public route that answers GET with what $read returns. */
	public static function route( string $route_namespace, string $path, callable $read ): void {
		register_rest_route(
			$route_namespace,
			$path,
			array(
				'methods'             => 'GET',
				'callback'            => static fn(): array => $read(),
				'permission_callback' => '__return_true',
			)
		);
	}

	/** A service with the number of companies instead of their ids. */
	private static function service( array $service ): array {
		$service['total_company_count'] = count( $service['company_ids'] );
		$service['children']            = array_map( array( self::class, 'service' ), $service['children'] );
		unset( $service['company_ids'] );
		return $service;
	}
}
