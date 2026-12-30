<?php
/**
 * In-memory stand-ins for WordPress, ACF Pro and WP-CLI, so the plugin's own
 * code runs unchanged without installing anything. Only what the plugin
 * calls is here.
 */

declare(strict_types=1);

define( 'ABSPATH', '/' );
define( 'HOUR_IN_SECONDS', 3600 );
defined( 'ACF_PRO' ) || define( 'ACF_PRO', true ); // a child process of test-plugin.php sets false
define( 'WP_CLI', true );

/* ------------------------------------------------------------ test runner */

$GLOBALS['coyh_tests'] = array(
	'passed' => 0,
	'failed' => 0,
);

function test( string $name, callable $body ): void {
	wp_reset_world();
	try {
		$body();
		++$GLOBALS['coyh_tests']['passed'];
		echo "  ok   $name\n";
	} catch ( Throwable $e ) {
		++$GLOBALS['coyh_tests']['failed'];
		echo "  FAIL $name\n       " . $e->getMessage() . "\n       " . basename( $e->getFile() ) . ':' . $e->getLine() . "\n";
	}
}
function assert_same( $expected, $actual, string $what = '' ): void {
	if ( $expected !== $actual ) {
		throw new RuntimeException( ( $what ? "$what: " : '' ) . 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}
function assert_true( $value, string $what = '' ): void {
	assert_same( true, $value, $what );
}
function assert_contains( string $needle, string $haystack, string $what = '' ): void {
	assert_true( str_contains( $haystack, $needle ), ( $what ? "$what: " : '' ) . "\"$needle\" not found" );
}
function assert_lacks( string $needle, string $haystack, string $what = '' ): void {
	assert_true( ! str_contains( $haystack, $needle ), ( $what ? "$what: " : '' ) . "\"$needle\" found" );
}

/* ------------------------------------------------------------ test world */

/** An empty site with no hooks. The plugin's file is loaded but not booted. */
function wp_reset_world(): void {
	$GLOBALS['wpt']           = array(
		'options'    => array(),
		'posts'      => array(),
		'meta'       => array(),
		'next_id'    => 1,
		'filters'    => array(), // hook => priority => [callable, accepted args][]
		'post_types' => array(),
		'roles'      => array(
			'administrator' => array(
				'activate_plugins'     => true,
				'edit_pages'           => true,
				'edit_others_pages'    => true,
				'edit_published_pages' => true,
			),
		),
		'user'       => null,
		'routes'     => array(),
		'blocks'     => array(),
		'acf'        => array(), // group key => group
		'screen'     => null,
		'menu'       => array(),
		'uniqid'     => 0,
	);
	$GLOBALS['wp_meta_boxes'] = array();
}

/** What WordPress does on every request, with the plugin active. */
function site_boots(): void {
	add_action( 'plugins_loaded', 'coyh_boot' );
	do_action( 'plugins_loaded' );
	do_action( 'init' );
	if ( ACF_PRO ) {
		do_action( 'acf/include_fields', 5 ); // phpcs:ignore WordPress.NamingConventions.ValidHookName -- ACF's name
	}
	do_action( 'rest_api_init', new stdClass() );
}

/** The notices an administrator sees. */
function admin_notices(): string {
	$user = $GLOBALS['wpt']['user'];
	log_in( 'administrator' );
	do_action( 'admin_init' );
	ob_start();
	do_action( 'admin_notices' );
	$GLOBALS['wpt']['user'] = $user;
	return (string) ob_get_clean();
}

/* ------------------------------------------------------------ small functions */

function __( $text, $domain = 'default' ) {
	return $text;
}
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false );
}
function esc_attr( $text ) {
	return esc_html( $text );
}
function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}
function esc_attr__( $text, $domain = 'default' ) {
	return esc_html( $text );
}
/** Like WordPress: an address whose scheme is not allowed comes back empty. */
function esc_url( $url, $protocols = null ) {
	$allowed = $protocols ?? array( 'http', 'https', 'mailto', 'tel' );
	if ( preg_match( '/^([a-z][a-z0-9+.-]*):/i', (string) $url, $m ) && ! in_array( strtolower( $m[1] ), $allowed, true ) ) {
		return '';
	}
	return str_replace( array( '&', "'", '"', '<', '>', ' ' ), array( '&#038;', '&#039;', '', '', '', '%20' ), (string) $url );
}
function wp_json_encode( $data, $flags = 0 ) {
	return json_encode( $data, $flags );
}
function admin_url( $path = '' ) {
	return 'http://example.test/wp-admin/' . $path;
}
function plugins_url( $path = '', $plugin = '' ) {
	return 'http://example.test/wp-content/plugins/' . basename( dirname( $plugin ) ) . '/' . $path;
}
function plugin_basename( $file ) {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}
function load_plugin_textdomain( $domain, $deprecated = false, $path = false ) {
	return true;
}
function wp_unique_id( $prefix = '' ) {
	return $prefix . ( ++$GLOBALS['wpt']['uniqid'] );
}
function get_bloginfo( $show = '' ) {
	return 'version' === $show ? ( $GLOBALS['coyh_test_wp_version'] ?? '7.2' ) : 'Testikunta';
}
function is_wp_version_compatible( $required ) {
	return version_compare( get_bloginfo( 'version' ), $required, '>=' );
}
function is_php_version_compatible( $required ) {
	return version_compare( PHP_VERSION, $required, '>=' );
}
function register_activation_hook( $file, $callback ) {
}
function register_deactivation_hook( $file, $callback ) {
}

/* ------------------------------------------------------------ hooks */

function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['wpt']['filters'][ $hook ][ $priority ][] = array( $callback, $args );
	ksort( $GLOBALS['wpt']['filters'][ $hook ] );
	return true;
}
function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	return add_filter( $hook, $callback, $priority, $args );
}
function apply_filters( $hook, $value, ...$args ) {
	foreach ( $GLOBALS['wpt']['filters'][ $hook ] ?? array() as $callbacks ) {
		foreach ( $callbacks as list( $callback, $accepted ) ) {
			$value = $callback( ...array_slice( array( $value, ...$args ), 0, $accepted ) );
		}
	}
	return $value;
}
function do_action( $hook, ...$args ) {
	// Like WordPress: a callback added while the hook runs is run too, at a later priority or the same.
	$done = array();
	do {
		$ran = false;
		foreach ( $GLOBALS['wpt']['filters'][ $hook ] ?? array() as $priority => $callbacks ) {
			foreach ( $callbacks as $i => list( $callback, $accepted ) ) {
				if ( ! isset( $done[ "$priority:$i" ] ) ) {
					$done[ "$priority:$i" ] = true;
					$ran                    = true;
					$callback( ...array_slice( $args, 0, $accepted ) );
				}
			}
		}
	} while ( $ran );
}

/* ------------------------------------------------------------ options */

function get_option( $key, $default_value = false ) {
	return $GLOBALS['wpt']['options'][ $key ] ?? $default_value;
}
function get_transient( $key ) {
	return get_option( '_transient_' . $key );
}
function set_transient( $key, $value, $ttl = 0 ) {
	$GLOBALS['wpt']['options'][ '_transient_' . $key ] = unserialize( serialize( $value ) );
	return true;
}
function delete_transient( $key ) {
	unset( $GLOBALS['wpt']['options'][ '_transient_' . $key ] );
	return true;
}
function get_site_transient( $key ) {
	return get_option( '_site_transient_' . $key );
}
function set_site_transient( $key, $value, $ttl = 0 ) {
	$GLOBALS['wpt']['options'][ '_site_transient_' . $key ] = $value;
	return true;
}
function delete_site_transient( $key ) {
	unset( $GLOBALS['wpt']['options'][ '_site_transient_' . $key ] );
	return true;
}

/* ------------------------------------------------------------ users and roles */

final class WP_User {
	public function __construct( public int $ID = 0, public array $roles = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- WordPress's name
	}
}
final class WP_Role {
	public function __construct( public string $name, public array $capabilities ) {
	}
}
function get_role( $role ) {
	return isset( $GLOBALS['wpt']['roles'][ $role ] ) ? new WP_Role( $role, $GLOBALS['wpt']['roles'][ $role ] ) : null;
}
function add_role( $role, $name, $capabilities = array() ) {
	if ( isset( $GLOBALS['wpt']['roles'][ $role ] ) ) {
		return null;
	}
	$GLOBALS['wpt']['roles'][ $role ] = $capabilities;
	return get_role( $role );
}
function log_in( string $role, int $id = 1 ): WP_User {
	$GLOBALS['wpt']['user'] = new WP_User( $id, array( $role ) );
	return $GLOBALS['wpt']['user'];
}
function wp_get_current_user() {
	return $GLOBALS['wpt']['user'] ?? new WP_User();
}
/** Primitive capabilities, and edit_post for the page capabilities of a company. */
function current_user_can( $capability, ...$args ) {
	$caps = array();
	foreach ( wp_get_current_user()->roles as $role ) {
		$caps += array_filter( $GLOBALS['wpt']['roles'][ $role ] ?? array() );
	}
	$needed = array( $capability );
	if ( 'edit_post' === $capability ) {
		$post   = get_post( $args[0] );
		$needed = array( 'edit_pages' );
		if ( 'publish' === $post->post_status ) {
			$needed[] = 'edit_published_pages';
		}
		if ( $post->post_author !== wp_get_current_user()->ID ) {
			$needed[] = 'edit_others_pages';
		}
	}
	return ! array_diff( $needed, array_keys( $caps ) );
}

function wpautop( $text ) {
	return '' === trim( $text ) ? '' : '<p>' . trim( $text ) . "</p>\n";
}
function wp_kses_post( $text ) {
	return strip_tags( $text, array( 'p', 'a', 'strong', 'em', 'br' ) );
}
function strip_shortcodes( $text ) {
	return str_replace( '[lyhytkoodi]', '', $text );
}

/* ------------------------------------------------------------ posts */

final class WP_Post {
	public int $ID               = 0; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- WordPress's name
	public string $post_type     = 'post';
	public string $post_status   = 'draft';
	public string $post_password = '';
	public string $post_title    = '';
	public string $post_content  = '';
	public int $post_author      = 0;
	public int $menu_order       = 0;
}
final class WP_Post_Type {
	public function __construct( public string $name, public array $args ) {
	}
}
function register_post_type( $post_type, $args = array() ) {
	$GLOBALS['wpt']['post_types'][ $post_type ] = new WP_Post_Type( $post_type, $args );
	return $GLOBALS['wpt']['post_types'][ $post_type ];
}
function post_type_exists( $post_type ) {
	return isset( $GLOBALS['wpt']['post_types'][ $post_type ] );
}
function get_post_type_object( $post_type ) {
	return $GLOBALS['wpt']['post_types'][ $post_type ] ?? null;
}
function get_post( $post = null ) {
	return $post instanceof WP_Post ? $post : ( $GLOBALS['wpt']['posts'][ (int) $post ] ?? null );
}
/** Saves, then fires save_post, as an editor's save does: ACF writes $fields there at priority 10. */
function wp_insert_post( array $args, array $fields = array() ): int {
	$id   = (int) ( $args['ID'] ?? 0 ) ?: $GLOBALS['wpt']['next_id']++;
	$post = $GLOBALS['wpt']['posts'][ $id ] ?? new WP_Post();
	foreach ( array( 'ID' => $id ) + $args as $key => $value ) {
		$post->$key = $value;
	}
	$GLOBALS['wpt']['posts'][ $id ] = $post;

	$acf = static function () use ( $id, $fields ): void {
		foreach ( $fields as $name => $value ) {
			update_field( $name, $value, $id );
		}
	};
	add_action( 'save_post', $acf, 10, 0 );
	do_action( 'save_post', $id, $post, true );
	$GLOBALS['wpt']['filters']['save_post'][10] = array_filter( $GLOBALS['wpt']['filters']['save_post'][10], static fn( $entry ) => $entry[0] !== $acf );
	return $id;
}
function wp_delete_post( $id, $force = false ) {
	$post = get_post( $id );
	unset( $GLOBALS['wpt']['posts'][ $id ], $GLOBALS['wpt']['meta'][ $id ] );
	do_action( 'deleted_post', $id, $post );
	return $post;
}
function wp_count_posts( $type = 'post' ) {
	$counts = array(
		'publish' => 0,
		'draft'   => 0,
		'private' => 0,
		'trash'   => 0,
	);
	foreach ( $GLOBALS['wpt']['posts'] as $post ) {
		if ( $post->post_type === $type ) {
			$counts[ $post->post_status ] = ( $counts[ $post->post_status ] ?? 0 ) + 1;
		}
	}
	return (object) $counts;
}
function get_posts( $args = array() ) {
	$found = array_filter( $GLOBALS['wpt']['posts'], static fn( $post ) => $post->post_type === $args['post_type'] && $post->post_status === $args['post_status'] && ( ! isset( $args['has_password'] ) || $args['has_password'] === ( '' !== $post->post_password ) ) );
	$by    = 'ID' === $args['orderby'] ? 'ID' : 'post_title';
	usort( $found, static fn( $a, $b ) => $a->$by <=> $b->$by );
	return $found;
}

/* ------------------------------------------------------------ $wpdb */

final class Wpt_Wpdb {
	public string $posts = 'wp_posts';
	public function esc_like( $text ) {
		return addcslashes( $text, '_%\\' );
	}
	public function prepare( $query, ...$args ) {
		return vsprintf( str_replace( '%s', "'%s'", $query ), $args );
	}
	public function get_results( $sql ) {
		if ( ! preg_match( "/^SELECT ID, post_type, post_content FROM wp_posts WHERE post_content LIKE '%(.*?)%' /", $sql, $m ) ) {
			throw new RuntimeException( 'Unexpected SQL in test: ' . $sql );
		}
		return array_filter( $GLOBALS['wpt']['posts'], static fn( $post ) => str_contains( $post->post_content, stripslashes( $m[1] ) ) && ! in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) && 'revision' !== $post->post_type );
	}
}
$GLOBALS['wpdb'] = new Wpt_Wpdb();

/* ------------------------------------------------------------ ACF */

if ( ACF_PRO ) {
	function acf_add_local_field_group( $group ) {
		$GLOBALS['wpt']['acf'][ $group['key'] ] = $group;
		return true;
	}
	/** Field definitions of a post, by name. */
	function wpt_acf_fields( int $post_id ): array {
		$fields = array();
		foreach ( $GLOBALS['wpt']['acf'] as $group ) {
			if ( $group['location'][0][0]['value'] === get_post( $post_id )->post_type ) {
				$fields += array_column( $group['fields'], null, 'name' );
			}
		}
		return $fields;
	}
	function update_field( $name, $value, $post_id ) {
		$GLOBALS['wpt']['meta'][ $post_id ][ $name ] = is_int( $value ) ? (string) $value : $value;
	}
	/** Like ACF: only stored fields, formatted, and false when there are none. */
	function get_fields( $post_id = false ) {
		$out = array();
		foreach ( array_intersect_key( $GLOBALS['wpt']['meta'][ $post_id ] ?? array(), wpt_acf_fields( $post_id ) ) as $name => $value ) {
			$field        = wpt_acf_fields( $post_id )[ $name ];
			$out[ $name ] = match ( $field['type'] ) {
				'select'     => $field['choices'][ $value ] ?? $value,
				'wysiwyg'    => '' === $value ? '' : '<p>' . str_replace( '[lyhytkoodi]', 'AJETTU', $value ) . "</p>\n", // ACF runs shortcodes
				'google_map' => $value ?: false,
				default      => $value,
			};
		}
		return $out ?: false;
	}
	function get_field( $name, $post_id = false, $format_value = true ) {
		$values = $format_value ? get_fields( $post_id ) : ( $GLOBALS['wpt']['meta'][ $post_id ] ?? array() );
		return $values[ $name ] ?? null;
	}
}

/* ------------------------------------------------------------ REST */

final class WP_REST_Request implements ArrayAccess {
	public function __construct( private array $params ) {
	}
	public function offsetExists( mixed $key ): bool {
		return isset( $this->params[ $key ] );
	}
	public function offsetGet( mixed $key ): mixed {
		return $this->params[ $key ] ?? null;
	}
	public function offsetSet( mixed $key, mixed $value ): void {
		$this->params[ $key ] = $value;
	}
	public function offsetUnset( mixed $key ): void {
		unset( $this->params[ $key ] );
	}
}
final class WP_REST_Response {
	public function __construct( private mixed $data ) {
	}
	public function get_data() {
		return $this->data;
	}
	public function set_data( $data ) {
		$this->data = $data;
	}
}
function __return_true() {
	return true;
}
function register_rest_route( $route_namespace, $route, $args = array() ) {
	$GLOBALS['wpt']['routes'][ '/' . $route_namespace . $route ] = $args;
	return true;
}
/** An anonymous or logged-in GET, as decoded JSON. null when there is no such route. */
function rest_get( string $route ): mixed {
	$args = $GLOBALS['wpt']['routes'][ $route ] ?? null;
	if ( null === $args ) {
		return null;
	}
	assert_same( 'GET', $args['methods'] );
	assert_true( $args['permission_callback']() );
	return json_decode( json_encode( $args['callback']( new WP_REST_Request( array() ) ) ), true );
}

/* ------------------------------------------------------------ blocks and assets */

function wp_register_style( ...$args ) {
	return true;
}
function wp_register_script( ...$args ) {
	return true;
}
function wp_add_inline_script( ...$args ) {
	return true;
}
function wp_set_script_translations( ...$args ) {
	return true;
}
/** A name, or a folder with block.json. */
function register_block_type( $block_type, $args = array() ) {
	if ( is_dir( $block_type ) ) {
		$json                 = json_decode( (string) file_get_contents( $block_type . '/block.json' ), true );
		$args['attributes'] ??= $json['attributes'];
		$block_type           = $json['name'];
	}
	$GLOBALS['wpt']['blocks'][ $block_type ] = $args;
	return true;
}
function get_block_wrapper_attributes( $extra = array() ) {
	$extra['class'] = trim( 'wp-block-' . str_replace( '/', '-', $GLOBALS['wpt']['rendering'] ) . ' ' . ( $extra['class'] ?? '' ) );
	$out            = array();
	foreach ( $extra as $name => $value ) {
		$out[] = $name . '="' . esc_attr( $value ) . '"';
	}
	return implode( ' ', $out );
}
/** The block as a visitor gets it, '' when it is not registered. */
function render_block( string $name, array $attributes = array() ): string {
	$block = $GLOBALS['wpt']['blocks'][ $name ] ?? null;
	if ( null === $block ) {
		return '';
	}
	$GLOBALS['wpt']['rendering'] = $name;
	$defaults                    = array_map( static fn( $attribute ) => $attribute['default'], $block['attributes'] ?? array() );
	return $block['render_callback']( $attributes + $defaults, '', null );
}

/* ------------------------------------------------------------ admin */

function get_current_screen() {
	return $GLOBALS['wpt']['screen'];
}
function remove_menu_page( $slug ) {
	$GLOBALS['wpt']['menu'] = array_values( array_diff( $GLOBALS['wpt']['menu'], array( $slug ) ) );
}
function remove_submenu_page( $menu, $slug ) {
}

/* ------------------------------------------------------------ updater */

final class WP_Error {
	public function __construct( private string $code = '', private string $message = '' ) {
	}
	public function get_error_code(): string {
		return $this->code;
	}
}
function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}
function get_file_data( $file, $headers ) {
	return array( 'tested' => '' );
}
$GLOBALS['coyh_test_http'] = array(); // address => ['code' => int, 'body' => string]
function wp_remote_get( $url, $args = array() ) {
	return $GLOBALS['coyh_test_http'][ $url ] ?? new WP_Error( 'http_request_failed' );
}
function wp_remote_retrieve_response_code( $response ) {
	return $response['code'];
}
function wp_remote_retrieve_body( $response ) {
	return $response['body'];
}
function download_url( $url, $timeout = 300 ) {
	$response = wp_remote_get( $url );
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$file = (string) tempnam( sys_get_temp_dir(), 'coyh' );
	file_put_contents( $file, $response['body'] );
	return $file;
}
function wp_delete_file( $file ) {
	unlink( $file );
}

/* ------------------------------------------------------------ WP-CLI */

final class WP_CLI {
	public static array $out      = array();
	public static array $commands = array();
	public static function add_command( $name, $handler ) {
		self::$commands[ $name ] = $handler;
	}
	public static function log( $message ) {
		self::$out[] = (string) $message;
	}
}
/** What wp yrityshakemisto check printed. */
function check_output(): string {
	WP_CLI::$out = array();
	( new ( WP_CLI::$commands['yrityshakemisto'] )() )->check();
	return implode( "\n", WP_CLI::$out );
}

wp_reset_world();
if ( ! defined( 'COYH_TEST_WORDPRESS_ONLY' ) ) {
	require dirname( __DIR__ ) . '/circleone-yrityshakemisto.php';
}
