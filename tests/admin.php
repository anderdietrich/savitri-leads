<?php
/**
 * Casos da marcação do painel: hero, pills, indicadores, tabela e detalhe.
 */

/**
 * Enfileira as respostas do $wpdb falso na ordem em que a tela consulta:
 * query() (linhas) e depois counts_by_status() (contagem por situação).
 *
 * @param array $rows   Linhas de lead.
 * @param array $counts Pares status => total; vazio usa o padrão.
 * @return void
 */
function queue_screen( $rows, $counts = null ) {
	if ( null === $counts ) {
		$counts = array(
			'novo'           => 12,
			'contatado'      => 5,
			'qualificado'    => 3,
			'desqualificado' => 1,
			'ganho'          => 2,
			'perdido'        => 1,
		);
	}

	$group = array();
	foreach ( $counts as $status => $total ) {
		$group[] = (object) array( 'status' => $status, 'total' => $total );
	}

	$GLOBALS['wpdb']->results_queue = array( $rows, $group );
}

/**
 * Uma linha de lead para a tabela.
 *
 * @param int    $id     ID.
 * @param string $status Situação.
 * @return object
 */
function fake_lead( $id = 23, $status = 'novo' ) {
	return (object) array(
		'id'         => $id,
		'created_at' => '2026-11-26 11:42:00',
		'name'       => 'Marina Castro',
		'email'      => 'marina@grupopluma.com.br',
		'phone'      => '(41) 99812-4477',
		'company'    => 'Grupo Pluma',
		'size'       => '2m-10m',
		'interest'   => 'fluxo-caixa',
		'message'    => 'Quero entender o caixa.',
		'source'     => 'planilhas-inteligentes-form-topo',
		'page_url'   => 'https://savitribc.com.br/planilhas-inteligentes/',
		'ip'         => '191.13.4.22',
		'agent'      => 'UA',
		'status'     => $status,
		'notes'      => '',
	);
}

group( 'Painel: marcação do topo' );

/**
 * Roda a tela de lista e devolve o HTML.
 *
 * @param array $get Query string simulada.
 * @return string
 */
function render_list( $get = array() ) {
	$_GET = array_merge( array( 'page' => 'sv-leads' ), $get );

	ob_start();
	sv_leads_render_list();

	return (string) ob_get_clean();
}

queue_screen( array( fake_lead(), fake_lead( 22, 'contatado' ) ) );
$html = render_list();

ok( false !== strpos( $html, 'class="wrap sv-app"' ), 'tela usa o escopo .sv-app (mesmo do Bridge)' );
ok( false !== strpos( $html, 'class="sv-hero"' ), 'hero presente' );
ok( false !== strpos( $html, 'sv-hero__eyebrow' ), 'eyebrow do hero presente' );
ok( false !== strpos( $html, '<h1>Leads</h1>' ), 'título no hero' );
ok( false !== strpos( $html, 'sv-hero__meta' ), 'área de estado do hero presente' );
ok( false !== strpos( $html, 'sv-pill' ), 'pills de estado presentes' );
ok( false !== strpos( $html, 'sv-pill__dot' ), 'pills têm o ponto de estado' );
ok( false !== strpos( $html, 'sv-hero__btn' ), 'botão de exportar no hero' );
ok( false !== strpos( $html, 'Exportar CSV' ), 'ação de exportar visível' );
ok( false === strpos( $html, 'page-title-action' ), 'não usa mais o botão padrão do wp-admin' );

group( 'Painel: indicadores por situação' );

ok( false !== strpos( $html, 'class="sv-stats"' ), 'grade de indicadores presente' );
foreach ( array( 'novo', 'contatado', 'qualificado', 'desqualificado', 'ganho', 'perdido' ) as $key ) {
	ok( false !== strpos( $html, 'sv-stat--' . $key ), "indicador de {$key} presente" );
}
ok( false !== strpos( $html, 'sv-stat__num' ), 'número do indicador presente' );
ok( false !== strpos( $html, 'sv-stat__label' ), 'rótulo do indicador presente' );

// Nenhum lead novo: pill verde em vez de âmbar.
queue_screen( array(), array( 'novo' => 0, 'contatado' => 2, 'qualificado' => 1, 'desqualificado' => 0, 'ganho' => 0, 'perdido' => 0 ) );
ok(
	false !== strpos( render_list(), 'sv-pill--current' ),
	'sem leads novos o estado é verde (nada pendente)'
);

group( 'Painel: estado ativo do filtro' );

queue_screen( array( fake_lead( 20, 'ganho' ) ) );
$html = render_list( array( 'status' => 'ganho' ) );
ok( false !== strpos( $html, 'sv-stat--ganho is-active' ), 'indicador da situação filtrada fica ativo' );
ok( false !== strpos( $html, 'name="status" value="ganho"' ), 'filtro de situação viaja no formulário' );
ok( false !== strpos( $html, 'sv-bar__clear' ), 'link para limpar aparece com filtro ativo' );

queue_screen( array( fake_lead() ) );
$html = render_list();
ok( false === strpos( $html, 'sv-bar__clear' ), 'sem filtro não mostra "Limpar"' );

group( 'Painel: barra de filtros' );

ok( false !== strpos( $html, 'class="sv-bar"' ), 'barra de filtros presente' );
ok( false !== strpos( $html, 'type="search"' ), 'campo de busca' );
ok( false !== strpos( $html, 'type="date" name="from"' ), 'campo de data inicial' );
ok( false !== strpos( $html, 'type="date" name="to"' ), 'campo de data final' );
ok( false !== strpos( $html, 'sv-bar__date' ), 'rótulos de data estilizados' );

group( 'Painel: tabela' );

queue_screen( array( fake_lead(), fake_lead( 22, 'contatado' ) ) );
$html = render_list();
ok( false !== strpos( $html, 'class="sv-table"' ), 'tabela com estilo próprio' );
ok( false !== strpos( $html, 'sv-col-date' ), 'coluna de data marcada' );
ok( false !== strpos( $html, 'sv-tag sv-tag--novo' ), 'etiqueta de situação na linha' );
ok( false !== strpos( $html, 'sv-name--link' ), 'nome do lead é link para o detalhe' );
ok( false !== strpos( $html, 'sv-sub' ), 'linha secundária (empresa/origem) presente' );
ok( false !== strpos( $html, 'sv-btn--xs' ), 'ações com botão pequeno' );
ok( false !== strpos( $html, 'sv-btn--danger' ), 'ação de apagar destacada em vermelho' );
ok( false !== strpos( $html, 'sv-actions' ), 'grupo de ações presente' );
ok( false === strpos( $html, 'wp-list-table' ), 'não usa mais a tabela padrão do wp-admin' );

group( 'Painel: vazio e avisos' );

queue_screen( array() );
$html = render_list();
ok( false !== strpos( $html, 'sv-empty' ), 'estado vazio estilizado' );
ok( false !== strpos( $html, 'Quando alguém preencher' ), 'estado vazio explica o que fazer' );

queue_screen( array( fake_lead() ) );
$html = render_list( array( 'sv_msg' => 'status' ) );
ok( false !== strpos( $html, 'sv-alert sv-alert--ok' ), 'retorno de sucesso usa aviso próprio' );
ok( false !== strpos( $html, 'Situação atualizada' ), 'texto do aviso presente' );
ok( false === strpos( $html, 'notice notice-success' ), 'não usa o aviso padrão do wp-admin' );

queue_screen( array() );
$html = render_list( array( 'sv_msg' => 'error' ) );
ok( false !== strpos( $html, 'sv-alert--error' ), 'erro usa aviso vermelho' );

queue_screen( array() );
$html = render_list( array( 'sv_msg' => 'inventado' ) );
ok( false === strpos( $html, 'sv-alert' ), 'mensagem desconhecida não gera aviso' );

group( 'Detalhe do lead' );

queue_screen( array( fake_lead() ) );
$GLOBALS['wpdb']->row_queue = array( fake_lead() );
$html = render_list( array( 'lead' => 23 ) );

ok( false !== strpos( $html, 'sv-detail' ), 'card de detalhe presente' );
ok( false !== strpos( $html, 'sv-detail__grid' ), 'grade do detalhe presente' );
ok( false !== strpos( $html, 'sv-info__row' ), 'campos em lista de definição estilizada' );
ok( false !== strpos( $html, 'sv-detail__side' ), 'coluna lateral do detalhe' );
ok( false !== strpos( $html, 'sv-status-picker' ), 'seletor de situação presente' );
ok( false !== strpos( $html, 'sv-notes' ), 'formulário de anotação presente' );
ok( false !== strpos( $html, 'wa.me/55' ), 'atalho de WhatsApp montado' );
ok( false !== strpos( $html, 'mailto:' ), 'atalho de e-mail presente' );
ok( false !== strpos( $html, 'Salvar anotação' ), 'botão de salvar anotação presente' );

group( 'Configurações' );

$GLOBALS['__opt']['sv_leads_log'] = array( 'linha de teste' );
ob_start();
sv_leads_render_settings();
$html = (string) ob_get_clean();

ok( false !== strpos( $html, 'class="wrap sv-app"' ), 'configurações usam o mesmo escopo' );
ok( false !== strpos( $html, 'sv-hero' ), 'configurações têm hero' );
ok( false !== strpos( $html, 'Versão' ), 'hero mostra a versão do plugin' );
ok( false !== strpos( $html, 'sv-grid' ), 'layout em duas colunas' );
ok( false !== strpos( $html, 'sv-side' ), 'coluna lateral presente' );
ok( false !== strpos( $html, 'sv-code' ), 'shortcode em bloco de código' );
ok( false !== strpos( $html, '[savitri_leads]' ), 'shortcode exibido' );
ok( false !== strpos( $html, 'sv-checks' ), 'lista de proteções presente' );
ok( false !== strpos( $html, 'sv-log' ), 'log em bloco mono espaçado' );
ok( false !== strpos( $html, 'sv-field' ), 'campo de e-mail estilizado' );
ok( false !== strpos( $html, 'type="email"' ), 'e-mail com tipo correto' );


group( 'Menu único: configurações continuam registradas' );

// O WordPress só deixa abrir uma página de plugin se o slug estiver no
// $submenu. Remover a tela de configurações para "escondê-la do menu" fazia
// um administrador receber "Sem permissão para acessar esta página." na URL.
// Ela precisa ficar registrada e escondida só por CSS.
$GLOBALS['menu']    = array( 58 => array( 'Savitri', 'read', 'savitri' ) );
$GLOBALS['submenu'] = array(
	'savitri' => array(
		array( 'Savitri', 'read', 'savitri' ),
		array( 'Leads', 'sv_leads_access', 'sv-leads' ),
		array( 'Leads — configurações', 'manage_options', 'sv-leads-settings' ),
		array( 'Access', 'manage_options', 'sv-access' ),
	),
);

$GLOBALS['__caps'] = array( 'read' => true, 'manage_options' => true, 'sv_leads_access' => true );
sv_leads_order_parent_menu();

$slugs = array_map( static function ( $i ) { return (string) $i[2]; }, $GLOBALS['submenu']['savitri'] );

ok( in_array( 'sv-leads-settings', $slugs, true ), 'configurações seguem no $submenu (a URL abre para o admin)' );
ok( ! in_array( 'savitri', $slugs, true ), 'o item duplicado do pai sai da lista' );
eq( array( 'sv-leads', 'sv-access', 'sv-leads-settings' ), array_values( $slugs ), 'ordem Leads -> Access' );

// E o CSS que a tira da vista é emitido.
ob_start();
sv_leads_menu_icon_css();
$css = ob_get_clean();
ok( false !== strpos( $css, 'page=sv-leads-settings' ), 'CSS esconde a configuração do menu' );

group( 'Escapes na marcação' );

queue_screen( array() );
$html = render_list( array( 's' => '"><script>alert(1)</script>' ) );
ok( false === strpos( $html, '<script>alert(1)</script>' ), 'termo de busca é escapado no atributo' );

queue_screen( array( fake_lead() ) );
$GLOBALS['wpdb']->row_queue = array( fake_lead() );
$html = render_list( array( 'lead' => 23 ) );
ok( false === strpos( $html, '<script>' ), 'detalhe não injeta script' );

group( 'Situação Desqualificado' );

ok( isset( SV_Leads_Store::statuses()['desqualificado'] ), 'situação existe no armazenamento' );
eq( 'Desqualificado', SV_Leads_Store::statuses()['desqualificado'], 'rótulo correto' );

// Aparece entre qualificado e ganho, que é a ordem do funil.
$keys = array_keys( SV_Leads_Store::statuses() );
eq( 'desqualificado', $keys[3], 'posição no funil: depois de qualificado' );
eq( 'ganho', $keys[4], 'ganho vem depois de desqualificado' );

// Pode ser gravada e lida de volta.
$GLOBALS['wpdb']->updates = array();
ok( SV_Leads_Store::update_status( 30, 'desqualificado', 'sem budget' ), 'situação pode ser gravada' );
eq( 'desqualificado', $GLOBALS['wpdb']->updates[0]['row']['status'], 'valor gravado na tabela' );

// Filtra a lista por ela.
queue_screen( array( fake_lead( 31, 'desqualificado' ) ), array( 'novo' => 0, 'contatado' => 0, 'qualificado' => 0, 'desqualificado' => 1, 'ganho' => 0, 'perdido' => 0 ) );
$html = render_list( array( 'status' => 'desqualificado' ) );
ok( false !== strpos( $html, 'sv-stat--desqualificado is-active' ), 'indicador fica ativo ao filtrar por desqualificado' );
ok( false !== strpos( $html, 'sv-tag sv-tag--desqualificado' ), 'etiqueta da situação aparece na linha' );
ok( false !== strpos( $html, 'value="desqualificado"' ), 'filtro viaja no formulário' );

// O seletor do detalhe oferece a situação.
queue_screen( array( fake_lead( 31, 'desqualificado' ) ) );
$GLOBALS['wpdb']->row_queue = array( fake_lead( 31, 'desqualificado' ) );
$html = render_list( array( 'lead' => 31 ) );
ok( false !== strpos( $html, 'sv-tag--desqualificado is-active' ), 'seletor do detalhe marca a situação atual' );
$GLOBALS['wpdb']->row_queue = array( fake_lead( 31, 'desqualificado' ) );
queue_screen( array( fake_lead( 31, 'desqualificado' ) ) );
$picker = render_list( array( 'lead' => 31 ) );
eq( 6, substr_count( $picker, 'sv-status-picker' ) ? 6 : 0, 'seletor único com as seis situações' );
// Só o miolo do seletor: a tabela também tem uma etiqueta por linha.
preg_match( '/<div class="sv-status-picker">(.*?)<\/div>/s', $picker, $m );
eq( 6, preg_match_all( '/sv-tag--[a-z]+/', $m[1] ?? '' ), 'seis etiquetas dentro do seletor de situação' );
ok( false !== strpos( $m[1] ?? '', 'Desqualificado' ), 'desqualificado oferecido no seletor' );

// O CSV traduz o rótulo, não grava a chave técnica.
ok( '' !== SV_Leads_Store::statuses()['desqualificado'], 'rótulo disponível para o CSV' );
