<?php
/** Content of a small site. Every value is invented. */

declare(strict_types=1);

function add_term( string $type, string $title, array $fields = array(), string $status = 'publish' ): int {
	return wp_insert_post(
		array(
			'post_type'   => $type,
			'post_title'  => $title,
			'post_status' => $status,
		),
		$fields
	);
}
function service( string $title, int $service_id, mixed $parent_id = '', string $status = 'publish' ): int {
	return add_term(
		'service',
		$title,
		array(
			'service_id' => $service_id,
			'parent'     => $parent_id,
		),
		$status
	);
}
function company( string $title, array $fields = array(), string $status = 'publish', int $author = 0 ): int {
	return wp_insert_post(
		array(
			'post_type'   => 'company',
			'post_title'  => $title,
			'post_status' => $status,
			'post_author' => $author,
		),
		$fields
	);
}
/** Every field filled in, the private contact person as well. */
function full_fields( int $industry, array $services ): array {
	return array(
		'business_id'           => '1234567-1',
		'vat_id'                => 'FI12345671',
		'turnover'              => '1 250 000',
		'staff'                 => '12',
		'year_of_establishment' => 1999,
		'industry'              => array( (string) $industry ),
		'services'              => array_map( 'strval', $services ),
		'market_area'           => 'regional',
		'contact_person'        => 'Salainen Henkilö',
		'phone_number'          => '040 000 0000',
		'email_address'         => 'info@yritys.example',
		'website'               => 'https://www.yritys.example/',
		'address'               => 'Testitie 1',
		'post_code'             => '00000',
		'post_office'           => 'Mallila',
		'description'           => 'Kuvaus',
		'notes'                 => 'Muistiinpano',
		'coordinates'           => array(
			'address' => 'Testitie 1',
			'lat'     => 61.5,
			'lng'     => 23.5,
			'zoom'    => 14,
		),
	);
}
/** A booted site: one industry, services 1 > 1.2 and 2, and one company in 1.2. */
function small_site(): array {
	site_boots();
	$ids            = array(
		'industry' => add_term( 'industry', '43320 Rakennuspuusepän asennustyöt' ),
		'main'     => service( '1. Rakentaminen', 1 ),
		'sub'      => service( '1.2. Remontit', 102, 1 ),
		'empty'    => service( '2. Kulttuuri', 2 ),
	);
	$ids['company'] = company( 'Testi Oy', full_fields( $ids['industry'], array( $ids['sub'] ) ) );
	return $ids;
}
/** Every public output of the plugin as one text: the block and all of its routes. */
function everything_public(): string {
	$out = render_block( 'circleone/yrityshakemisto' );
	foreach ( array_keys( $GLOBALS['wpt']['routes'] ) as $route ) {
		$out .= json_encode( rest_get( $route ), JSON_UNESCAPED_UNICODE );
	}
	return $out;
}
/** Texts of the elements a class or tag matches: '<li data-service' etc. is too brittle to compare whole. */
function texts( string $html, string $pattern ): array {
	preg_match_all( $pattern, $html, $m );
	return array_map( static fn( $text ) => html_entity_decode( strip_tags( $text ), ENT_QUOTES ), $m[1] );
}
function tree_of( string $html ): array {
	return texts( $html, '#<span class="yrityshakemisto__service">(.*?)</span>#' );
}
function companies_of( string $html ): array {
	return texts( $html, '#<h4>(.*?)</h4>#' );
}
