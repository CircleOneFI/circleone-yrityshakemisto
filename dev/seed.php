<?php
/**
 * Keksitty testidata: 8 toimialaa, 17 palvelua ja 60 yritystä.
 *
 *   wp eval-file dev/seed.php           luo tai päivittää
 *   wp eval-file dev/seed.php poista    poistaa seedin luomat sisällöt
 *
 * Tunnistaa omat sisältönsä metatiedosta, joten ajo on toistettavissa eikä
 * poisto koske muuhun sisältöön. Vaatii, että sisältötyypit on rekisteröity.
 *
 * @package CircleOneYrityshakemisto
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

$coyh_seed_find = static function ( ?string $key = null ): array {
	$query = array(
		'post_type'      => array( 'company', 'service', 'industry' ),
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_key'       => '_coyh_seed',
	);
	if ( null !== $key ) {
		$query['meta_value'] = $key;
	}
	return get_posts( $query );
};

if ( 'poista' === ( $args[0] ?? '' ) ) {
	$coyh_seed_ids = $coyh_seed_find();
	foreach ( $coyh_seed_ids as $coyh_seed_id ) {
		wp_delete_post( $coyh_seed_id, true );
	}
	WP_CLI::success( count( $coyh_seed_ids ) . ' seed-sisältöä poistettu.' );
	return;
}

$coyh_seed_put = static function ( string $type, string $title ) use ( $coyh_seed_find ): int {
	$key   = $type . ':' . $title;
	$found = $coyh_seed_find( $key );
	return $found[0] ?? wp_insert_post(
		array(
			'post_type'   => $type,
			'post_title'  => $title,
			'post_status' => 'publish',
			'meta_input'  => array( '_coyh_seed' => $key ),
		)
	);
};

$coyh_seed_industries = array();
foreach ( array( '01500 Yhdistetty kasvinviljely ja kotieläintalous', '02200 Puunkorjuu', '25620 Metallin työstö', '43320 Rakennuspuusepän asennustyöt', '47111 Elintarvikkeiden vähittäiskauppa', '49410 Tieliikenteen tavarankuljetus', '56101 Ravintolat', '62020 Tietotekninen konsultointi' ) as $coyh_seed_title ) {
	$coyh_seed_industries[] = $coyh_seed_put( 'industry', $coyh_seed_title );
}

// Otsikko, palvelun ID ja yläluokan ID (tyhjä = pääluokka).
$coyh_seed_rows     = array(
	array( '1. Kuljetus ja ajoneuvot', 1, '' ),
	array( '1.2. Tavarankuljetus', 102, 1 ),
	array( '1.11. Rengastyöt', 111, 1 ),
	array( '2. Kaupat ja ravintolat', 2, '' ),
	array( '2.1. Ruokakaupat', 201, 2 ),
	array( '2.3. Lounasravintolat', 203, 2 ),
	array( '3. Maa- ja metsätalous', 3, '' ),
	array( '3.1. Peltotyöt', 301, 3 ),
	array( '3.4. Metsänhoito', 304, 3 ),
	array( '4. Rakentaminen', 4, '' ),
	array( '4.1. Uudisrakentaminen', 401, 4 ),
	array( '4.2. Remontit', 402, 4 ),
	array( '5. Teollisuus', 5, '' ),
	array( '5.1. Metallityöt', 501, 5 ),
	array( '10. Asiantuntijapalvelut', 10, '' ),
	array( '10.1. Verkkopalvelut', 1001, 10 ),
	array( '11. Kulttuuri', 11, '' ), // ei yrityksiä: ei näy palveluhaussa
);
$coyh_seed_services = array();
foreach ( $coyh_seed_rows as list( $coyh_seed_title, $coyh_seed_sid, $coyh_seed_parent ) ) {
	$coyh_seed_id = $coyh_seed_put( 'service', $coyh_seed_title );
	update_field( 'service_id', $coyh_seed_sid, $coyh_seed_id );
	update_field( 'parent', $coyh_seed_parent, $coyh_seed_id );
	$coyh_seed_services[ $coyh_seed_sid ] = $coyh_seed_id;
}

// Nimen loppuosa, toimialan järjestysnumero ja palvelut.
$coyh_seed_kinds  = array(
	array( 'Kuljetus', 5, array( 102 ) ),
	array( 'Rengas', 5, array( 111, 102 ) ),
	array( 'Kyläkauppa', 4, array( 201 ) ),
	array( 'Lounastupa', 6, array( 203 ) ),
	array( 'Tila', 0, array( 301 ) ),
	array( 'Metsä', 1, array( 304, 301 ) ),
	array( 'Rakennus', 3, array( 401, 402 ) ),
	array( 'Remontti', 3, array( 402 ) ),
	array( 'Konepaja', 2, array( 501 ) ),
	array( 'Digi', 7, array( 1001, 10 ) ),
);
$coyh_seed_names  = array( 'Aapasuon', 'Honkaniemen', 'Järvenpohjan', 'Koivurinteen', 'Mäntyharjun', 'Ylätalon' );
$coyh_seed_areas  = array( 'local', 'regional', 'national', 'international' );
$coyh_seed_people = array( 'Testi Henkilö', 'Malli Yrittäjä', 'Esimerkki Omistaja' );

for ( $coyh_seed_i = 0; $coyh_seed_i < 60; $coyh_seed_i++ ) {
	list( $coyh_seed_kind, $coyh_seed_industry, $coyh_seed_sids ) = $coyh_seed_kinds[ $coyh_seed_i % 10 ];

	$coyh_seed_title  = $coyh_seed_names[ intdiv( $coyh_seed_i, 10 ) ] . ' ' . $coyh_seed_kind . ' Oy';
	$coyh_seed_host   = sanitize_title( $coyh_seed_title ) . '.example';
	$coyh_seed_sparse = 7 === $coyh_seed_i % 8; // joka kahdeksannelta puuttuu vapaaehtoisia tietoja
	$coyh_seed_id     = $coyh_seed_put( 'company', $coyh_seed_title );

	$coyh_seed_fields = array(
		'business_id'           => sprintf( '%07d-%d', 1000000 + $coyh_seed_i * 7919, $coyh_seed_i % 10 ),
		'vat_id'                => sprintf( 'FI%07d%d', 1000000 + $coyh_seed_i * 7919, $coyh_seed_i % 10 ),
		'turnover'              => $coyh_seed_sparse ? '' : ( ( $coyh_seed_i * 7 ) % 23 + 1 ) * 45000,
		'staff'                 => $coyh_seed_sparse ? '' : (string) ( ( $coyh_seed_i * 5 ) % 31 + 1 ),
		'year_of_establishment' => 1970 + ( $coyh_seed_i * 11 ) % 55,
		'industry'              => array( $coyh_seed_industries[ $coyh_seed_industry ] ),
		'services'              => array_map( static fn( int $sid ): int => $coyh_seed_services[ $sid ], $coyh_seed_sids ),
		'market_area'           => $coyh_seed_areas[ $coyh_seed_i % 4 ],
		'contact_person'        => $coyh_seed_people[ $coyh_seed_i % 3 ],
		'phone_number'          => sprintf( '040 000 %04d', $coyh_seed_i ),
		'email_address'         => 'info@' . $coyh_seed_host,
		'website'               => $coyh_seed_sparse ? '' : 'https://www.' . $coyh_seed_host . '/',
		'address'               => 'Esimerkkitie ' . ( $coyh_seed_i + 1 ),
		'post_code'             => '00000',
		'post_office'           => 'Mallila',
		'description'           => $coyh_seed_title . ' on keksitty yritys testausta varten.',
		'notes'                 => 'Muistiinpano ' . ( $coyh_seed_i + 1 ),
		'coordinates'           => $coyh_seed_sparse ? '' : array(
			'address' => 'Esimerkkitie ' . ( $coyh_seed_i + 1 ),
			'lat'     => 61.5 + $coyh_seed_i * 0.01,
			'lng'     => 23.5 + $coyh_seed_i * 0.01,
			'zoom'    => 14,
		),
	);
	foreach ( $coyh_seed_fields as $coyh_seed_name => $coyh_seed_value ) {
		update_field( $coyh_seed_name, $coyh_seed_value, $coyh_seed_id );
	}
}

// Kenttien suora päivitys ei tyhjennä välimuistia, joten tallennetaan yksi sisältö lopuksi.
wp_update_post( array( 'ID' => $coyh_seed_id ) );

WP_CLI::success( count( $coyh_seed_industries ) . ' toimialaa, ' . count( $coyh_seed_services ) . ' palvelua ja 60 yritystä luotu tai päivitetty.' );
