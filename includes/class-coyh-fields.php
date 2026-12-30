<?php
/**
 * The ACF field groups. The group keys, field keys and field names are a
 * contract with the data already stored on sites: never change them.
 *
 * The groups are registered in code, so they win over a copy of the same
 * group in the database, and the plugin has no say in where the site saves
 * its own field groups.
 *
 * @package CircleOneYrityshakemisto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Coyh_Fields {

	public const COMPANY_GROUP = 'group_6510152f57eb3';
	public const SERVICE_GROUP = 'group_6533e612e0907';

	public static function register(): void {
		add_action( 'acf/include_fields', array( self::class, 'register_groups' ), 10, 0 );
	}

	public static function register_groups(): void {
		acf_add_local_field_group( self::group( self::COMPANY_GROUP, __( 'Yrityksen tiedot', 'circleone-yrityshakemisto' ), Coyh_Directory::COMPANY, self::company_fields() ) );
		acf_add_local_field_group( self::group( self::SERVICE_GROUP, __( 'Palvelun tiedot', 'circleone-yrityshakemisto' ), Coyh_Directory::SERVICE, self::service_fields() ) );
	}

	private static function group( string $key, string $title, string $post_type, array $fields ): array {
		return array(
			'key'                   => $key,
			'title'                 => $title,
			'fields'                => $fields,
			'location'              => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => $post_type ) ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- one rule on one line
			'position'              => 'normal',
			'style'                 => 'default',
			'label_placement'       => 'top',
			'instruction_placement' => 'field',
			'hide_on_screen'        => Coyh_Directory::COMPANY === $post_type ? array( 'permalink' ) : '',
			'active'                => true,
			'show_in_rest'          => 0,
		);
	}

	private static function field( string $key, string $name, string $label, string $type, string $width = '', array $more = array() ): array {
		return array(
			'key'      => $key,
			'name'     => $name,
			'label'    => $label,
			'type'     => $type,
			'required' => 0,
			'wrapper'  => array(
				'width' => $width,
				'class' => '',
				'id'    => '',
			),
			...$more,
		);
	}

	private static function relationship( string $key, string $name, string $label, string $post_type, int|string $max ): array {
		return self::field(
			$key,
			$name,
			$label,
			'relationship',
			'50',
			array(
				'required'      => 1,
				'post_type'     => array( $post_type ),
				'filters'       => array( 'search' ),
				'return_format' => 'id',
				'min'           => 1,
				'max'           => $max,
			)
		);
	}

	private static function company_fields(): array {
		return array(
			self::field( 'field_6510152f2ec62', 'business_id', __( 'Y-tunnus', 'circleone-yrityshakemisto' ), 'text', '50', array( 'required' => 1, 'placeholder' => '1234567-1' ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- one field on one line
			self::field( 'field_651018cbca03f', 'vat_id', __( 'ALV-tunnus', 'circleone-yrityshakemisto' ), 'text', '50', array( 'placeholder' => 'FI12345671' ) ),
			self::field( 'field_651018492ec63', 'turnover', __( 'Liikevaihto', 'circleone-yrityshakemisto' ), 'number', '33' ),
			self::field( 'field_6510186e2ec64', 'staff', __( 'Henkilöstö', 'circleone-yrityshakemisto' ), 'text', '33' ),
			self::field(
				'field_6524f855ee6a0',
				'year_of_establishment',
				__( 'Perustamisvuosi', 'circleone-yrityshakemisto' ),
				'number',
				'33',
				array(
					'min'  => 1800,
					'max'  => 2100,
					'step' => 1,
				)
			),
			self::relationship( 'field_651018812ec65', 'industry', __( 'Toimiala', 'circleone-yrityshakemisto' ), Coyh_Directory::INDUSTRY, 1 ),
			self::relationship( 'field_65155f79d1a32', 'services', __( 'Palvelut', 'circleone-yrityshakemisto' ), Coyh_Directory::SERVICE, '' ),
			self::field(
				'field_65152e73b4f9c',
				'market_area',
				__( 'Markkina-alue', 'circleone-yrityshakemisto' ),
				'select',
				'',
				array(
					'choices'       => array(
						'local'         => __( 'Paikallinen', 'circleone-yrityshakemisto' ),
						'regional'      => __( 'Alueellinen', 'circleone-yrityshakemisto' ),
						'national'      => __( 'Valtakunnallinen', 'circleone-yrityshakemisto' ),
						'international' => __( 'Kansainvälinen', 'circleone-yrityshakemisto' ),
					),
					'default_value' => false,
					'return_format' => 'label',
					'allow_null'    => 1,
				)
			),
			self::field( 'field_65103c8a61c45', 'contact_person', __( 'Yhteyshenkilö', 'circleone-yrityshakemisto' ), 'text', '50', array( 'instructions' => __( 'Yhteyshenkilö ei näy julkisesti. Sen näkevät vain ylläpito ja yritys itse.', 'circleone-yrityshakemisto' ) ) ),
			self::field( 'field_65103d91aa2b5', 'phone_number', __( 'Puhelin', 'circleone-yrityshakemisto' ), 'text', '50' ),
			self::field( 'field_65103d85aa2b4', 'email_address', __( 'Sähköpostiosoite', 'circleone-yrityshakemisto' ), 'email', '50' ),
			self::field( 'field_6512ef8ae644a', 'website', __( 'Verkko-osoite', 'circleone-yrityshakemisto' ), 'url', '50', array( 'placeholder' => 'https://www.example.fi' ) ),
			self::field( 'field_65103cdd61c47', 'address', __( 'Osoite', 'circleone-yrityshakemisto' ), 'text', '33' ),
			self::field( 'field_65103d1961c48', 'post_code', __( 'Postinumero', 'circleone-yrityshakemisto' ), 'text', '33' ),
			self::field( 'field_65103d3461c49', 'post_office', __( 'Postitoimipaikka', 'circleone-yrityshakemisto' ), 'text', '33' ),
			self::field( 'field_65523cbd0fac6', 'description', __( 'Lyhyt kuvaus', 'circleone-yrityshakemisto' ), 'textarea', '', array( 'rows' => 4 ) ),
			self::field(
				'field_651018e173548',
				'notes',
				__( 'Muistiinpanot', 'circleone-yrityshakemisto' ),
				'wysiwyg',
				'',
				array(
					'instructions' => __( 'Muistiinpanot ovat julkisia: ne näkyvät hakemiston avoimessa rajapinnassa.', 'circleone-yrityshakemisto' ),
					'tabs'         => 'visual',
					'toolbar'      => 'basic',
					'media_upload' => 0,
				)
			),
			self::field(
				'field_65103db036711',
				'coordinates',
				__( 'Sijainti kartalla', 'circleone-yrityshakemisto' ),
				'google_map',
				'',
				array(
					// The middle of Finland until the company picks its place.
					'center_lat' => '64.5',
					'center_lng' => '26.0',
					'zoom'       => 5,
					'height'     => 400,
				)
			),
		);
	}

	private static function service_fields(): array {
		return array(
			self::field( 'field_6533e61ad0a59', 'service_id', __( 'Palvelun ID', 'circleone-yrityshakemisto' ), 'number', '33', array( 'required' => 1, 'min' => 1 ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- one field on one line
			self::field(
				'field_6533e66f848e0',
				'parent',
				__( 'Vanhempi', 'circleone-yrityshakemisto' ),
				'number',
				'',
				array(
					'min'          => 1,
					'instructions' => __( 'Yläluokan palvelun ID. Pääluokalla kenttä on tyhjä.', 'circleone-yrityshakemisto' ),
				)
			),
		);
	}
}
