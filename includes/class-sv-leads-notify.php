<?php
/**
 * E-mail de notificação de cada lead.
 *
 * @package savitri-leads
 */

defined( 'ABSPATH' ) || exit;

/**
 * Assunto e corpo do e-mail.
 *
 * @param array $lead Lead sanitizado.
 * @return array{subject:string,body:string,headers:array<int,string>}
 */
function sv_leads_email_parts( $lead ) {
	$subject = sprintf(
		/* translators: 1: nome, 2: empresa */
		__( '[Savitri] Novo lead no site — %1$s (%2$s)', 'savitri-leads' ),
		(string) $lead['name'],
		(string) $lead['company']
	);

	$lines = array();

	foreach ( sv_leads_fields() as $key => $field ) {
		$value = (string) ( $lead[ $key ] ?? '' );

		if ( 'size' === $key || 'interest' === $key ) {
			$value = sv_leads_option_label( $key, $value );
		}

		$lines[] = $field['label'] . ': ' . ( '' !== $value ? $value : '—' );
	}

	$lines[] = '';
	$lines[] = 'Origem: ' . (string) ( $lead['source'] ?? '' );

	if ( ! empty( $lead['page_url'] ) ) {
		$lines[] = 'Página: ' . (string) $lead['page_url'];
	}

	$lines[] = 'Recebido em: ' . SV_Leads_Store::local_date( (string) ( $lead['created_at'] ?? '' ) );
	$lines[] = '';
	$lines[] = 'Ver na planilha do WordPress: ' . admin_url( 'admin.php?page=sv-leads' );

	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . (string) $lead['name'] . ' <' . (string) $lead['email'] . '>',
	);

	return array(
		'subject' => $subject,
		'body'    => implode( "\n", $lines ),
		'headers' => $headers,
	);
}

/**
 * Envia o e-mail de notificação.
 *
 * O site usa o Resend, que substitui o wp_mail() — então isto sai pela API dele.
 *
 * @param array $lead Lead sanitizado.
 * @return bool
 */
function sv_leads_send_email( $lead ) {
	$parts = sv_leads_email_parts( $lead );

	return (bool) wp_mail( sv_leads_notify_email(), $parts['subject'], $parts['body'], $parts['headers'] );
}
