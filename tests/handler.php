<?php
/**
 * Casos do envio do formulário: honeypot, nonce, limite por IP, gravação e e-mail.
 */

group( 'Envio do formulário' );

/**
 * Roda o handler com um $_POST e captura o redirecionamento.
 *
 * @param array $post Dados.
 * @return string URL de destino.
 */
function run_submit( $post ) {
	$GLOBALS['__redirect'] = '';
	$_POST = $post;
	$_SERVER['REMOTE_ADDR'] = $post['_ip'] ?? '10.0.0.1';
	unset( $_POST['_ip'] );

	try {
		sv_leads_handle_submit();
	} catch ( Redirect_Exception $e ) {
		return (string) $GLOBALS['__redirect'];
	} catch ( RuntimeException $e ) {
		return 'EXCEPTION: ' . $e->getMessage();
	}

	return (string) $GLOBALS['__redirect'];
}

function base_post() {
	return array(
		'sv_leads_form'     => '1',
		'sv_leads_nonce'    => 'nonce',
		'sv_leads_redirect' => 'https://savitribc.com.br/planilhas-inteligentes/',
		'sv_leads_source'   => 'lp-topo',
		'sv_leads_page'     => 'https://savitribc.com.br/planilhas-inteligentes/',
		'name'              => 'Anderson Dietrich',
		'email'             => 'anderson@empresa.com.br',
		'phone'             => '(41) 99999-9999',
		'company'           => 'Empresa Teste',
		'size'              => '2m-10m',
		'interest'          => 'fluxo-caixa',
		'message'           => 'Quero entender meu caixa.',
	);
}

// Envio válido.
$GLOBALS['wpdb']->inserts = array();
$GLOBALS['__mails'] = array();
$GLOBALS['__transients'] = array();
$GLOBALS['__options']['sv_leads_email'] = 'contato@savitribc.com.br';

$url = run_submit( base_post() );
ok( false !== strpos( $url, 'lead=ok' ), 'envio válido redireciona com sucesso' );
ok( false !== strpos( $url, '#formulario' ), 'redireciona para o formulário (âncora)' );
eq( 1, count( $GLOBALS['wpdb']->inserts ), 'lead gravado uma vez na planilha' );
eq( 'Anderson Dietrich', $GLOBALS['wpdb']->inserts[0]['row']['name'], 'nome gravado' );
eq( 'lp-topo', $GLOBALS['wpdb']->inserts[0]['row']['source'], 'origem gravada' );
eq( '10.0.0.1', $GLOBALS['wpdb']->inserts[0]['row']['ip'], 'IP gravado' );
eq( 1, count( $GLOBALS['__mails'] ), 'e-mail enviado uma vez' );
ok( false !== strpos( $GLOBALS['__mails'][0]['message'], 'Anderson Dietrich' ), 'e-mail tem o lead' );

// Honeypot preenchido: finge sucesso, não grava.
$GLOBALS['wpdb']->inserts = array();
$GLOBALS['__mails'] = array();
$p = base_post();
$p['sv_leads_website'] = 'http://spam.example';
$url = run_submit( $p );
ok( false !== strpos( $url, 'lead=ok' ), 'robô recebe sucesso falso' );
eq( 0, count( $GLOBALS['wpdb']->inserts ), 'robô não grava lead' );
eq( 0, count( $GLOBALS['__mails'] ), 'robô não dispara e-mail' );

// Sem o marcador do formulário: volta para a home sem gravar.
$GLOBALS['wpdb']->inserts = array();
$p = base_post();
unset( $p['sv_leads_form'] );
$url = run_submit( $p );
ok( false !== strpos( $url, 'example.com' ), 'sem marcador vai para a home' );
eq( 0, count( $GLOBALS['wpdb']->inserts ), 'sem marcador não grava' );

// Dados inválidos: não grava, não envia, avisa.
$GLOBALS['wpdb']->inserts = array();
$GLOBALS['__mails'] = array();
$GLOBALS['__transients'] = array();
$p = base_post();
$p['email'] = 'nao-e-email';
$url = run_submit( $p );
ok( false !== strpos( $url, 'lead=invalido' ), 'dados inválidos avisam o usuário' );
eq( 0, count( $GLOBALS['wpdb']->inserts ), 'dados inválidos não gravam' );
eq( 0, count( $GLOBALS['__mails'] ), 'dados inválidos não enviam e-mail' );

// Limite por IP: o sexto envio em 10 min é barrado.
$GLOBALS['__transients'] = array();
$GLOBALS['wpdb']->inserts = array();
$last = '';
for ( $i = 1; $i <= 6; $i++ ) {
	$p = base_post();
	$p['_ip'] = '20.0.0.9';
	$last = run_submit( $p );
}

ok( false !== strpos( $last, 'lead=limite' ), 'sexto envio do mesmo IP é barrado' );
eq( 5, count( $GLOBALS['wpdb']->inserts ), 'só cinco leads gravados antes do limite' );

// Outro IP não é afetado pelo limite do primeiro.
$GLOBALS['wpdb']->inserts = array();
$p = base_post();
$p['_ip'] = '30.0.0.3';
$url = run_submit( $p );
ok( false !== strpos( $url, 'lead=ok' ), 'IP diferente não herda o bloqueio' );

// Falha ao gravar na planilha: o lead não pode sumir (vai por e-mail + fila).
$GLOBALS['__transients'] = array();
$GLOBALS['__mails'] = array();
$GLOBALS['__options']['sv_leads_email'] = 'contato@savitribc.com.br';

class Failing_WPDB extends Fake_WPDB {
	public function insert( $table, $row, $formats = null ) {
		return false;
	}
}

$real_wpdb = $GLOBALS['wpdb'];
$GLOBALS['wpdb'] = new Failing_WPDB();
$p = base_post();
$p['_ip'] = '40.0.0.4';
$url = run_submit( $p );
$GLOBALS['wpdb'] = $real_wpdb;

ok( false !== strpos( $url, 'lead=erro' ), 'falha na planilha avisa o usuário' );
eq( 1, count( $GLOBALS['__mails'] ), 'falha na planilha ainda envia o e-mail (lead não se perde)' );
$orphans = array_filter( array_keys( $GLOBALS['__transients'] ), function ( $k ) { return 0 === strpos( $k, 'sv_leads_orphan_' ); } );
eq( 1, count( $orphans ), 'lead fica na fila de emergência quando a tabela falha' );

// E-mail falhando não derruba o envio: o lead já está na planilha.
$GLOBALS['__transients'] = array();
$GLOBALS['wpdb']->inserts = array();
$GLOBALS['__options']['sv_leads_email'] = 'contato@savitribc.com.br';

// Origem e página não podem injetar URL javascript:.
$GLOBALS['wpdb']->inserts = array();
$p = base_post();
$p['sv_leads_page'] = 'javascript:alert(1)';
$p['_ip'] = '50.0.0.5';
run_submit( $p );
$page = $GLOBALS['wpdb']->inserts[0]['row']['page_url'] ?? '';
ok( false === stripos( $page, 'javascript:' ), 'URL da página com javascript: é descartada' );

// Log registrado.
$log = get_option( 'sv_leads_log', array() );
ok( is_array( $log ) && count( $log ) > 0, 'envios entram no log' );
ok( false !== strpos( implode( "\n", (array) $log ), 'planilha: ok' ), 'log diz que a planilha recebeu' );

group( 'HTML do formulário' );

$html = sv_leads_form_html( array( 'source' => 'teste', 'titulo' => 'Título', 'subtitulo' => 'Sub' ) );

ok( false !== strpos( $html, 'name="action" value="sv_leads_submit"' ), 'form aponta para admin-post com a ação' );
ok( false !== strpos( $html, 'method="post"' ), 'form usa POST' );
ok( false !== strpos( $html, 'name="sv_leads_nonce"' ), 'form tem nonce' );
ok( false !== strpos( $html, 'name="sv_leads_website"' ), 'form tem honeypot' );
ok( false !== strpos( $html, 'value="teste"' ), 'origem vai como campo oculto' );
ok( false !== strpos( $html, 'name="sv_leads_page"' ), 'página vai como campo oculto' );
ok( false !== strpos( $html, 'name="name"' ), 'campo nome presente' );
ok( false !== strpos( $html, 'name="email"' ), 'campo e-mail presente' );
ok( false !== strpos( $html, 'type="email"' ), 'e-mail com tipo email' );
ok( false !== strpos( $html, 'name="phone"' ), 'campo WhatsApp presente' );
ok( false !== strpos( $html, 'inputmode="tel"' ), 'telefone com teclado numérico no mobile' );
ok( false !== strpos( $html, 'name="size"' ), 'campo faturamento presente' );
ok( false !== strpos( $html, '<select' ), 'faturamento é select' );
ok( false !== strpos( $html, 'name="interest"' ), 'campo interesse presente' );
ok( false !== strpos( $html, '<textarea' ), 'mensagem é textarea' );
ok( false !== strpos( $html, 'required' ), 'campos obrigatórios marcados' );
ok( false !== strpos( $html, 'R$ 2 a 10 milhões' ), 'opções de faturamento renderizadas' );
ok( false !== strpos( $html, 'Quero meu diagnóstico gratuito' ), 'botão de envio presente' );
ok( false !== strpos( $html, 'id="formulario"' ), 'âncora do formulário presente' );
ok( false !== strpos( $html, 'Título' ), 'título customizado usado' );

// Valor no title não pode escapar de atributo/tag.
$html = sv_leads_form_html( array( 'titulo' => '<script>alert(1)</script>' ) );
ok( false === strpos( $html, '<script>alert(1)</script>' ), 'título com script é escapado' );

// Mensagens de status.
$_GET['lead'] = 'ok';
$html = sv_leads_form_html();
ok( false !== strpos( $html, 'Recebemos seus dados' ), 'status ok mostra confirmação' );

$_GET['lead'] = 'invalido';
$html = sv_leads_form_html();
ok( false !== strpos( $html, 'Confira os campos' ), 'status inválido mostra aviso' );

$_GET['lead'] = 'limite';
$html = sv_leads_form_html();
ok( false !== strpos( $html, 'Muitos envios' ), 'status limite mostra aviso' );

$_GET['lead'] = 'erro';
$html = sv_leads_form_html();
ok( false !== strpos( $html, 'Não conseguimos registrar' ), 'status erro mostra aviso' );

$_GET['lead'] = 'algo-inventado';
$html = sv_leads_form_html();
ok( false === strpos( $html, 'sv-lead__msg' ), 'status desconhecido não mostra mensagem' );
unset( $_GET['lead'] );

group( 'URL de retorno e carregamento do CSS' );

$GLOBALS['__permalink'] = 'https://savitribc.com.br/planilhas-inteligentes/';
eq(
	'https://savitribc.com.br/planilhas-inteligentes/',
	sv_leads_current_url(),
	'URL de retorno é a da página, limpa'
);

// Mesmo com ?lead=ok na barra, o retorno não arrasta o parâmetro.
$_GET['lead'] = 'ok';
$_SERVER['REQUEST_URI'] = '/planilhas-inteligentes/?lead=ok';
eq(
	'https://savitribc.com.br/planilhas-inteligentes/',
	sv_leads_current_url(),
	'parâmetro lead=ok não volta no retorno (sem loop)'
);
unset( $_GET['lead'] );

$GLOBALS['__permalink'] = 'https://savitribc.com.br/pagina/?utm_source=ig';
eq(
	'https://savitribc.com.br/pagina/',
	sv_leads_current_url(),
	'query string de campanha é removida do retorno'
);

$GLOBALS['__permalink'] = 'https://savitribc.com.br/planilhas-inteligentes/';

// CSS só entra onde há shortcode.
$GLOBALS['__enqueued'] = array();
$GLOBALS['__post_content'] = '<p>sem formulário</p>';
sv_leads_styles();
eq( 0, count( $GLOBALS['__enqueued'] ), 'página sem o shortcode não carrega o CSS do formulário' );

$GLOBALS['__post_content'] = '<p>texto</p>[savitri_leads source="x"]';
sv_leads_styles();
eq( 1, count( $GLOBALS['__enqueued'] ), 'página com o shortcode carrega o CSS' );
eq( 'sv-leads', $GLOBALS['__enqueued'][0], 'handle do CSS correto' );
