<?php
/**
 * Casos da planilha no WordPress: criação da tabela, inserção, consultas e SQL.
 */

group( 'Tabela e esquema' );

SV_Leads_Store::install();
$sql = $GLOBALS['__dbcreate'] ?? '';

ok( false !== strpos( $sql, 'CREATE TABLE wp_sv_leads' ), 'tabela wp_sv_leads criada' );
ok( false !== strpos( $sql, 'PRIMARY KEY  (id)' ), 'chave primária com dois espaços (exigência do dbDelta)' );
ok( false !== strpos( $sql, 'KEY email (email)' ), 'índice no e-mail' );
ok( false !== strpos( $sql, 'KEY status (status)' ), 'índice na situação' );
eq( SV_Leads_Store::DB_VERSION, get_option( 'sv_leads_db_version' ), 'versão do esquema gravada' );
eq( 'wp_sv_leads', SV_Leads_Store::table(), 'nome da tabela com prefixo' );

group( 'Inserção' );

$GLOBALS['wpdb']->inserts = array();
$id = SV_Leads_Store::insert(
	array(
		'name'     => 'Anderson',
		'email'    => 'a@b.com',
		'phone'    => '41999999999',
		'company'  => 'Savitri',
		'size'     => '2m-10m',
		'interest' => 'fluxo-caixa',
		'message'  => 'oi',
		'source'   => 'lp-topo',
		'page_url' => 'https://savitribc.com.br/planilhas-inteligentes/',
		'ip'       => '1.2.3.4',
		'agent'    => 'UA',
	)
);

eq( 7, $id, 'insert devolve o ID' );
$ins = $GLOBALS['wpdb']->inserts[0];
eq( 'wp_sv_leads', $ins['table'], 'insere na tabela certa' );
eq( 14, count( $ins['row'] ), '14 colunas no insert' );
eq( 14, count( $ins['formats'] ), '14 formatos declarados (um por coluna)' );
eq( 'novo', $ins['row']['status'], 'lead entra como novo' );
eq( 'lp-topo', $ins['row']['source'], 'origem gravada' );

$GLOBALS['wpdb']->inserts = array();
SV_Leads_Store::insert( array() );
eq( '', $GLOBALS['wpdb']->inserts[0]['row']['name'], 'insert sem dados não quebra (campos viram vazio)' );

group( 'Consultas: contagem de parâmetros' );

// A busca usa 4 LIKEs; se a contagem de parâmetros divergir, prepare() lança.
$cases = array(
	'sem filtro'          => array(),
	'busca'               => array( 's' => 'anderson' ),
	'situação'            => array( 'status' => 'novo' ),
	'data inicial'        => array( 'from' => '2026-11-01' ),
	'data final'          => array( 'to' => '2026-11-30' ),
	'busca + situação'    => array( 's' => 'a', 'status' => 'ganho' ),
	'busca + datas'       => array( 's' => 'a', 'from' => '2026-11-01', 'to' => '2026-11-30' ),
	'tudo junto'          => array( 's' => 'a', 'status' => 'perdido', 'from' => '2026-11-01', 'to' => '2026-11-30' ),
);

foreach ( $cases as $label => $args ) {
	try {
		SV_Leads_Store::query( $args );
		SV_Leads_Store::count( $args );
		ok( true, "query e count com {$label}" );
	} catch ( RuntimeException $e ) {
		ok( false, "query e count com {$label}", $e->getMessage() );
	}
}

group( 'Segurança do SQL' );

$GLOBALS['wpdb']->sql = array();
SV_Leads_Store::query( array( 's' => "'; DROP TABLE wp_sv_leads; --" ) );
$last = end( $GLOBALS['wpdb']->sql );

// A busca chega por %s, então a aspa vem escapada e o texto inteiro fica
// dentro do literal: o banco compara a string, não executa o DROP.
// esc_like() também escapa os "_" do termo, então o texto vira wp\_sv\_leads.
ok( false !== strpos( $last, "\\'; DROP TABLE wp" ), 'aspa da busca sai escapada dentro do literal' );
// O "_" vem escapado pelo esc_like (\_) e depois escapado de novo pelo prepare (\\_).
ok( false !== strpos( $last, 'wp\\\\_sv\\\\_leads' ), '"_" da busca é escapado (vira literal no LIKE)' );
ok( 4 === substr_count( $last, 'LIKE' ), 'a busca vira quatro condições LIKE (nome, e-mail, empresa, telefone)' );
ok( 1 === substr_count( $last, ' AND (' ), 'as quatro condições ficam agrupadas num único AND' );

// OR 1=1 injetado não muda a lógica: tudo fica dentro de um literal.
$GLOBALS['wpdb']->sql = array();
SV_Leads_Store::query( array( 's' => "1' OR '1'='1" ) );
$last = end( $GLOBALS['wpdb']->sql );
ok( 4 === substr_count( $last, "\\' OR \\'" ), 'OR 1=1 injetado sai escapado nas quatro condições' );
ok( false === strpos( $last, " OR '1'='1" ), 'OR 1=1 não aparece como cláusula viva' );
ok( 1 === substr_count( $last, ' ORDER BY ' ), 'a busca não injeta cláusula nova' );

// Aspas dobradas não encerram o literal.
$GLOBALS['wpdb']->sql = array();
SV_Leads_Store::query( array( 's' => "a''b" ) );
$last = end( $GLOBALS['wpdb']->sql );
ok( false !== strpos( $last, "a\\'\\'b" ), 'aspas duplicadas saem escapadas' );
ok( false === strpos( $last, "a''b" ), 'aspas duplicadas não ficam cruas' );

// Barra invertida no fim da busca não escapa a aspa de fechamento.
$GLOBALS['wpdb']->sql = array();
SV_Leads_Store::query( array( 's' => 'final' . chr( 92 ) ) );
$last = end( $GLOBALS['wpdb']->sql );
eq( 4, substr_count( $last, "'%final" ), 'barra invertida não quebra o literal (4 condições intactas)' );
ok( 4 === substr_count( $last, 'LIKE' ), 'as quatro condições sobrevivem à barra invertida' );

// LIKE com curinga do usuário: % vira literal escapado.
$GLOBALS['wpdb']->sql = array();
SV_Leads_Store::query( array( 's' => '50%' ) );
$last = end( $GLOBALS['wpdb']->sql );
ok( false !== strpos( $last, "\\%" ), 'curinga % digitado pelo usuário sai escapado' );
ok( 4 === substr_count( $last, 'LIKE' ), 'busca com % mantém as quatro condições' );

group( 'Paginação' );

$GLOBALS['wpdb']->sql = array();
SV_Leads_Store::query( array( 'per_page' => 25, 'page' => 3 ) );
$last = end( $GLOBALS['wpdb']->sql );
ok( false !== strpos( $last, 'LIMIT 25 OFFSET 50' ), 'página 3 mostra 50 de offset' );

$GLOBALS['wpdb']->sql = array();
SV_Leads_Store::query( array( 'per_page' => 9999 ) );
$last = end( $GLOBALS['wpdb']->sql );
ok( false !== strpos( $last, 'LIMIT 200' ), 'per_page é limitado a 200' );

$GLOBALS['wpdb']->sql = array();
SV_Leads_Store::query( array( 'page' => 0 ) );
$last = end( $GLOBALS['wpdb']->sql );
ok( false !== strpos( $last, 'OFFSET 0' ), 'página 0 vira primeira (sem offset negativo)' );

$GLOBALS['wpdb']->sql = array();
SV_Leads_Store::query( array( 'page' => -5 ) );
$last = end( $GLOBALS['wpdb']->sql );
ok( false !== strpos( $last, 'OFFSET 0' ), 'página negativa vira primeira' );

group( 'Atualizações' );

$GLOBALS['wpdb']->updates = array();
ok( SV_Leads_Store::update_status( 7, 'contatado', 'liguei' ), 'situação válida atualiza' );
eq( 'contatado', $GLOBALS['wpdb']->updates[0]['row']['status'], 'situação gravada' );
eq( 'liguei', $GLOBALS['wpdb']->updates[0]['row']['notes'], 'anotação gravada' );
eq( array( 'id' => 7 ), $GLOBALS['wpdb']->updates[0]['where'], 'atualiza pelo ID' );

$GLOBALS['wpdb']->updates = array();
ok( ! SV_Leads_Store::update_status( 7, 'inventado', '' ), 'situação inválida é recusada' );
eq( 0, count( $GLOBALS['wpdb']->updates ), 'nada gravado com situação inválida' );

$GLOBALS['wpdb']->deletes = array();
SV_Leads_Store::delete( 12 );
eq( array( 'id' => 12 ), $GLOBALS['wpdb']->deletes[0]['where'], 'delete vai pelo ID' );

group( 'Situações e datas' );

$st = SV_Leads_Store::statuses();
eq( 6, count( $st ), 'seis situações definidas' );
ok( isset( $st['novo'], $st['contatado'], $st['qualificado'], $st['desqualificado'], $st['ganho'], $st['perdido'] ), 'situações esperadas presentes' );

// Contagem por situação: situações sem leads aparecem com zero.
$GLOBALS['wpdb']->results_queue = array(
	array(
		(object) array( 'status' => 'novo', 'total' => 3 ),
		(object) array( 'status' => 'desqualificado', 'total' => 2 ),
		(object) array( 'status' => 'ganho', 'total' => 1 ),
	),
);

$counts = SV_Leads_Store::counts_by_status();
eq( 6, count( $counts ), 'todas as seis situações aparecem na contagem' );
eq( 3, $counts['novo'], 'contagem de novos' );
eq( 1, $counts['ganho'], 'contagem de ganhos' );
eq( 2, $counts['desqualificado'], 'contagem de desqualificados' );
eq( 0, $counts['perdido'], 'situação sem leads vem com zero' );

eq( '', SV_Leads_Store::local_date( '' ), 'data vazia vira vazio' );
ok( '' !== SV_Leads_Store::local_date( '2026-11-26 14:30:00' ), 'data do banco vira texto' );
