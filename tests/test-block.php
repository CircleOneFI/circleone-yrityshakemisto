<?php
declare(strict_types=1);

/** Labels of the table's visible columns. */
function visible_columns( string $html ): array {
	return texts( $html, '#<th scope="col"(?![^>]* hidden)[^>]*>(.*?)</th>#' );
}

test(
	'lohko: kaikki yritykset, puu ja taulukko ovat palvelimen HTML:ssä',
	function () {
		small_site();
		company( 'Toinen Oy' );
		$html = render_block( Coyh_Block::NAME );
		assert_same( array( 'Testi Oy', 'Toinen Oy' ), companies_of( $html ) );
		assert_same( 2, substr_count( $html, '<th scope="row">' ) );
		assert_same( array( '1. Rakentaminen', '1.2. Remontit' ), tree_of( $html ) );
		assert_same( array( 'Toiminnot', 'Y-tunnus', 'Yritys', 'Toimiala', 'Palvelut' ), visible_columns( $html ) );
		assert_contains( 'data-controls hidden', $html, 'controls wait for JavaScript' );
	}
);

test(
	'lohko: linkit soittoon, sähköpostiin, verkkosivuille, reittiin, karttaan ja YTJ:hin',
	function () {
		small_site();
		$html = render_block( Coyh_Block::NAME );
		foreach ( array( 'tel:0400000000', 'mailto:info@yritys.example', 'https://www.yritys.example/', 'https://www.google.com/maps/dir/?api=1&#038;destination=61.5%2C23.5', 'https://www.google.com/maps/search/?api=1&#038;query=61.5%2C23.5', 'https://tietopalvelu.ytj.fi/yritys/1234567-1' ) as $address ) {
			assert_contains( 'href="' . $address . '"', $html );
		}
		assert_contains( 'aria-label="Soita: Testi Oy"', $html );
		assert_contains( "1\u{A0}250\u{A0}000\u{A0}€", $html );
		assert_contains( 'Testitie 1, 00000 Mallila', $html );
		assert_lacks( 'wp-admin', $html, 'no edit links' );
	}
);

test(
	'lohko: näkymä ja sarakkeet asetuksista, tuntemattomat arvot ohitetaan',
	function () {
		small_site();
		$companies = render_block(
			Coyh_Block::NAME,
			array(
				'view'    => 'companies',
				'columns' => array( 'staff', 'olematon' ),
			)
		);
		assert_same( array(), companies_of( $companies ) );
		assert_same( array( 'Yritys', 'Henkilöstö' ), visible_columns( $companies ) );
		$services = render_block( Coyh_Block::NAME, array( 'view' => 'services' ) );
		assert_lacks( '<table', $services );
		assert_same( array( 'Testi Oy' ), companies_of( $services ) );
		$odd = render_block( Coyh_Block::NAME, array( 'view' => 'x', 'columns' => 'x' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
		assert_contains( 'data-panel="services"', $odd );
		assert_contains( 'data-panel="companies"', $odd );
	}
);

test(
	'lohko: kaksi samalla sivulla ei jaa tunnisteita',
	function () {
		small_site();
		preg_match_all( '/ id="([^"]+)"/', render_block( Coyh_Block::NAME ) . render_block( Coyh_Block::NAME ), $m );
		assert_true( count( $m[1] ) > 6 );
		assert_same( $m[1], array_values( array_unique( $m[1] ) ) );
	}
);

test(
	'lohko: tyhjä hakemisto kertoo olevansa tyhjä',
	function () {
		site_boots();
		$html = render_block( Coyh_Block::NAME );
		assert_contains( 'Hakemistossa ei ole vielä yrityksiä.', $html );
		assert_lacks( '<table', $html );
	}
);

test(
	'lohko: yrityksen kirjoittama teksti ei ole koodia',
	function () {
		$ids    = small_site();
		$attack = '<script>alert(1)</script>"\'';
		company(
			$attack,
			array(
				'website'       => 'javascript:alert(1)',
				'phone_number'  => $attack,
				'email_address' => $attack,
				'business_id'   => $attack,
				'description'   => $attack,
				'address'       => $attack,
				'market_area'   => $attack,
				'staff'         => $attack,
				'coordinates'   => array(
					'lat' => $attack,
					'lng' => 1,
				),
				'services'      => array( service( $attack, 9 ) ),
				'industry'      => array( add_term( 'industry', $attack ) ),
			)
		);
		$html = render_block( Coyh_Block::NAME );
		assert_lacks( '<script', $html );
		assert_lacks( 'javascript:', $html );
	}
);

test(
	'lohko: nolla ja teksti eivät ole numeroita, tyhjälle ei tule lajitteluarvoa',
	function () {
		small_site();
		company(
			'Nolla Oy',
			array(
				'turnover' => '0',
				'staff'    => 'ei tiedossa',
			)
		);
		$html = render_block( Coyh_Block::NAME );
		assert_same( 3, substr_count( $html, 'data-value="' ), 'only the numbers of Testi Oy' );
		assert_contains( 'data-value="1250000"', $html );
	}
);

test(
	'lohko: yrityksen kirjoittama lyhytkoodi on pelkkää tekstiä',
	function () {
		$ids  = small_site();
		$code = '[lyhytkoodi a="1"]';
		company( "Koodi $code", array_merge( full_fields( $ids['industry'], array( $ids['sub'] ) ), array_fill_keys( array( 'business_id', 'phone_number', 'email_address', 'website', 'address', 'description', 'market_area' ), $code ) ) );
		$html = render_block( Coyh_Block::NAME );
		assert_same( 0, preg_match( '/[\[\]]/', $html ) );
		assert_contains( 'Koodi [lyhytkoodi', html_entity_decode( $html, ENT_QUOTES ) );
	}
);
