<?php
/**
 * WP-CLI: wp yrityshakemisto
 *
 * @package CircleOneYrityshakemisto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Yrityshakemiston komennot.
 */
final class Coyh_Cli {

	/**
	 * Kertoo yritysten, toimialojen, palveluiden ja lohkojen määrät sekä poikkeamat.
	 *
	 * Komento vain lukee.
	 *
	 * ## EXAMPLES
	 *
	 *     wp yrityshakemisto check
	 */
	public function check(): void {
		$audit = Coyh_Directory::audit();
		foreach (
			array(
				Coyh_Directory::COMPANY  => __( 'Yrityksiä', 'circleone-yrityshakemisto' ),
				Coyh_Directory::INDUSTRY => __( 'Toimialoja', 'circleone-yrityshakemisto' ),
				Coyh_Directory::SERVICE  => __( 'Palveluita', 'circleone-yrityshakemisto' ),
			) as $type => $label
		) {
			WP_CLI::log( $label . ': ' . self::statuses( $audit['counts'][ $type ] ) );
		}

		WP_CLI::log( __( 'Lohkoja:', 'circleone-yrityshakemisto' ) );
		foreach ( self::blocks() as $name => $places ) {
			WP_CLI::log( sprintf( '  %s: %d%s', $name, array_sum( $places ), $places ? ' (' . implode( ', ', array_keys( $places ) ) . ')' : '' ) );
		}

		WP_CLI::log( __( 'Yrityksiä palveluittain, alaluokat mukaan lukien:', 'circleone-yrityshakemisto' ) );
		self::log_services( $audit['services'], '  ' );

		$problems = $audit['problems'];
		if ( ! get_role( Coyh_Company_Role::ROLE ) ) {
			$problems[] = __( 'Käyttäjärooli company puuttuu.', 'circleone-yrityshakemisto' );
		}
		foreach ( $problems as $problem ) {
			WP_CLI::log( __( 'Poikkeama:', 'circleone-yrityshakemisto' ) . ' ' . self::clean( $problem ) );
		}
		/* translators: %d: number of problems */
		WP_CLI::log( sprintf( __( 'Poikkeamia: %d', 'circleone-yrityshakemisto' ), count( $problems ) ) );
	}

	private static function statuses( array $counts ): string {
		$parts = array();
		foreach ( $counts as $status => $count ) {
			$parts[] = "$status $count";
		}
		return array_sum( $counts ) . ( $parts ? ' (' . implode( ', ', $parts ) . ')' : '' );
	}

	private static function log_services( array $services, string $indent ): void {
		foreach ( $services as $service ) {
			WP_CLI::log( $indent . self::clean( $service['title'] ) . ': ' . count( $service['company_ids'] ) );
			self::log_services( $service['children'], $indent . '  ' );
		}
	}

	/** Uses of the directory block by name: place => number of blocks. */
	private static function blocks(): array {
		$found = array( Coyh_Block::NAME => array() );

		$contents = array();
		foreach ( (array) get_option( 'widget_block', array() ) as $number => $widget ) {
			if ( is_array( $widget ) && isset( $widget['content'] ) ) {
				$contents[ 'widget ' . $number ] = $widget['content'];
			}
		}
		global $wpdb;
		foreach ( array_keys( $found ) as $name ) {
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WordPress has no function that finds a block in every post type
				$wpdb->prepare( "SELECT ID, post_type, post_content FROM $wpdb->posts WHERE post_content LIKE %s AND post_type <> 'revision' AND post_status NOT IN ( 'trash', 'auto-draft' ) ORDER BY ID", '%' . $wpdb->esc_like( '<!-- wp:' . $name ) . '%' )
			);
			foreach ( $rows as $row ) {
				$contents[ $row->post_type . ' ' . $row->ID ] = $row->post_content;
			}
		}
		foreach ( $contents as $place => $content ) {
			foreach ( array_keys( $found ) as $name ) {
				$count = preg_match_all( '#<!-- wp:' . preg_quote( $name, '#' ) . '[\s/]#', (string) $content );
				if ( $count ) {
					$found[ $name ][ $place ] = $count;
				}
			}
		}
		return $found;
	}

	/** Titles are typed by people; a terminal acts on control characters. */
	private static function clean( string $text ): string {
		return (string) preg_replace( '/[\x{00}-\x{1F}\x{7F}-\x{9F}]/u', '', $text );
	}
}
