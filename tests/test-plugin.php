<?php
declare(strict_types=1);

/**
 * Runs code in a fresh PHP process with the stubs loaded: things that can be
 * defined only once, such as constants.
 */
function in_new_process( string $before, string $after ): string {
	$code = 'error_reporting( E_ALL ); set_error_handler( static function ( $severity, $message ) { throw new ErrorException( $message, 0, $severity ); } );'
		. $before . 'require ' . var_export( __DIR__ . '/bootstrap.php', true ) . '; require ' . var_export( __DIR__ . '/fixtures.php', true ) . ';' . $after;
	exec( escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg( $code ) . ' 2>&1', $output, $status );
	assert_same( 0, $status, implode( "\n", $output ) );
	return implode( "\n", $output );
}

const COYH_REPORT  = 'site_boots(); echo json_encode( array( array_keys( $GLOBALS["wpt"]["post_types"] ), array_keys( $GLOBALS["wpt"]["blocks"] ), array_keys( $GLOBALS["wpt"]["routes"] ), array_keys( $GLOBALS["wpt"]["acf"] ), isset( $GLOBALS["wpt"]["roles"]["company"] ), array_intersect( array( "save_post", "login_redirect", "admin_menu", "wp_dashboard_setup" ), array_keys( $GLOBALS["wpt"]["filters"] ) ) ) ), "\n", admin_notices();';
const COYH_NOTHING = '[[],[],[],[],false,[]]';

test(
	'vaatimukset: ilman ACF Prota vain ilmoitus',
	function () {
		list( $registered, $notice ) = explode( "\n", in_new_process( 'define( "ACF_PRO", false ); ', COYH_REPORT ) );
		assert_same( COYH_NOTHING, $registered );
		assert_contains( 'vaatii ACF Pro -lisäosan', $notice );
	}
);

test(
	'vaatimukset: liian vanhassa WordPressissä vain ilmoitus',
	function () {
		$output = in_new_process( '$GLOBALS["coyh_test_wp_version"] = "7.0.2"; ', 'var_dump( class_exists( "Coyh_Directory" ) ); do_action( "plugins_loaded" ); do_action( "init" ); echo admin_notices();' );
		assert_contains( 'bool(false)', $output );
		assert_contains( 'vaatii WordPressin version 7.1', $output );
	}
);

test(
	'rekisteröinti: sisältötyypit, oikeusmalli ja kenttäavaimet ovat sovitut',
	function () {
		site_boots();
		$types = $GLOBALS['wpt']['post_types'];
		assert_same( array( 'industry', 'service', 'company' ), array_keys( $types ) );
		assert_same( 'page', $types['company']->args['capability_type'] );
		assert_same( true, $types['company']->args['hierarchical'] );
		assert_same( false, $types['company']->args['public'] );
		assert_true( ! isset( $types['service']->args['capability_type'] ) );
		$keys = static fn( string $group ): array => array_column( $GLOBALS['wpt']['acf'][ $group ]['fields'], 'key', 'name' );
		assert_same(
			array(
				'business_id'           => 'field_6510152f2ec62',
				'vat_id'                => 'field_651018cbca03f',
				'turnover'              => 'field_651018492ec63',
				'staff'                 => 'field_6510186e2ec64',
				'year_of_establishment' => 'field_6524f855ee6a0',
				'industry'              => 'field_651018812ec65',
				'services'              => 'field_65155f79d1a32',
				'market_area'           => 'field_65152e73b4f9c',
				'contact_person'        => 'field_65103c8a61c45',
				'phone_number'          => 'field_65103d91aa2b5',
				'email_address'         => 'field_65103d85aa2b4',
				'website'               => 'field_6512ef8ae644a',
				'address'               => 'field_65103cdd61c47',
				'post_code'             => 'field_65103d1961c48',
				'post_office'           => 'field_65103d3461c49',
				'description'           => 'field_65523cbd0fac6',
				'notes'                 => 'field_651018e173548',
				'coordinates'           => 'field_65103db036711',
			),
			$keys( 'group_6510152f57eb3' )
		);
		assert_same(
			array(
				'service_id' => 'field_6533e61ad0a59',
				'parent'     => 'field_6533e66f848e0',
			),
			$keys( 'group_6533e612e0907' )
		);
		assert_same( '', admin_notices() );
	}
);

test(
	'rekisteröinti: toisen rekisteröimää sisältötyyppiä ei korvata, ja siitä ilmoitetaan',
	function () {
		$theirs = register_post_type( 'service', array( 'label' => 'Toisen palvelut' ) );
		site_boots();
		assert_true( get_post_type_object( 'service' ) === $theirs );
		assert_contains( 'samannimisen sisältötyypin (service)', admin_notices() );
		register_post_type( 'company', array( 'label' => 'Myöhemmin rekisteröity' ) );
		assert_contains( 'sisältötyypin (company, service)', admin_notices() );
	}
);

test(
	'rooli: olemassa olevan roolin oikeudet eivät muutu, puuttuva luodaan',
	function () {
		$GLOBALS['wpt']['roles']['company'] = array(
			'read'        => true,
			'oma_oikeus'  => true,
			'edit_others' => false,
		);
		$before                             = $GLOBALS['wpt']['roles']['company'];
		site_boots();
		assert_same( $before, get_role( 'company' )->capabilities );

		wp_reset_world();
		site_boots();
		log_in( 'company', 7 );
		$own    = company( 'Oma Oy', array(), 'publish', 7 );
		$others = company( 'Vieras Oy', array(), 'publish', 8 );
		assert_true( current_user_can( 'edit_post', $own ) );
		assert_true( ! current_user_can( 'edit_post', $others ) );
		assert_true( ! current_user_can( 'publish_pages' ) );
	}
);

test(
	'rooli: ohjausnäkymä, valikko ja kirjautuminen muuttuvat vain yritykseltä',
	function () {
		site_boots();
		$view = static function ( string $role ): array {
			$user                     = log_in( $role );
			$GLOBALS['wp_meta_boxes'] = array( 'dashboard' => array( 'normal' => array( 'core' => array( 'dashboard_activity' => array() ) ) ) );
			$GLOBALS['wpt']['menu']   = array( 'index.php', 'edit.php', 'edit.php?post_type=page', 'edit.php?post_type=company', 'edit.php?post_type=service', 'tools.php' );
			$GLOBALS['wpt']['screen'] = (object) array( 'post_type' => 'company' );
			do_action( 'wp_dashboard_setup' );
			do_action( 'admin_menu' );
			ob_start();
			do_action( 'admin_head' );
			return array( isset( $GLOBALS['wp_meta_boxes']['dashboard']['normal']['core']['dashboard_activity'] ), $GLOBALS['wpt']['menu'], '' !== ob_get_clean(), apply_filters( 'login_redirect', 'http://example.test/muu', '', $user ) );
		};
		assert_same( array( true, array( 'index.php', 'edit.php', 'edit.php?post_type=page', 'edit.php?post_type=company', 'edit.php?post_type=service', 'tools.php' ), false, 'http://example.test/muu' ), $view( 'administrator' ) );
		assert_same( array( false, array( 'index.php', 'edit.php?post_type=company' ), true, 'http://example.test/wp-admin/edit.php?post_type=company' ), $view( 'company' ) );
		assert_same( 'x', apply_filters( 'login_redirect', 'x', '', new WP_Error( 'wrong_password' ) ), 'a failed login' );
	}
);

test(
	'tarkistus: määrät, lohkot ja poikkeamat, eikä mitään kirjoiteta',
	function () {
		$ids = small_site();
		company( 'Luonnos Oy', array(), 'draft' );
		service( '1.3. Kaksoiskappale', 102, 1 );
		wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:circleone/yrityshakemisto {"view":"services"} /--><!-- wp:circleone/yrityshakemisto /-->',
			)
		);
		$before = serialize( array( $GLOBALS['wpt']['options'], $GLOBALS['wpt']['posts'], $GLOBALS['wpt']['meta'] ) );
		$check  = check_output();
		assert_same( $before, serialize( array( $GLOBALS['wpt']['options'], $GLOBALS['wpt']['posts'], $GLOBALS['wpt']['meta'] ) ) );
		assert_contains( 'Yrityksiä: 2 (publish 1, draft 1)', $check );
		assert_contains( 'Toimialoja: 1 (publish 1)', $check );
		assert_contains( 'Palveluita: 4 (publish 4)', $check );
		assert_contains( 'circleone/yrityshakemisto: 2 (page ', $check );
		assert_contains( "  1. Rakentaminen: 1\n    1.2. Remontit: 1", $check );
		assert_contains( 'palvelun ID 102 on käytössä toisella palvelulla', $check );
		assert_contains( 'Poikkeamia: 1', $check );
	}
);

test(
	'käytöstä poisto: välimuisti tyhjenee',
	function () {
		small_site();
		everything_public();
		assert_true( false !== get_transient( 'coyh_model' ) );
		coyh_deactivate();
		assert_same( false, get_transient( 'coyh_model' ) );
	}
);

test(
	'poisto: vain oma välimuisti häviää',
	function () {
		$output = in_new_process(
			'define( "COYH_TEST_WORDPRESS_ONLY", true ); ',
			'register_post_type( "company" ); $id = wp_insert_post( array( "post_type" => "company", "post_title" => "Testi Oy", "post_status" => "publish" ), array( "phone_number" => "1" ) ); add_role( "company", "Yritys", array( "read" => true ) );'
			. 'set_transient( "coyh_model", array( 1 ) ); set_transient( "muu", 1 ); set_site_transient( "coyh_release_" . md5( "CircleOneFI/circleone-yrityshakemisto" ), array( 1 ) ); $before = serialize( array( $GLOBALS["wpt"]["posts"], $GLOBALS["wpt"]["meta"], $GLOBALS["wpt"]["roles"] ) );'
			. 'define( "WP_UNINSTALL_PLUGIN", "circleone-yrityshakemisto/circleone-yrityshakemisto.php" ); require ' . var_export( dirname( __DIR__ ) . '/uninstall.php', true ) . ';'
			. 'echo json_encode( array( $before === serialize( array( $GLOBALS["wpt"]["posts"], $GLOBALS["wpt"]["meta"], $GLOBALS["wpt"]["roles"] ) ), array_keys( $GLOBALS["wpt"]["options"] ) ) );'
		);
		assert_same( '[true,["_transient_muu"]]', $output );
	}
);
