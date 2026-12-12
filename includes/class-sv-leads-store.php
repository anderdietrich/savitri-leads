<?php
/**
 * A "planilha" no WordPress: tabela própria, consultas e exportação.
 *
 * Guardar em tabela própria (e não em posts) é o que faz a tela de leads
 * aguentar milhares de linhas, ordenar, filtrar e exportar sem travar.
 *
 * @package savitri-leads
 */

defined( 'ABSPATH' ) || exit;

/**
 * Armazenamento dos leads.
 */
class SV_Leads_Store {

	/**
	 * Versão do esquema; subir quando a tabela mudar.
	 */
	const DB_VERSION = '2';

	/**
	 * Nome da tabela (sem prefixo).
	 */
	const TABLE = 'sv_leads';

	/**
	 * Nome completo da tabela.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;

		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Cria/atualiza a tabela.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			name varchar(190) NOT NULL DEFAULT '',
			email varchar(190) NOT NULL DEFAULT '',
			phone varchar(40) NOT NULL DEFAULT '',
			company varchar(190) NOT NULL DEFAULT '',
			size varchar(40) NOT NULL DEFAULT '',
			interest varchar(40) NOT NULL DEFAULT '',
			message text NULL,
			source varchar(120) NOT NULL DEFAULT '',
			page_url varchar(255) NOT NULL DEFAULT '',
			ip varchar(64) NOT NULL DEFAULT '',
			agent varchar(255) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'novo',
			notes text NULL,
			extra text NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY email (email),
			KEY status (status)
		) {$collate};";

		dbDelta( $sql );

		update_option( 'sv_leads_db_version', self::DB_VERSION, false );
	}

	/**
	 * Situações possíveis de um lead.
	 *
	 * @return array<string,string>
	 */
	public static function statuses() {
		return array(
			'novo'           => __( 'Novo', 'savitri-leads' ),
			'contatado'      => __( 'Contatado', 'savitri-leads' ),
			'qualificado'    => __( 'Qualificado', 'savitri-leads' ),
			'desqualificado' => __( 'Desqualificado', 'savitri-leads' ),
			'ganho'          => __( 'Ganho', 'savitri-leads' ),
			'perdido'        => __( 'Perdido', 'savitri-leads' ),
		);
	}

	/**
	 * Insere um lead.
	 *
	 * @param array $lead Dados já sanitizados.
	 * @return int|false ID inserido ou false.
	 */
	public static function insert( $lead ) {
		global $wpdb;

		$extra = '';

		if ( ! empty( $lead['extra'] ) ) {
			$extra = wp_json_encode( $lead['extra'] );
		}

		$row = array(
			'created_at' => gmdate( 'Y-m-d H:i:s' ),
			'extra'      => (string) $extra,
			'name'       => (string) ( $lead['name'] ?? '' ),
			'email'      => (string) ( $lead['email'] ?? '' ),
			'phone'      => (string) ( $lead['phone'] ?? '' ),
			'company'    => (string) ( $lead['company'] ?? '' ),
			'size'       => (string) ( $lead['size'] ?? '' ),
			'interest'   => (string) ( $lead['interest'] ?? '' ),
			'message'    => (string) ( $lead['message'] ?? '' ),
			'source'     => (string) ( $lead['source'] ?? '' ),
			'page_url'   => (string) ( $lead['page_url'] ?? '' ),
			'ip'         => (string) ( $lead['ip'] ?? '' ),
			'agent'      => (string) ( $lead['agent'] ?? '' ),
			'status'     => 'novo',
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ok = $wpdb->insert( self::table(), $row, array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ) );

		return $ok ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Monta o WHERE comum à listagem e à exportação.
	 *
	 * @param array $args Filtros: s (busca), status, from, to.
	 * @return array{sql:string,params:array}
	 */
	private static function where( $args ) {
		global $wpdb;

		$clauses = array( '1=1' );
		$params  = array();

		if ( ! empty( $args['s'] ) ) {
			$like      = '%' . $wpdb->esc_like( (string) $args['s'] ) . '%';
			$clauses[] = '(name LIKE %s OR email LIKE %s OR company LIKE %s OR phone LIKE %s)';
			array_push( $params, $like, $like, $like, $like );
		}

		if ( ! empty( $args['status'] ) && isset( self::statuses()[ $args['status'] ] ) ) {
			$clauses[] = 'status = %s';
			$params[]  = (string) $args['status'];
		}

		if ( ! empty( $args['from'] ) ) {
			$clauses[] = 'created_at >= %s';
			$params[]  = (string) $args['from'] . ' 00:00:00';
		}

		if ( ! empty( $args['to'] ) ) {
			$clauses[] = 'created_at <= %s';
			$params[]  = (string) $args['to'] . ' 23:59:59';
		}

		return array(
			'sql'    => implode( ' AND ', $clauses ),
			'params' => $params,
		);
	}

	/**
	 * Busca os leads com paginação.
	 *
	 * @param array $args Filtros + per_page, page, orderby, order.
	 * @return array<int,object>
	 */
	public static function query( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				's'        => '',
				'status'   => '',
				'from'     => '',
				'to'       => '',
				'per_page' => 25,
				'page'     => 1,
				'orderby'  => 'created_at',
				'order'    => 'DESC',
			)
		);

		$allowed = array( 'id', 'created_at', 'name', 'email', 'company', 'status' );
		$orderby = in_array( $args['orderby'], $allowed, true ) ? $args['orderby'] : 'created_at';
		$order   = 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC';
		$limit   = max( 1, min( 200, (int) $args['per_page'] ) );
		$offset  = ( max( 1, (int) $args['page'] ) - 1 ) * $limit;

		$where = self::where( $args );
		$table = self::table();

		$sql = "SELECT * FROM {$table} WHERE {$where['sql']} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$all = array_merge( $where['params'], array( $limit, $offset ) );

		if ( ! $where['params'] ) {
			$sql = "SELECT * FROM {$table} WHERE {$where['sql']} ORDER BY {$orderby} {$order} LIMIT {$limit} OFFSET {$offset}";
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$rows = $wpdb->get_results( $sql );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $all ) );
		}

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Quantos leads batem com o filtro.
	 *
	 * @param array $args Filtros.
	 * @return int
	 */
	public static function count( $args = array() ) {
		global $wpdb;

		$where = self::where( $args );
		$table = self::table();

		if ( ! $where['params'] ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE {$where['sql']}" );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$where['sql']}", $where['params'] ) );
	}

	/**
	 * Todos os leads que batem com o filtro, sem paginação (exportação).
	 *
	 * @param array $args Filtros.
	 * @return array<int,object>
	 */
	public static function all( $args = array() ) {
		global $wpdb;

		$where = self::where( $args );
		$table = self::table();

		if ( ! $where['params'] ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$rows = $wpdb->get_results( "SELECT * FROM {$table} WHERE {$where['sql']} ORDER BY created_at DESC" );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$where['sql']} ORDER BY created_at DESC", $where['params'] ) );
		}

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Um lead pelo ID.
	 *
	 * @param int $id ID.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;

		$table = self::table();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ) );
	}

	/**
	 * Atualiza situação e anotação.
	 *
	 * @param int    $id     ID.
	 * @param string $status Situação.
	 * @param string $notes  Anotação.
	 * @return bool
	 */
	public static function update_status( $id, $status, $notes ) {
		global $wpdb;

		if ( ! isset( self::statuses()[ $status ] ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ok = $wpdb->update(
			self::table(),
			array(
				'status' => $status,
				'notes'  => $notes,
			),
			array( 'id' => (int) $id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return false !== $ok;
	}

	/**
	 * Apaga um lead.
	 *
	 * @param int $id ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/**
	 * Contagem por situação, para os cartões do topo.
	 *
	 * @return array<string,int>
	 */
	public static function counts_by_status() {
		global $wpdb;

		$table = self::table();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT status, COUNT(*) AS total FROM {$table} GROUP BY status" );

		$out = array_fill_keys( array_keys( self::statuses() ), 0 );

		foreach ( (array) $rows as $row ) {
			$out[ (string) $row->status ] = (int) $row->total;
		}

		return $out;
	}

	/**
	 * Data (local do site) em formato legível a partir do valor do banco (UTC).
	 *
	 * @param string $created_at Valor do banco.
	 * @return string
	 */
	public static function local_date( $created_at ) {
		if ( '' === (string) $created_at ) {
			return '';
		}

		$ts = strtotime( $created_at . ' UTC' );

		return $ts ? wp_date( 'd/m/Y H:i', $ts ) : (string) $created_at;
	}
}
