<?php

function wp_rand( $a = 0, $b = 1000 ) { return random_int( (int) $a, (int) $b ); }
function wp_generate_password( $len = 12, $extra = true, $special = true ) { return substr( md5( (string) mt_rand() ), 0, (int) $len ); }

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $c; private $m;
		public function __construct( $c = '', $m = '' ) { $this->c = $c; $this->m = $m; }
		public function get_error_code() { return $this->c; }
		public function get_error_message() { return $this->m; }
	}
}


/* --- stubs exigidos pelo updater/avisos (nenhuma chamada de rede nos testes) --- */
/**
 * --- atualização: a pasta do zip ---
 * Stubs mínimos para exercitar os filtros de instalação sem WordPress.
 */
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $code;
		public $message;
		public function __construct( $code = '', $message = '' ) { $this->code = $code; $this->message = $message; }
		public function get_error_code() { return $this->code; }
		public function get_error_message() { return $this->message; }
	}
}
if ( ! function_exists( 'trailingslashit' ) ) {
	function trailingslashit( $s ) { return rtrim( (string) $s, '/\\' ) . '/'; }
}
if ( ! class_exists( 'SV_Fake_FS' ) ) {
	class SV_Fake_FS {
		public $log = array();
		public $existe = array();
		public function exists( $p ) { return isset( $this->existe[ $p ] ) || file_exists( $p ); }
		public function mkdir( $p ) { $this->log[] = array( 'mkdir', $p ); return true; }
		public function delete( $p, $r = false ) { $this->log[] = array( 'delete', $p ); return true; }
		public function move( $de, $para ) { $this->log[] = array( 'move', $de, $para ); return true; }
	}
}

function wp_remote_get( $url, $args = array() ) {
	return array( 'code' => 404, 'body' => '{}' );
}
function wp_remote_retrieve_body( $r ) { return (string) ( $r['body'] ?? '' ); }
function wp_enqueue_script( $a = '', $b = '', $c = array(), $d = '', $e = false ) { return true; }
function get_current_screen() { return null; }

/**
 * Testes do Savitri Leads, sem WordPress: stubs mínimos + banco falso.
 *
 * Rode com: php tests/run.php
 */

// ---------- stubs mínimos do WordPress ----------

define( 'ABSPATH', __DIR__ . '/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'WEEK_IN_SECONDS', 604800 );
define( 'SV_LEADS_TEST', true );

$GLOBALS['__options'] = array();
$GLOBALS['__transients'] = array();
$GLOBALS['__mails'] = array();

function __( $t, $d = null ) { return $t; }
function esc_html__( $t, $d = null ) { return $t; }
function esc_attr__( $t, $d = null ) { return $t; }
function esc_html_e( $t, $d = null ) { echo esc_html( $t ); }
function esc_attr_e( $t, $d = null ) { echo esc_attr( $t ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
// Como o WordPress: só http, https, ftp, mailto e afins; javascript: é rejeitado.
function esc_url( $t ) {
	$t = trim( (string) $t );

	if ( '' === $t ) {
		return '';
	}

	if ( preg_match( '/^([a-z][a-z0-9+.-]*):/i', $t, $m ) ) {
		$allowed = array( 'http', 'https', 'ftp', 'ftps', 'mailto', 'tel' );

		if ( ! in_array( strtolower( $m[1] ), $allowed, true ) ) {
			return '';
		}
	}

	return $t;
}

function esc_url_raw( $t ) { return esc_url( $t ); }
function esc_textarea( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_js( $t ) { return addslashes( (string) $t ); }
function wp_kses_post( $t ) { return (string) $t; }

function sanitize_text_field( $t ) {
	$t = (string) $t;
	$t = preg_replace( '/[\r\n\t]+/', ' ', $t );
	return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $t ) ) );
}

function sanitize_textarea_field( $t ) {
	$t = wp_strip_all_tags( (string) $t );
	return trim( $t );
}

function wp_strip_all_tags( $t ) {
	return trim( preg_replace( '/<[^>]*>/', '', (string) $t ) );
}

function sanitize_email( $e ) {
	$e = trim( (string) $e );
	return filter_var( $e, FILTER_VALIDATE_EMAIL ) ? strtolower( $e ) : '';
}

function sanitize_key( $k ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) );
}

function is_email( $e ) {
	return (bool) filter_var( (string) $e, FILTER_VALIDATE_EMAIL );
}

function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['__options'] ) ? $GLOBALS['__options'][ $name ] : $default;
}

function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['__options'][ $name ] = $value;
	return true;
}

function get_transient( $k ) {
	return $GLOBALS['__transients'][ $k ] ?? false;
}

function set_transient( $k, $v, $exp = 0 ) {
	$GLOBALS['__transients'][ $k ] = $v;
	return true;
}

function wp_mail( $to, $subject, $message, $headers = array() ) {
	$GLOBALS['__mails'][] = compact( 'to', 'subject', 'message', 'headers' );
	return true;
}

function admin_url( $path = '' ) { return 'https://example.com/wp-admin/' . ltrim( $path, '/' ); }
function home_url( $path = '' ) { return 'https://example.com' . $path; }
function wp_date( $fmt, $ts = null ) { return date( $fmt, $ts ?? time() ); }
function number_format_i18n( $n ) { return number_format( (float) $n ); }
function wp_parse_args( $args, $defaults = array() ) { return array_merge( $defaults, (array) $args ); }
function current_time( $type ) { return gmdate( 'Y-m-d H:i:s' ); }
function wp_unslash( $v ) {
	if ( is_array( $v ) ) {
		return array_map( 'wp_unslash', $v );
	}
	return is_string( $v ) ? stripslashes( $v ) : $v;
}
function absint( $v ) { return abs( (int) $v ); }
define( 'SV_LEADS_CAP', 'sv_leads_access' );
function add_action() {}
function add_shortcode() {}
function shortcode_atts( $pairs, $atts, $tag = '' ) { return array_merge( (array) $pairs, (array) $atts ); }
function add_filter() {}
function register_activation_hook() {}
function register_setting() {}
function add_menu_page() {}
function add_submenu_page() {}
function wp_enqueue_style( $handle = '', $src = '', $deps = array(), $ver = false ) {
	$GLOBALS['__enqueued'][] = $handle;
}
function wp_verify_nonce( $n, $a ) { return true; }
function wp_create_nonce( $a ) { return 'nonce'; }
function check_admin_referer( $a ) { return true; }
function current_user_can( $c ) { return true; }
function get_role( $r ) { return null; }
function is_admin() { return false; }
function wp_die( $m, $code = 0 ) { throw new RuntimeException( (string) $m ); }
class Redirect_Exception extends Exception {}

function wp_safe_redirect( $u ) {
	$GLOBALS['__redirect'] = $u;
	// O handler real faz exit; aqui interrompemos com exceção para o teste seguir.
	throw new Redirect_Exception( (string) $u );
}
/**
 * add_query_arg com as três formas do WordPress:
 * (chave, valor, url), (array, url) e (array).
 */
function add_query_arg( ...$args ) {
	$n = count( $args );

	if ( 3 === $n ) {
		$pairs = array( $args[0] => $args[1] );
		$url   = (string) $args[2];
	} elseif ( 2 === $n && is_array( $args[0] ) ) {
		$pairs = $args[0];
		$url   = (string) $args[1];
	} elseif ( 2 === $n ) {
		$pairs = array( $args[0] => $args[1] );
		$url   = '';
	} else {
		$pairs = (array) $args[0];
		$url   = '';
	}

	$frag = '';
	if ( false !== strpos( $url, '#' ) ) {
		list( $url, $frag ) = explode( '#', $url, 2 );
		$frag = '#' . $frag;
	}

	$pairs = array_filter( $pairs, function ( $v ) { return '' !== $v && null !== $v; } );
	$sep   = strpos( $url, '?' ) === false ? '?' : '&';

	return $url . ( $pairs ? $sep . http_build_query( $pairs ) : '' ) . $frag;
}
function wp_json_encode( $v ) { return json_encode( $v ); }
function nocache_headers() {}
function wp_insert_post() { return 1; }
function get_posts() { return array(); }
function get_post_meta() { return array(); }
function register_post_type() {}
function is_page( $p = '' ) { return false; }
function is_singular( $t = '' ) { return true; }
function get_permalink( $id = 0 ) { return $GLOBALS['__permalink'] ?? 'https://savitribc.com.br/planilhas-inteligentes/'; }
function get_the_ID() { return 42; }
function get_post_field( $f, $id = 0 ) { return $GLOBALS['__post_content'] ?? ''; }
function has_shortcode( $content, $tag ) { return false !== strpos( (string) $content, '[' . $tag ); }
function apply_filters( $tag, $value ) { return $value; }
function get_stylesheet_directory_uri() { return ''; }
function wp_nonce_field( $a = '', $b = '' ) { echo '<input type="hidden" name="' . $b . '" value="nonce">'; }
function wp_remote_post() { return array(); }
function is_wp_error( $t ) { return $t instanceof WP_Error; }
function wp_remote_retrieve_response_code( $r ) { return 200; }
function add_settings_error() {}
function settings_fields( $g ) { echo ''; }
function submit_button( $t = '' ) { echo '<button>' . $t . '</button>'; }
function paginate_links( $a = array() ) { return ''; }
function _n( $s, $p, $n, $d = null ) { return $n > 1 ? $p : $s; }
function get_charset_collate() { return 'DEFAULT CHARSET=utf8mb4'; }
function plugin_dir_path( $f ) { return dirname( $f ) . '/'; }
function plugin_dir_url( $f ) { return 'https://example.com/wp-content/plugins/' . basename( dirname( $f ) ) . '/'; }

/**
 * $wpdb falso: registra SQL e parâmetros e devolve linhas vazias.
 */
class Fake_WPDB {

	public $prefix = 'wp_';
	public $insert_id = 7;
	public $sql = array();
	public $prepare_calls = array();
	public $inserts = array();
	public $updates = array();
	public $deletes = array();

	public function get_charset_collate() {
		return 'DEFAULT CHARSET=utf8mb4';
	}

	public function esc_like( $s ) {
		return addcslashes( (string) $s, '_%\\' );
	}

	public function prepare( $query, ...$args ) {
		if ( 1 === count( $args ) && is_array( $args[0] ) ) {
			$args = $args[0];
		}

		$placeholders = substr_count( (string) $query, '%s' ) + substr_count( (string) $query, '%d' ) + substr_count( (string) $query, '%f' );

		$this->prepare_calls[] = array(
			'query'        => $query,
			'args'         => count( $args ),
			'placeholders' => $placeholders,
		);

		if ( count( $args ) !== $placeholders ) {
			throw new RuntimeException(
				sprintf( 'prepare() com %d argumentos para %d placeholders: %s', count( $args ), $placeholders, $query )
			);
		}

		// Igual ao wpdb real: os valores entram por posição, sem passar por
		// substituição de string (preg_replace interpretaria \\ e $ no valor).
		$query = (string) $query;
		$parts = preg_split( '/(%[sdf])/', $query, -1, PREG_SPLIT_DELIM_CAPTURE );
		$out   = '';
		$i     = 0;

		foreach ( $parts as $part ) {
			if ( ! preg_match( '/^%[sdf]$/', $part ) ) {
				$out .= $part;
				continue;
			}

			$arg = $args[ $i++ ];

			if ( '%s' === $part ) {
				$out .= "'" . addslashes( (string) $arg ) . "'";
			} elseif ( '%d' === $part ) {
				$out .= (string) (int) $arg;
			} else {
				$out .= (string) (float) $arg;
			}
		}

		return $out;
	}

	public $results_queue = array();

	public function get_results( $query ) {
		$this->sql[] = $query;
		if ( $this->results_queue ) {
			return array_shift( $this->results_queue );
		}
		return array();
	}

	public function get_var( $query ) {
		$this->sql[] = $query;
		if ( false !== strpos( $query, 'COUNT(*)' ) ) {
			return 0;
		}
		return null;
	}

	public $row_queue = array();

	public function get_row( $query ) {
		$this->sql[] = $query;

		// Sem fila, devolve null (nenhum lead); com fila, a próxima linha.
		return $this->row_queue ? array_shift( $this->row_queue ) : null;
	}

	public function insert( $table, $row, $formats = null ) {
		$this->inserts[] = array( 'table' => $table, 'row' => $row, 'formats' => $formats );
		return 1;
	}

	public function update( $table, $row, $where, $formats = null, $where_formats = null ) {
		$this->updates[] = compact( 'table', 'row', 'where', 'formats', 'where_formats' );
		return 1;
	}

	public function delete( $table, $where, $formats = null ) {
		$this->deletes[] = compact( 'table', 'where' );
		return 1;
	}
}

$GLOBALS['wpdb'] = new Fake_WPDB();

// ---------- carrega o plugin ----------

require_once __DIR__ . '/../savitri-leads.php';

// ---------- mini framework ----------

$GLOBALS['__pass'] = 0;
$GLOBALS['__fail'] = 0;

function ok( $cond, $label, $detail = '' ) {
	if ( $cond ) {
		$GLOBALS['__pass']++;
		echo "  ok   {$label}\n";
	} else {
		$GLOBALS['__fail']++;
		echo "  FAIL {$label}" . ( '' !== $detail ? " — {$detail}" : '' ) . "\n";
	}
}

function eq( $expected, $actual, $label ) {
	ok(
		$expected === $actual,
		$label,
		'expect ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true )
	);
}

function group( $name ) {
	echo "\n== {$name}\n";
}

$valid = array(
	'name'     => 'Anderson Dietrich',
	'email'    => 'anderson@empresa.com.br',
	'phone'    => '(41) 99999-9999',
	'company'  => 'Empresa Teste',
	'size'     => '2m-10m',
	'interest' => 'fluxo-caixa',
	'message'  => 'Quero entender meu caixa.',
);

require __DIR__ . '/formdef.php';
require __DIR__ . '/fields.php';
require __DIR__ . '/store.php';
require __DIR__ . '/notify.php';
require __DIR__ . '/handler.php';
require __DIR__ . '/admin.php';

group( 'Atualização: pasta do zip' );

// O caso real: o zip publicado veio como "a.zip", com a pasta "savitri-savitri-leads/"
// (ou outra). Sem o filtro, o WordPress instalaria em plugins/<aquela pasta> e
// deixaria a antiga no lugar — foi o que obrigou a desativar e excluir à mão.
$GLOBALS['wp_filesystem'] = new SV_Fake_FS();

$r = sv_leads_source_selection( '/tmp/upgrade/outra-pasta', '/tmp/upgrade/', null, array( 'plugin' => 'savitri-leads/savitri-leads.php' ) );
eq( '/tmp/upgrade/savitri-leads', $r, 'pasta com nome diferente é renomeada para a do plugin' );
ok( in_array( array( 'move', '/tmp/upgrade/outra-pasta/', '/tmp/upgrade/savitri-leads' ), $GLOBALS['wp_filesystem']->log, true ), 'a pasta é movida para o nome certo' );

// Já com o nome certo, nada é tocado.
$GLOBALS['wp_filesystem']->log = array();
$r = sv_leads_source_selection( '/tmp/outro/savitri-leads', '/tmp/outro/', null, array( 'plugin' => 'savitri-leads/savitri-leads.php' ) );
eq( '/tmp/outro/savitri-leads', $r, 'pasta com o nome certo passa intacta' );
eq( 0, count( $GLOBALS['wp_filesystem']->log ), 'e nenhum arquivo é mexido' );

// Instalação de tema ou de pacote sem plugin: não interfere.
eq( '/x/y', sv_leads_source_selection( '/x/y', '/x/', null, array() ), 'sem plugin no contexto, devolve o que veio' );
eq( '/x/y', sv_leads_source_selection( '/x/y', '/x/', null, array( 'plugin' => 'savitri-leads.php' ) ), 'arquivo solto na raiz: não mexe' );

// Depois da instalação, o destino é a pasta do plugin.
$up = new stdClass();
$up->result = array( 'destination' => '/wp-content/plugins/pasta-errada' );
sv_leads_post_install( true, array( 'plugin' => 'savitri-leads/savitri-leads.php', 'destination' => '/wp-content/plugins/pasta-errada' ), $up );
eq( '/wp-content/plugins/savitri-leads', $up->result['destination'], 'depois de instalar, o destino é a pasta do plugin' );
echo "\n----------------------------------------\n";
printf( "PASS: %d   FAIL: %d\n", $GLOBALS['__pass'], $GLOBALS['__fail'] );
exit( $GLOBALS['__fail'] > 0 ? 1 : 0 );
