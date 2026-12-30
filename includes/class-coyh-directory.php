<?php
/**
 * The only place that reads companies, industries and services.
 *
 * Gives a ready model: the published companies with their public fields, the
 * service tree and the number of companies in each service. The block, the
 * REST routes and WP-CLI use nothing else.
 *
 * @package CircleOneYrityshakemisto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Coyh_Directory {

	public const COMPANY  = 'company';
	public const SERVICE  = 'service';
	public const INDUSTRY = 'industry';
	public const TYPES    = array( self::COMPANY, self::SERVICE, self::INDUSTRY );

	/**
	 * Company fields anyone may see. A field is private until it is listed
	 * here. contact_person is left out on purpose.
	 */
	public const PUBLIC_FIELDS = array(
		'business_id',
		'vat_id',
		'turnover',
		'staff',
		'year_of_establishment',
		'industry',
		'services',
		'market_area',
		'phone_number',
		'email_address',
		'website',
		'address',
		'post_code',
		'post_office',
		'description',
		'notes',
		'coordinates',
	);

	private const NUMBERS = array( 'turnover', 'staff', 'year_of_establishment' );

	private const CACHE = 'coyh_model';

	public static function register(): void {
		// ACF saves the fields on save_post at priority 10. A change of status, trashing included, is a save too.
		add_action( 'save_post', array( self::class, 'flush_for' ), 20, 2 );
		add_action( 'deleted_post', array( self::class, 'flush_for' ), 20, 2 );
	}

	public static function flush_for( int $post_id, WP_Post $post ): void {
		if ( in_array( $post->post_type, self::TYPES, true ) ) {
			self::flush();
		}
	}

	public static function flush(): void {
		delete_transient( self::CACHE );
	}

	/**
	 * The published companies in alphabetical order. Every company has the
	 * same keys: id, title and PUBLIC_FIELDS. A missing number, industry or
	 * coordinates is null, any other missing value is an empty string.
	 */
	public static function companies(): array {
		return self::model()['companies'];
	}

	/**
	 * The main services, each with its subservices in children. company_ids
	 * covers the subservices, company_count only the service itself.
	 */
	public static function services(): array {
		return self::model()['services'];
	}

	/** The published industries in the order they were added. */
	public static function industries(): array {
		return self::model()['industries'];
	}

	private static function model(): array {
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) && COYH_VERSION === ( $cached['version'] ?? '' ) ) {
			return $cached;
		}
		$model = self::build();
		set_transient( self::CACHE, $model, 12 * HOUR_IN_SECONDS );
		return $model;
	}

	/** Reads everything from the database. problems is for audit(). */
	private static function build(): array {
		$problems   = array();
		$industries = self::terms( self::INDUSTRY );
		$services   = self::terms( self::SERVICE );
		$companies  = array();
		$members    = array(); // service => companies that refer to it

		foreach ( self::published( self::COMPANY ) as $post ) {
			$company = self::company( $post, $industries, $services, $problems );
			foreach ( $company['services'] as $service ) {
				$members[ $service['id'] ][] = $post->ID;
			}
			$companies[] = $company;
		}

		return array(
			'version'    => COYH_VERSION,
			'companies'  => $companies,
			'services'   => self::tree( $services, $members, $problems ),
			'industries' => array_values( $industries ),
			'problems'   => $problems,
		);
	}

	/** @return WP_Post[] */
	private static function published( string $type ): array {
		$by_id = self::INDUSTRY === $type;
		return get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => -1,
				'orderby'        => $by_id ? 'ID' : 'title',
				'order'          => 'ASC',
			)
		);
	}

	/** Published industries or services by id: id, title, and the title split to code and name. */
	private static function terms( string $type ): array {
		$terms = array();
		foreach ( self::published( $type ) as $post ) {
			$title              = trim( $post->post_title );
			$coded              = 1 === preg_match( '/^(\d[\d.]*)\s+(.+)$/us', $title, $match );
			$terms[ $post->ID ] = array(
				'id'    => $post->ID,
				'title' => $title,
				'code'  => $coded ? $match[1] : '',
				'name'  => $coded ? $match[2] : $title,
				'order' => (int) $post->menu_order,
			);
		}
		if ( self::SERVICE === $type ) {
			// "1.5." comes before "1.11.".
			uasort( $terms, static fn( array $a, array $b ): int => $a['order'] <=> $b['order'] ?: strnatcasecmp( $a['title'], $b['title'] ) );
		}
		return array_map( static fn( array $term ): array => array_diff_key( $term, array( 'order' => 0 ) ), $terms );
	}

	private static function company( WP_Post $post, array $industries, array $services, array &$problems ): array {
		$company = array(
			'id'    => $post->ID,
			'title' => $post->post_title,
		);
		foreach ( self::PUBLIC_FIELDS as $field ) {
			// ACF would run the shortcodes a company writes in its notes, as whoever happens to load the page.
			$stored[ $field ]  = get_field( $field, $post->ID, 'notes' !== $field );
			$company[ $field ] = is_scalar( $stored[ $field ] ) ? trim( (string) $stored[ $field ] ) : '';
		}
		$company['notes'] = wpautop( wp_kses_post( strip_shortcodes( $company['notes'] ) ) );
		foreach ( self::NUMBERS as $field ) {
			$company[ $field ] = self::number( $company[ $field ] );
		}

		$place                  = $stored['coordinates'] ?? null;
		$company['coordinates'] = is_array( $place ) && is_numeric( $place['lat'] ?? null ) && is_numeric( $place['lng'] ?? null ) ? $place : null;

		$found               = self::references( $stored['industry'] ?? null, $industries, $post, __( 'toimiala', 'circleone-yrityshakemisto' ), $problems );
		$company['industry'] = $found[0] ?? null;
		$company['services'] = self::references( $stored['services'] ?? null, $services, $post, __( 'palvelu', 'circleone-yrityshakemisto' ), $problems );
		return $company;
	}

	/** Digits with or without spaces. Empty, zero and text are no number. */
	private static function number( string $value ): ?int {
		$number = (int) preg_replace( '/\s+/u', '', $value );
		return 0 === $number ? null : $number;
	}

	/** The published terms a relationship field refers to. Others are skipped and reported. */
	private static function references( mixed $value, array $terms, WP_Post $post, string $what, array &$problems ): array {
		$ids   = array_map( static fn( mixed $item ): int => (int) ( $item instanceof WP_Post ? $item->ID : $item ), array_filter( is_array( $value ) ? $value : array( $value ) ) );
		$found = array();
		foreach ( array_unique( $ids ) as $id ) {
			if ( isset( $terms[ $id ] ) ) {
				$found[] = $terms[ $id ];
			} else {
				/* translators: 1: company, 2: "toimiala" or "palvelu", 3: post ID */
				$problems[] = sprintf( __( 'Yritys %1$s: %2$s %3$d on poistettu tai julkaisematta.', 'circleone-yrityshakemisto' ), self::label( $post->ID, $post->post_title ), $what, $id );
			}
		}
		if ( ! $ids ) {
			/* translators: 1: company, 2: "toimiala" or "palvelu" */
			$problems[] = sprintf( __( 'Yritys %1$s: %2$s puuttuu.', 'circleone-yrityshakemisto' ), self::label( $post->ID, $post->post_title ), $what );
		}
		return $found;
	}

	/**
	 * Services as a tree. The parent field holds the service_id of the parent.
	 * Missing, empty and 0 mean a main service. So does a parent that does not
	 * exist, or a circle, because the companies would otherwise be unreachable.
	 */
	private static function tree( array $services, array $members, array &$problems ): array {
		$parents = array(); // post id => service_id of the parent, '' for a main service
		$by_sid  = array(); // service_id => post id
		foreach ( $services as $id => $service ) {
			$fields         = get_fields( $id );
			$fields         = is_array( $fields ) ? $fields : array();
			$sid            = self::service_id( $fields['service_id'] ?? '' );
			$parents[ $id ] = self::service_id( $fields['parent'] ?? '' );

			$services[ $id ]['service_id'] = $sid;
			if ( '' === $sid ) {
				/* translators: %s: service */
				$problems[] = sprintf( __( 'Palvelu %s: palvelun ID puuttuu.', 'circleone-yrityshakemisto' ), self::label( $id, $service['title'] ) );
			} elseif ( isset( $by_sid[ $sid ] ) ) {
				/* translators: 1: service, 2: service id */
				$problems[] = sprintf( __( 'Palvelu %1$s: palvelun ID %2$s on käytössä toisella palvelulla.', 'circleone-yrityshakemisto' ), self::label( $id, $service['title'] ), $sid );
			} else {
				$by_sid[ $sid ] = $id;
			}
		}

		$children = array(); // post id of the parent, 0 for main services => post ids
		foreach ( $parents as $id => $sid ) {
			$parent = '' === $sid ? 0 : ( $by_sid[ $sid ] ?? 0 );
			if ( '' !== $sid && 0 === $parent ) {
				/* translators: 1: service, 2: service id */
				$problems[] = sprintf( __( 'Palvelu %1$s: yläluokkaa %2$s ei ole, joten palvelu näkyy pääluokkana.', 'circleone-yrityshakemisto' ), self::label( $id, $services[ $id ]['title'] ), $sid );
			}
			$children[ $parent ][] = $id;
		}

		$placed = array();
		$node   = static function ( int $id, string $parent_sid ) use ( &$node, &$placed, $services, $children, $members ): array {
			$placed[ $id ] = true;
			$direct        = $members[ $id ] ?? array();
			$all           = $direct;
			$below         = array();
			foreach ( $children[ $id ] ?? array() as $child ) {
				if ( ! isset( $placed[ $child ] ) ) {
					$branch  = $node( $child, $services[ $id ]['service_id'] );
					$below[] = $branch;
					$all     = array_merge( $all, $branch['company_ids'] );
				}
			}
			return array(
				...$services[ $id ],
				'parent'        => $parent_sid,
				'company_count' => count( $direct ),
				'company_ids'   => array_values( array_unique( $all ) ),
				'children'      => $below,
			);
		};

		$tree = array();
		foreach ( $children[0] ?? array() as $id ) {
			$tree[] = $node( $id, '' );
		}
		foreach ( array_keys( $services ) as $id ) {
			if ( ! isset( $placed[ $id ] ) ) {
				/* translators: %s: service */
				$problems[] = sprintf( __( 'Palvelu %s: yläluokat muodostavat kehän, joten palvelu näkyy pääluokkana.', 'circleone-yrityshakemisto' ), self::label( $id, $services[ $id ]['title'] ) );
				$tree[]     = $node( $id, '' );
			}
		}
		return $tree;
	}

	/** A number field as text; no value and 0 are ''. */
	private static function service_id( mixed $value ): string {
		$number = is_scalar( $value ) ? (int) $value : 0;
		return 0 === $number ? '' : (string) $number;
	}

	private static function label( int $id, string $title ): string {
		return $id . ' "' . $title . '"';
	}

	/**
	 * What is stored, straight from the database: the number of posts by type
	 * and status, the number of companies of each service in tree order, and
	 * the problems the model works around.
	 */
	public static function audit(): array {
		$model  = self::build();
		$counts = array();
		foreach ( self::TYPES as $type ) {
			$counts[ $type ] = array_diff_key( array_filter( array_map( 'intval', (array) wp_count_posts( $type ) ) ), array( 'auto-draft' => 0 ) );
		}
		return array(
			'counts'   => $counts,
			'services' => $model['services'],
			'problems' => $model['problems'],
		);
	}
}
