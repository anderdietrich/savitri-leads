<?php
/**
 * Recebimento do formulário (admin-post, sem depender de AJAX).
 *
 * @package savitri-leads
 */

defined( 'ABSPATH' ) || exit;

/**
 * Processa o envio do formulário.
 *
 * @return void
 */
function sv_leads_handle_submit() {
	$form = isset( $_POST['sv_leads_form'] ) ? sanitize_text_field( wp_unslash( $_POST['sv_leads_form'] ) ) : '';

	if ( '1' !== $form ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}

	$back = isset( $_POST['sv_leads_redirect'] ) ? esc_url_raw( wp_unslash( $_POST['sv_leads_redirect'] ) ) : home_url( '/' );

	if ( '' === $back ) {
		$back = home_url( '/' );
	}

	// Honeypot: campo invisível que só robô preenche. Finge sucesso e não grava nada.
	if ( ! empty( $_POST['sv_leads_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'lead', 'ok', $back ) . '#formulario' );
		exit;
	}

	$nonce = isset( $_POST['sv_leads_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['sv_leads_nonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'sv_leads_submit' ) ) {
		wp_safe_redirect( add_query_arg( 'lead', 'erro', $back ) . '#formulario' );
		exit;
	}

	// Freio simples: no máximo 5 envios por IP a cada 10 minutos.
	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$rl_key = 'sv_leads_rl_' . md5( $ip );

	if ( (int) get_transient( $rl_key ) >= 5 ) {
		wp_safe_redirect( add_query_arg( 'lead', 'limite', $back ) . '#formulario' );
		exit;
	}

	set_transient( $rl_key, (int) get_transient( $rl_key ) + 1, 10 * MINUTE_IN_SECONDS );

	$clean = sv_leads_clean( wp_unslash( $_POST ) );

	if ( $clean['errors'] ) {
		wp_safe_redirect( add_query_arg( 'lead', 'invalido', $back ) . '#formulario' );
		exit;
	}

	$data = $clean['data'];

	// Os campos que não são coluna da tabela viajam em `extra` (JSON).
	$partes = sv_leads_split_lead( $data );

	$lead = array_merge(
		$partes['colunas'],
		array(
			'extra'    => $partes['extra'],
			'source'   => isset( $_POST['sv_leads_source'] ) ? sanitize_text_field( wp_unslash( $_POST['sv_leads_source'] ) ) : '',
			'page_url' => isset( $_POST['sv_leads_page'] ) ? esc_url_raw( wp_unslash( $_POST['sv_leads_page'] ) ) : '',
			'ip'       => $ip,
			'agent'    => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 250 ) : '',
		)
	);

	// A planilha do WordPress é o destino principal: se ela funcionar, o lead está salvo.
	$stored = SV_Leads_Store::insert( $lead );

	if ( false === $stored ) {
		// Último recurso: sem tabela gravável, não deixa o lead sumir.
		set_transient( 'sv_leads_orphan_' . md5( (string) ( $lead['email'] ?? '' ) . microtime() ), $lead, WEEK_IN_SECONDS );
		sv_leads_send_email( $lead );
		sv_leads_log( sprintf( 'lead %s <%s> · FALHA ao gravar na planilha · e-mail enviado', (string) ( $lead['name'] ?? '' ), (string) ( $lead['email'] ?? '' ) ) );

		wp_safe_redirect( add_query_arg( 'lead', 'erro', $back ) . '#formulario' );
		exit;
	}

	$email_ok = sv_leads_send_email( array_merge( $lead, array( 'created_at' => gmdate( 'Y-m-d H:i:s' ) ) ) );

	sv_leads_log(
		sprintf(
			'lead #%d %s <%s> · planilha: ok · e-mail: %s',
			$stored,
			(string) ( $lead['name'] ?? '' ),
			(string) ( $lead['email'] ?? '' ),
			$email_ok ? 'ok' : 'falhou'
		)
	);

	// O lead está salvo na planilha, então o envio deu certo mesmo se o e-mail falhar.
	wp_safe_redirect( add_query_arg( 'lead', 'ok', $back ) . '#formulario' );
	exit;
}
add_action( 'admin_post_nopriv_sv_leads_submit', 'sv_leads_handle_submit' );
add_action( 'admin_post_sv_leads_submit', 'sv_leads_handle_submit' );

/**
 * Registra uma linha de log do formulário.
 *
 * @param string $message Mensagem.
 * @return void
 */
function sv_leads_log( $message ) {
	$log = get_option( 'sv_leads_log', array() );

	if ( ! is_array( $log ) ) {
		$log = array();
	}

	array_unshift( $log, gmdate( 'Y-m-d H:i:s' ) . ' · ' . $message );

	update_option( 'sv_leads_log', array_slice( $log, 0, 100 ), false );
}
