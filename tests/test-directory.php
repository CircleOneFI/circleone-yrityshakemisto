<?php
declare(strict_types=1);

const COYH_API = '/circleone-yrityshakemisto/v1/';

test(
	'julkisuus: luonnos, yksityinen, roskakoriin siirretty ja yhteyshenkilö eivät näy missään',
	function () {
		$ids = small_site();
		foreach ( array( 'draft', 'private', 'trash', 'pending', 'future' ) as $status ) {
			company( "Piilo $status Oy", full_fields( $ids['industry'], array( $ids['sub'] ) ), $status );
		}
		assert_same( 3, count( $GLOBALS['wpt']['routes'] ), 'three own routes' );
		$public = everything_public();
		assert_contains( 'Testi Oy', $public );
		assert_lacks( 'Piilo', $public );
		assert_lacks( 'Salainen', $public );
		assert_lacks( 'contact_person', $public );
		assert_same( 1, rest_get( COYH_API . 'services' )[0]['total_company_count'] );
	}
);

test(
	'julkisuus: uusi kenttä ei ole julkinen ennen kuin se on sallittujen listalla',
	function () {
		$ids = small_site();
		$GLOBALS['wpt']['acf'][ Coyh_Fields::COMPANY_GROUP ]['fields'][] = array(
			'name' => 'internal_rating',
			'type' => 'text',
		);
		update_field( 'internal_rating', 'sisäinen arvio', $ids['company'] );
		Coyh_Directory::flush();
		assert_same( 'sisäinen arvio', get_fields( $ids['company'] )['internal_rating'] );
		assert_lacks( 'sisäinen arvio', everything_public() );
	}
);

test(
	'julkisuus: sisältötyypit eivät ole WordPressin omassa rajapinnassa, joka näyttäisi yritysten tunnukset',
	function () {
		site_boots();
		foreach ( $GLOBALS['wpt']['post_types'] as $type ) {
			assert_same( false, $type->args['show_in_rest'] );
		}
		assert_same( array( 0, 0 ), array_column( $GLOBALS['wpt']['acf'], 'show_in_rest' ) );
	}
);

test(
	'julkisuus: salasanalla suojattu yritys ei näy',
	function () {
		$ids                           = small_site();
		$id                            = company( 'Suojattu Oy', full_fields( $ids['industry'], array( $ids['sub'] ) ) );
		get_post( $id )->post_password = 'salasana';
		assert_lacks( 'Suojattu', everything_public() );
		assert_same( 1, rest_get( COYH_API . 'services' )[0]['total_company_count'] );
	}
);

test(
	'muistiinpanot: lyhytkoodeja ei ajeta eikä vaarallista HTML:ää julkaista',
	function () {
		$ids = small_site();
		update_field( 'notes', 'Alku [lyhytkoodi] loppu<script>alert(1)</script>', $ids['company'] );
		Coyh_Directory::flush();
		$notes = rest_get( COYH_API . 'companies' )[0]['notes'];
		assert_contains( 'Alku', $notes );
		assert_lacks( 'lyhytkoodi', $notes );
		assert_lacks( 'AJETTU', $notes );
		assert_lacks( '<script', $notes );
	}
);

test(
	'rajapinta: yritys kaikkine julkisine kenttineen',
	function () {
		$ids     = small_site();
		$company = rest_get( COYH_API . 'companies' )[0];
		assert_same( array( 'id', 'title', ...Coyh_Directory::PUBLIC_FIELDS ), array_keys( $company ) );
		assert_same( 1250000, $company['turnover'] );
		assert_same( 12, $company['staff'] );
		assert_same( 'Alueellinen', $company['market_area'] );
		assert_same( 'FI12345671', $company['vat_id'] );
		assert_same( "<p>Muistiinpano</p>\n", $company['notes'] );
		assert_same( '43320', $company['industry']['code'] );
		assert_same( 'Rakennuspuusepän asennustyöt', $company['industry']['name'] );
		assert_same( $ids['sub'], $company['services'][0]['id'] );
	}
);

test(
	'palvelupuu: yläluokka tyhjänä, nollana ja puuttuvana on pääluokka',
	function () {
		small_site();
		$services = array( service( '3. Tyhjä', 3, '' ), service( '4. Nolla', 4, 0 ), service( '5. Tekstinolla', 5, '0' ), add_term( 'service', '6. Puuttuva', array( 'service_id' => 6 ) ) );
		company( 'Monta Oy', array( 'services' => $services ) );
		$main = rest_get( COYH_API . 'services' );
		assert_same( array( '1. Rakentaminen', '2. Kulttuuri', '3. Tyhjä', '4. Nolla', '5. Tekstinolla', '6. Puuttuva' ), array_column( $main, 'title' ) );
		assert_same( array( '1.2. Remontit' ), array_column( $main[0]['children'], 'title' ) );
	}
);

test(
	'palvelupuu: vain luokat, joissa on yrityksiä, luonnollisessa järjestyksessä',
	function () {
		$ids = small_site();
		company( 'Toinen Oy', array( 'services' => array( service( '1.11. Katot', 111, 1 ), service( '10. Muut', 10 ) ) ) );
		assert_same( array( '1. Rakentaminen', '1.2. Remontit', '1.11. Katot', '10. Muut' ), tree_of( render_block( Coyh_Block::NAME ) ) );
		$main = rest_get( COYH_API . 'services' )[0];
		assert_same( 0, $main['company_count'] );
		assert_same( 2, $main['total_company_count'], 'the main service covers its subservices' );
	}
);

test(
	'palvelupuu: pääluokkaan kuuluvat alaluokkien yritykset kerran',
	function () {
		$ids  = small_site();
		$deep = service( '1.2.1. Keittiöt', 1021, 102 );
		$id   = company( 'Syvä Oy', array( 'services' => array( $deep, $ids['main'], $ids['sub'] ) ) );
		assert_same( 2, rest_get( COYH_API . 'services' )[0]['total_company_count'] );
		preg_match( '#data-services="([^"]*)"><header><h4>Syvä Oy#', render_block( Coyh_Block::NAME ), $m );
		$listed = array_map( 'intval', explode( ' ', $m[1] ) );
		sort( $listed );
		assert_same( array( $ids['main'], $ids['sub'], $deep ), $listed );
	}
);

test(
	'palvelupuu: yritys liittyy viittauksella eikä otsikon alkuosalla',
	function () {
		small_site();
		company( 'Kehäsaha Oy', array( 'services' => array( service( '1.2 Sahaus', 7 ) ) ) );
		$counts = array_column( rest_get( COYH_API . 'services' ), 'total_company_count', 'title' );
		assert_same( 1, $counts['1. Rakentaminen'], 'only Testi Oy, although 1.2 begins with 1.' );
		assert_same( 1, $counts['1.2 Sahaus'] );
	}
);

test(
	'palvelupuu: puuttuva yläluokka ja kehä eivät kaada eivätkä kadota yrityksiä',
	function () {
		small_site();
		company( 'Orpo Oy', array( 'services' => array( service( '7. Orpo', 7, 999 ) ) ) );
		company( 'Kehä Oy', array( 'services' => array( service( '8. Kehä A', 8, 9 ), service( '9. Kehä B', 9, 8 ) ) ) );
		company( 'Itse Oy', array( 'services' => array( service( '12. Itse', 12, 12 ) ) ) );
		assert_same( array( '1. Rakentaminen', '1.2. Remontit', '7. Orpo', '8. Kehä A', '9. Kehä B', '12. Itse' ), tree_of( render_block( Coyh_Block::NAME ) ) );
		$check = check_output();
		assert_contains( 'yläluokkaa 999 ei ole', $check );
		assert_contains( 'muodostavat kehän', $check );
	}
);

test(
	'viittaukset: toimiala ja palvelu ilman koodia toimivat',
	function () {
		small_site();
		company(
			'Koodeitta Oy',
			array(
				'industry' => array( add_term( 'industry', 'Muu käsityö' ) ),
				'services' => array( service( 'Hirsityöt', 50 ) ),
			)
		);
		$company = rest_get( COYH_API . 'companies' )[0];
		assert_same( array( '', 'Muu käsityö' ), array( $company['industry']['code'], $company['industry']['name'] ) );
		$html = render_block( Coyh_Block::NAME );
		assert_true( in_array( 'Hirsityöt', tree_of( $html ), true ) );
		assert_contains( '<td>Muu käsityö</td>', $html );
	}
);

test(
	'viittaukset: poistettu ja julkaisematon ohitetaan, ja tarkistus kertoo niistä',
	function () {
		$ids = small_site();
		wp_delete_post( $ids['industry'] );
		$draft = service( '20. Luonnos', 20, '', 'draft' );
		company( 'Vajaa Oy', array( 'services' => array( 12345, $draft, $ids['sub'] ) ) );
		company( 'Tyhjä Oy' );
		$html = render_block( Coyh_Block::NAME );
		assert_same( array( 'Testi Oy', 'Tyhjä Oy', 'Vajaa Oy' ), companies_of( $html ) );
		assert_lacks( 'Luonnos', $html );
		assert_same( null, rest_get( COYH_API . 'companies' )[0]['industry'] );
		assert_same( array(), rest_get( COYH_API . 'companies' )[1]['services'] );
		$check = check_output();
		assert_contains( 'palvelu 12345 on poistettu tai julkaisematta', $check );
		assert_contains( "palvelu $draft on poistettu tai julkaisematta", $check );
		assert_contains( 'toimiala ' . $ids['industry'] . ' on poistettu', $check );
		assert_contains( '"Tyhjä Oy": palvelu puuttuu', $check );
	}
);

test(
	'välimuisti: yrityksen, toimialan ja palvelun muutos näkyy heti kaikkialla',
	function () {
		$ids = small_site();
		everything_public();
		assert_true( is_array( get_transient( 'coyh_model' ) ) );

		company( 'Uusi Oy', array( 'services' => array( $ids['empty'] ) ) );
		assert_same( 1, rest_get( COYH_API . 'services' )[1]['total_company_count'], 'a new company counts in its service at once' );

		wp_insert_post( array( 'ID' => $ids['company'] ), array( 'phone_number' => '050 111 1111' ) );
		assert_contains( '050 111 1111', render_block( Coyh_Block::NAME ), 'fields ACF writes during save_post' );

		wp_insert_post(
			array(
				'ID'         => $ids['industry'],
				'post_title' => '43320 Uusi nimi',
			)
		);
		assert_contains( 'Uusi nimi', everything_public() );
		wp_delete_post( $ids['sub'] );
		assert_lacks( 'Remontit', everything_public() );
		wp_insert_post(
			array(
				'ID'          => $ids['company'],
				'post_status' => 'trash',
			)
		);
		assert_lacks( 'Testi Oy', everything_public() );
	}
);

test(
	'välimuisti: muun sisällön tallennus ei tyhjennä',
	function () {
		small_site();
		everything_public();
		wp_insert_post(
			array(
				'post_type'  => 'page',
				'post_title' => 'Sivu',
			)
		);
		assert_true( is_array( get_transient( 'coyh_model' ) ) );
	}
);
