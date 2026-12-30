<?php
/**
 * The block circleone/yrityshakemisto. The server prints every company and
 * the whole service tree, so the directory can be read without JavaScript.
 * assets/view.js adds the tabs, search, sorting, columns and paging to it.
 *
 * @package CircleOneYrityshakemisto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Coyh_Block {

	public const NAME = 'circleone/yrityshakemisto';

	private const VIEWS           = array( 'both', 'services', 'companies' );
	private const DEFAULT_COLUMNS = array( 'actions', 'business_id', 'industry', 'services' );
	private const PAGE_SIZES      = array( 25, 50, 100, 200 );
	private const PAGE_SIZE       = 50;

	/** Fields the table search reads, whether or not their column is shown. */
	private const SEARCHED = array( 'business_id', 'title', 'industry', 'services', 'year_of_establishment', 'market_area' );
	private const NUMERIC  = array( 'turnover', 'staff', 'year_of_establishment' );

	public static function register(): void {
		add_action( 'init', array( self::class, 'register_block' ) );
	}

	public static function register_block(): void {
		$assets = plugins_url( 'assets/', COYH_FILE );
		wp_register_style( 'coyh-style', $assets . 'style.css', array(), COYH_VERSION );
		wp_register_script(
			'coyh-view',
			$assets . 'view.js',
			array(),
			COYH_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_register_script( 'coyh-editor', $assets . 'editor.js', array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ), COYH_VERSION, true );
		wp_set_script_translations( 'coyh-editor', 'circleone-yrityshakemisto', COYH_DIR . '/languages' );
		$columns = array_diff_key( self::columns(), array( 'title' => '' ) );
		wp_add_inline_script( 'coyh-editor', 'window.coyhColumns = ' . wp_json_encode( $columns ) . ';', 'before' );

		register_block_type(
			COYH_DIR . '/blocks/yrityshakemisto',
			array( 'render_callback' => static fn( array $attributes ): string => self::render( $attributes ) )
		);
	}

	/** Columns of the table in order. The company name is always shown. */
	private static function columns(): array {
		return array(
			'actions'               => __( 'Toiminnot', 'circleone-yrityshakemisto' ),
			'business_id'           => __( 'Y-tunnus', 'circleone-yrityshakemisto' ),
			'title'                 => __( 'Yritys', 'circleone-yrityshakemisto' ),
			'industry'              => __( 'Toimiala', 'circleone-yrityshakemisto' ),
			'services'              => __( 'Palvelut', 'circleone-yrityshakemisto' ),
			'description'           => __( 'Kuvaus', 'circleone-yrityshakemisto' ),
			'turnover'              => __( 'Liikevaihto', 'circleone-yrityshakemisto' ),
			'staff'                 => __( 'Henkilöstö', 'circleone-yrityshakemisto' ),
			'year_of_establishment' => __( 'Perustamisvuosi', 'circleone-yrityshakemisto' ),
			'market_area'           => __( 'Markkina-alue', 'circleone-yrityshakemisto' ),
			'address'               => __( 'Osoite', 'circleone-yrityshakemisto' ),
			'phone_number'          => __( 'Puhelin', 'circleone-yrityshakemisto' ),
			'email_address'         => __( 'Sähköposti', 'circleone-yrityshakemisto' ),
			'website'               => __( 'Verkkosivut', 'circleone-yrityshakemisto' ),
		);
	}

	/**
	 * The block as HTML. Must run while WordPress renders a block, because the
	 * wrapper gets that block's own classes.
	 *
	 * @param array  $attributes Block attributes; missing and unknown values get the defaults.
	 */
	public static function render( array $attributes ): string {
		$view    = in_array( $attributes['view'] ?? '', self::VIEWS, true ) ? $attributes['view'] : 'both';
		$columns = is_array( $attributes['columns'] ?? null ) ? $attributes['columns'] : self::DEFAULT_COLUMNS;

		$companies = Coyh_Directory::companies();
		$id        = wp_unique_id( 'yrityshakemisto-' );
		$wrapper   = get_block_wrapper_attributes(
			array(
				'class'                => 'yrityshakemisto',
				'data-yrityshakemisto' => (string) wp_json_encode( self::strings() ),
			)
		);

		$html = '';
		if ( ! $companies ) {
			$html = '<p class="yrityshakemisto__message">' . esc_html__( 'Hakemistossa ei ole vielä yrityksiä.', 'circleone-yrityshakemisto' ) . '</p>';
		} else {
			$html .= 'companies' === $view ? '' : self::services_panel( $id, $companies );
			$html .= 'services' === $view ? '' : self::companies_panel( $id, $companies, $columns );
		}
		// WordPress runs shortcodes over the finished page, so one that a company wrote in its details must not look like one.
		$html = str_replace( array( '[', ']' ), array( '&#091;', '&#093;' ), $html );
		return "<div $wrapper>$html</div>";
	}

	/** Texts view.js shows. %d and %s are filled there. */
	private static function strings(): array {
		return array(
			'one'        => __( '1 yritys', 'circleone-yrityshakemisto' ),
			/* translators: %d: number of companies, never 1 */
			'many'       => __( '%d yritystä', 'circleone-yrityshakemisto' ),
			/* translators: 1: page, 2: number of pages */
			'page'       => __( 'Sivu %1$d / %2$d', 'circleone-yrityshakemisto' ),
			/* translators: %s: column */
			'ascending'  => __( 'Järjestys: %s, nouseva', 'circleone-yrityshakemisto' ),
			/* translators: %s: column */
			'descending' => __( 'Järjestys: %s, laskeva', 'circleone-yrityshakemisto' ),
			'choose'     => __( 'Valitse palvelu', 'circleone-yrityshakemisto' ),
			'chooseHelp' => __( 'Valitse palvelu, niin näet sitä tarjoavat yritykset.', 'circleone-yrityshakemisto' ),
			'tabs'       => __( 'Hakutapa', 'circleone-yrityshakemisto' ),
		);
	}

	/* ------------------------------------------------------------ service search */

	private static function services_panel( string $id, array $companies ): string {
		$services_of = array(); // company => services it is listed under, main services included
		$tree        = self::tree_items( Coyh_Directory::services(), $services_of );
		$cards       = '';
		foreach ( $companies as $company ) {
			$cards .= self::card( $company, $services_of[ $company['id'] ] ?? array() );
		}
		if ( '' === $tree ) {
			$tree = '<p class="yrityshakemisto__message">' . esc_html__( 'Yhdelläkään palvelulla ei ole vielä yrityksiä.', 'circleone-yrityshakemisto' ) . '</p>';
		} else {
			$tree = '<ul class="yrityshakemisto__tree" aria-labelledby="' . esc_attr( $id ) . '-puu">' . $tree . '</ul>';
		}

		return '<section class="yrityshakemisto__panel" data-panel="services" aria-labelledby="' . esc_attr( $id ) . '-palvelut">'
			. '<h2 id="' . esc_attr( $id ) . '-palvelut">' . esc_html__( 'Palveluhaku', 'circleone-yrityshakemisto' ) . '</h2>'
			. '<p>' . esc_html__( 'Palveluhakemistosta löydät alueen yritykset palveluittain.', 'circleone-yrityshakemisto' ) . '</p>'
			. '<div class="yrityshakemisto__services">'
			. '<div class="yrityshakemisto__menu"><h3 id="' . esc_attr( $id ) . '-puu">' . esc_html__( 'Luokitellut palvelut', 'circleone-yrityshakemisto' ) . '</h3>' . $tree . '</div>'
			. '<div class="yrityshakemisto__listing">'
			. '<h3 data-listing-title>' . esc_html__( 'Kaikki yritykset', 'circleone-yrityshakemisto' ) . '</h3>'
			. '<p class="yrityshakemisto__status" role="status" data-listing-status></p>'
			. $cards
			. '</div></div></section>';
	}

	/** Services with companies as list items. Fills in the services of each company. */
	private static function tree_items( array $services, array &$services_of ): string {
		$html = '';
		foreach ( $services as $service ) {
			if ( ! $service['company_ids'] ) {
				continue;
			}
			foreach ( $service['company_ids'] as $company_id ) {
				$services_of[ $company_id ][] = $service['id'];
			}
			$below = self::tree_items( $service['children'], $services_of );
			$html .= '<li data-service="' . esc_attr( (string) $service['id'] ) . '"><span class="yrityshakemisto__service">' . esc_html( $service['title'] ) . '</span>'
				. ( '' === $below ? '' : '<ul>' . $below . '</ul>' ) . '</li>';
		}
		return $html;
	}

	private static function card( array $company, array $service_ids ): string {
		$rows = '';
		foreach (
			array(
				'phone_number'  => __( 'Puhelin', 'circleone-yrityshakemisto' ),
				'email_address' => __( 'Sähköposti', 'circleone-yrityshakemisto' ),
				'website'       => __( 'Verkkosivut', 'circleone-yrityshakemisto' ),
				'address'       => __( 'Osoite', 'circleone-yrityshakemisto' ),
				'coordinates'   => __( 'Sijainti', 'circleone-yrityshakemisto' ),
				'industry'      => __( 'Toimiala', 'circleone-yrityshakemisto' ),
				'services'      => __( 'Palvelut', 'circleone-yrityshakemisto' ),
				'description'   => __( 'Kuvaus', 'circleone-yrityshakemisto' ),
			) as $field => $label
		) {
			$value = 'industry' === $field ? esc_html( $company['industry']['title'] ?? '' ) : self::value( $company, $field );
			if ( '' !== $value ) {
				$rows .= '<dt>' . esc_html( $label ) . '</dt><dd>' . $value . '</dd>';
			}
		}
		$business_id = self::value( $company, 'business_id' );
		return '<article class="yrityshakemisto__card" data-services="' . esc_attr( implode( ' ', $service_ids ) ) . '">'
			. '<header><h4>' . esc_html( $company['title'] ) . '</h4>' . ( '' === $business_id ? '' : '<p>' . $business_id . '</p>' ) . '</header>'
			. ( '' === $rows ? '' : '<dl>' . $rows . '</dl>' )
			. '</article>';
	}

	/* ------------------------------------------------------------ company search */

	private static function companies_panel( string $id, array $companies, array $shown ): string {
		$head    = '';
		$choices = '';
		$visible = array();
		foreach ( self::columns() as $column => $label ) {
			$visible[ $column ] = 'title' === $column || in_array( $column, $shown, true );
			$head              .= '<th scope="col" data-column="' . esc_attr( $column ) . '"'
				. ( 'actions' === $column ? '' : ' data-sortable="' . ( in_array( $column, self::NUMERIC, true ) ? 'number' : 'text' ) . '"' )
				. ( in_array( $column, self::SEARCHED, true ) ? ' data-searched' : '' )
				. ( $visible[ $column ] ? '' : ' hidden' ) . '>' . esc_html( $label ) . '</th>';
			if ( 'title' !== $column ) {
				$choices .= '<label><input type="checkbox" value="' . esc_attr( $column ) . '"' . ( $visible[ $column ] ? ' checked' : '' ) . '> ' . esc_html( $label ) . '</label>';
			}
		}

		$body = '';
		foreach ( $companies as $company ) {
			$body .= '<tr>';
			foreach ( $visible as $column => $is_visible ) {
				$body .= self::cell( $company, $column, $is_visible );
			}
			$body .= '</tr>';
		}

		return '<section class="yrityshakemisto__panel" data-panel="companies" aria-labelledby="' . esc_attr( $id ) . '-yritykset">'
			. '<h2 id="' . esc_attr( $id ) . '-yritykset">' . esc_html__( 'Yrityshaku', 'circleone-yrityshakemisto' ) . '</h2>'
			. '<div data-controls hidden>'
			. '<p class="yrityshakemisto__search"><label for="' . esc_attr( $id ) . '-haku">' . esc_html__( 'Hae nimellä, toimialalla tai palvelulla', 'circleone-yrityshakemisto' ) . '</label>'
			. '<input type="search" id="' . esc_attr( $id ) . '-haku" autocomplete="off" data-search></p>'
			. '<fieldset class="yrityshakemisto__columns" data-columns><legend>' . esc_html__( 'Näytettävät sarakkeet', 'circleone-yrityshakemisto' ) . '</legend>' . $choices . '</fieldset>'
			. '</div>'
			. '<p class="yrityshakemisto__status" role="status" data-status></p>'
			. '<div class="yrityshakemisto__scroll" role="region" tabindex="0" aria-labelledby="' . esc_attr( $id ) . '-yritykset" data-table>'
			. '<table><thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table></div>'
			. '<p class="yrityshakemisto__message" data-no-results hidden>' . esc_html__( 'Haku ei tuottanut tuloksia. Kokeile toista hakusanaa.', 'circleone-yrityshakemisto' ) . '</p>'
			. self::pagination( $id )
			. '</section>';
	}

	private static function pagination( string $id ): string {
		$buttons = '';
		foreach (
			array(
				'first'    => __( 'Ensimmäinen', 'circleone-yrityshakemisto' ),
				'previous' => __( 'Edellinen', 'circleone-yrityshakemisto' ),
				'next'     => __( 'Seuraava', 'circleone-yrityshakemisto' ),
				'last'     => __( 'Viimeinen', 'circleone-yrityshakemisto' ),
			) as $move => $label
		) {
			$buttons .= '<button type="button" data-move="' . $move . '">' . esc_html( $label ) . '</button>';
		}
		$sizes = '';
		foreach ( self::PAGE_SIZES as $size ) {
			$sizes .= '<option' . ( self::PAGE_SIZE === $size ? ' selected' : '' ) . '>' . $size . '</option>';
		}
		return '<nav class="yrityshakemisto__pagination" aria-label="' . esc_attr__( 'Yritysluettelon sivut', 'circleone-yrityshakemisto' ) . '" data-pagination hidden>' . $buttons
			. '<label for="' . esc_attr( $id ) . '-koko">' . esc_html__( 'Yrityksiä sivulla', 'circleone-yrityshakemisto' ) . '</label>'
			. '<select id="' . esc_attr( $id ) . '-koko" data-page-size>' . $sizes . '</select></nav>';
	}

	private static function cell( array $company, string $column, bool $visible ): string {
		$tag   = 'title' === $column ? 'th scope="row"' : 'td';
		$class = match ( true ) {
			in_array( $column, self::NUMERIC, true ) => ' class="yrityshakemisto__number"',
			in_array( $column, array( 'business_id', 'phone_number' ), true ) => ' class="yrityshakemisto__code"',
			default => '',
		};
		$sort = in_array( $column, self::NUMERIC, true ) && null !== $company[ $column ] ? ' data-value="' . $company[ $column ] . '"' : '';
		return '<' . $tag . $class . $sort . ( $visible ? '' : ' hidden' ) . '>' . self::value( $company, $column ) . '</' . substr( $tag, 0, 2 ) . '>';
	}

	/* ------------------------------------------------------------ one value as HTML */

	/** Escaped HTML of a column or field, '' when there is nothing to show. */
	private static function value( array $company, string $field ): string {
		$text = $company[ $field ] ?? '';
		return match ( $field ) {
			'actions'       => self::actions( $company ),
			'title'         => '' === self::web_address( $company ) ? esc_html( $text ) : self::link( $company['website'], $text, true ),
			'business_id'   => 1 === preg_match( '/^\d{6,7}-\d$/', $text ) ? self::link( 'https://tietopalvelu.ytj.fi/yritys/' . $text, $text, true, __( 'YTJ-tiedot', 'circleone-yrityshakemisto' ) ) : esc_html( $text ),
			'industry'      => esc_html( $text['name'] ?? '' ),
			'services'      => esc_html( implode( '; ', array_column( $text, 'title' ) ) ),
			'description'   => nl2br( esc_html( $text ) ),
			'turnover'      => null === $company['turnover'] ? '' : esc_html( number_format( $text, 0, ',', "\u{00A0}" ) . "\u{00A0}€" ),
			'address'       => '' === $text ? '' : esc_html( implode( ', ', array_filter( array( $text, trim( $company['post_code'] . ' ' . $company['post_office'] ) ) ) ) ),
			'phone_number'  => '' === $text ? '' : self::link( self::phone_address( $text ), $text ),
			'email_address' => '' === $text ? '' : self::link( 'mailto:' . $text, $text ),
			'website'       => '' === self::web_address( $company ) ? '' : self::link( $text, (string) preg_replace( '#^\w+://|/$#', '', $text ), true ),
			'coordinates'   => implode( ' ', array_map( static fn( array $map ): string => self::link( $map[0], $map[1], true ), self::maps( $company ) ) ),
			default         => esc_html( (string) $text ),
		};
	}

	/** The company's website when it is a web address, otherwise ''. */
	private static function web_address( array $company ): string {
		return esc_url( $company['website'], array( 'http', 'https' ) );
	}

	private static function phone_address( string $phone ): string {
		return 'tel:' . preg_replace( '/[^\d+]/', '', $phone );
	}

	/** Google Maps addresses with their labels, none without coordinates. */
	private static function maps( array $company ): array {
		if ( null === $company['coordinates'] ) {
			return array();
		}
		$point = rawurlencode( (float) $company['coordinates']['lat'] . ',' . (float) $company['coordinates']['lng'] );
		return array(
			'route' => array( 'https://www.google.com/maps/dir/?api=1&destination=' . $point, __( 'Reittiohje', 'circleone-yrityshakemisto' ) ),
			'map'   => array( 'https://www.google.com/maps/search/?api=1&query=' . $point, __( 'Näytä kartalla', 'circleone-yrityshakemisto' ) ),
		);
	}

	/** A text link. A link to a new tab says so, after what it is about when $about is given. */
	private static function link( string $address, string $text, bool $new_tab = false, string $about = '' ): string {
		if ( ! $new_tab ) {
			return '<a href="' . esc_url( $address ) . '">' . esc_html( $text ) . '</a>';
		}
		$note = ( '' === $about ? '' : ', ' . $about ) . ' ' . __( '(avautuu uuteen välilehteen)', 'circleone-yrityshakemisto' );
		return '<a href="' . esc_url( $address ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '<span class="yrityshakemisto__hidden">' . esc_html( $note ) . '</span></a>';
	}

	/** Icon links: call, email, route and map. */
	private static function actions( array $company ): string {
		$links = array();
		if ( '' !== $company['phone_number'] ) {
			$links['phone'] = array( self::phone_address( $company['phone_number'] ), __( 'Soita', 'circleone-yrityshakemisto' ) );
		}
		if ( '' !== $company['email_address'] ) {
			$links['email'] = array( 'mailto:' . $company['email_address'], __( 'Lähetä sähköpostia', 'circleone-yrityshakemisto' ) );
		}
		$html = '';
		foreach ( $links + self::maps( $company ) as $icon => list( $address, $label ) ) {
			$new_tab = in_array( $icon, array( 'route', 'map' ), true );
			$name    = $label . ': ' . $company['title'] . ( $new_tab ? ' ' . __( '(avautuu uuteen välilehteen)', 'circleone-yrityshakemisto' ) : '' );
			$html   .= '<a class="yrityshakemisto__action" href="' . esc_url( $address ) . '" title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $name ) . '"' . ( $new_tab ? ' target="_blank" rel="noopener"' : '' ) . '>' . self::icon( $icon ) . '</a>';
		}
		return '' === $html ? '' : '<span class="yrityshakemisto__actions">' . $html . '</span>';
	}

	private static function icon( string $name ): string {
		$path = array(
			'phone' => 'M5 3h4l2 5-3 2a12 12 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z',
			'email' => 'M3 5h18v14H3zM3 6l9 7 9-7',
			'route' => 'M12 3l8 17-8-4-8 4z',
			'map'   => 'M12 21s7-6.5 7-11.5a7 7 0 0 0-14 0C5 14.5 12 21 12 21zM12 7.5a2 2 0 1 0 0 4 2 2 0 0 0 0-4z',
		)[ $name ];
		return '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="' . $path . '"/></svg>';
	}
}
