<?php
/**
 * Casos do e-mail de notificação.
 */

group( 'E-mail de notificação' );

$lead = array_merge(
	$valid,
	array(
		'source'     => 'planilhas-inteligentes-form-topo',
		'page_url'   => 'https://savitribc.com.br/planilhas-inteligentes/',
		'created_at' => '2026-11-26 14:30:00',
	)
);

$parts = sv_leads_email_parts( $lead );

ok( false !== strpos( $parts['subject'], 'Anderson Dietrich' ), 'assunto traz o nome' );
ok( false !== strpos( $parts['subject'], 'Empresa Teste' ), 'assunto traz a empresa' );
ok( false !== strpos( $parts['subject'], 'Novo lead' ), 'assunto identifica lead' );

ok( false !== strpos( $parts['body'], 'anderson@empresa.com.br' ), 'corpo traz o e-mail' );
ok( false !== strpos( $parts['body'], '(41) 99999-9999' ), 'corpo traz o telefone' );
ok( false !== strpos( $parts['body'], 'R$ 2 a 10 milhões' ), 'corpo traduz o faturamento' );
ok( false !== strpos( $parts['body'], 'Fluxo de caixa projetado' ), 'corpo traduz o interesse' );
ok( false !== strpos( $parts['body'], 'Quero entender meu caixa.' ), 'corpo traz a mensagem' );
ok( false !== strpos( $parts['body'], 'planilhas-inteligentes-form-topo' ), 'corpo traz a origem' );
ok( false !== strpos( $parts['body'], 'admin.php?page=sv-leads' ), 'corpo aponta para a planilha' );

$reply = implode( ' ', $parts['headers'] );
ok( false !== strpos( $reply, 'Reply-To: Anderson Dietrich <anderson@empresa.com.br>' ), 'Reply-To aponta para o lead' );
ok( false !== strpos( $reply, 'text/plain; charset=UTF-8' ), 'corpo em texto e UTF-8' );

// Campo vazio não quebra o corpo.
$vazio = sv_leads_email_parts(
	array(
		'name'     => 'X',
		'email'    => 'x@y.com',
		'company'  => 'Y',
		'size'     => '',
		'interest' => '',
		'message'  => '',
		'phone'    => '',
	)
);
ok( false !== strpos( $vazio['body'], '—' ), 'campo vazio aparece como travessão' );
ok( false !== strpos( $vazio['body'], 'X' ), 'lead mínimo ainda gera corpo' );

group( 'Destino do e-mail' );

$GLOBALS['__mails'] = array();
$GLOBALS['__options']['sv_leads_email'] = 'contato@savitribc.com.br';
ok( sv_leads_send_email( $lead ), 'wp_mail aceito' );
eq( 'contato@savitribc.com.br', $GLOBALS['__mails'][0]['to'], 'envia para o e-mail configurado' );
eq( 1, count( $GLOBALS['__mails'] ), 'um e-mail por lead' );

$GLOBALS['__options']['sv_leads_email'] = 'invalido';
eq( 'contato@savitribc.com.br', sv_leads_notify_email(), 'e-mail inválido na config cai no padrão' );

$GLOBALS['__options']['sv_leads_email'] = 'outro@empresa.com';
eq( 'outro@empresa.com', sv_leads_notify_email(), 'e-mail configurado é respeitado' );

eq( 1, count( $GLOBALS['__mails'] ), 'nenhum envio extra fora do submit' );
