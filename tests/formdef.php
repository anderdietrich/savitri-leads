<?php
/**
 * Construtor do formulário: modelo, saneamento e separação coluna/extra.
 */

group( 'Formulário: modelo padrão' );

$padrao = sv_leads_default_form();
ok( ! empty( $padrao['campos'] ), 'o padrão tem campos' );
eq( 7, count( $padrao['campos'] ), 'o padrão é o formulário que já existia' );

$chaves = array_map( function ( $c ) { return $c['chave']; }, $padrao['campos'] );
eq(
	array( 'name', 'email', 'phone', 'company', 'size', 'interest', 'message' ),
	$chaves,
	'as chaves são as colunas da tabela (dados antigos continuam legíveis)'
);

ok( isset( $padrao['campos'][4]['opcoes']['2m-10m'] ), 'chaves legadas das opções preservadas' );
eq( 'R$ 2 a 10 milhões', $padrao['campos'][4]['opcoes']['2m-10m'], 'rótulo da opção legada' );

group( 'Formulário: saneamento' );

$novo = sv_leads_sanitize_form(
	array(
		'titulo'    => 'Contato',
		'subtitulo' => 'Fale com a gente',
		'botao'     => 'Enviar',
		'aviso'     => '',
		'campos'    => array(
			array(
				'chave'    => 'name',
				'tipo'     => 'text',
				'rotulo'   => 'Seu nome',
				'obrigado' => '1',
			),
			array(
				'chave'    => '',
				'tipo'     => 'select',
				'rotulo'   => 'Estado',
				'opcoes_txt' => 'Paraná, São Paulo, , Santa Catarina',
				'obrigado' => '',
			),
			array(
				'chave'   => 'cpf',
				'tipo'    => 'text',
				'rotulo'  => 'CPF',
				'mascara' => 'cpf',
			),
		),
	)
);

eq( 'Contato', $novo['titulo'], 'título guardado' );
eq( 3, count( $novo['campos'] ), 'três campos guardados' );
eq( 'name', $novo['campos'][0]['chave'], 'chave reservada preservada' );

ok( '' !== $novo['campos'][1]['chave'], 'campo sem chave ganha uma' );
ok( 'name' !== $novo['campos'][1]['chave'], 'chave gerada não colide com a reservada' );
eq(
	array( 'Paraná', 'São Paulo', 'Santa Catarina' ),
	$novo['campos'][1]['opcoes'],
	'opções separadas por vírgula, vazias descartadas'
);
eq( 'cpf', $novo['campos'][2]['mascara'], 'máscara guardada' );

// Tipo inventado cai para texto; máscara inventada é descartada.
$ruim = sv_leads_sanitize_form(
	array(
		'campos' => array(
			array( 'chave' => 'x1', 'tipo' => 'script', 'rotulo' => 'Campo' ),
			array( 'chave' => 'x2', 'tipo' => 'text', 'rotulo' => 'Outro', 'mascara' => 'hack' ),
		),
	)
);
eq( 'text', $ruim['campos'][0]['tipo'], 'tipo desconhecido vira texto' );
eq( '', $ruim['campos'][1]['mascara'], 'máscara desconhecida é descartada' );

// Formulário sem campos volta ao padrão (nunca deixa o site sem formulário).
$vazio = sv_leads_sanitize_form( array( 'titulo' => 'X', 'campos' => array() ) );
eq( 7, count( $vazio['campos'] ), 'sem campos, volta ao padrão' );

// Campo sem rótulo é descartado.
$sem_rotulo = sv_leads_sanitize_form(
	array(
		'campos' => array(
			array( 'chave' => 'a', 'tipo' => 'text', 'rotulo' => '' ),
			array( 'chave' => 'b', 'tipo' => 'text', 'rotulo' => 'Bom' ),
		),
	)
);
eq( 1, count( $sem_rotulo['campos'] ), 'campo sem rótulo sai fora' );

group( 'Formulário: coluna ou extra' );

$partes = sv_leads_split_lead(
	array(
		'name'  => 'Anderson',
		'email' => 'a@b.com',
		'cpf'   => '000.000.000-00',
		'estado' => 'parana',
	)
);

eq( 'Anderson', $partes['colunas']['name'], 'nome vai para a coluna' );
ok( ! isset( $partes['colunas']['cpf'] ), 'campo novo não vira coluna' );
eq( '000.000.000-00', $partes['extra']['cpf']['valor'], 'campo novo vai para o extra' );
eq( 'cpf', $partes['extra']['cpf']['rotulo'], 'campo fora do formulário usa a própria chave como rótulo' );

group( 'Formulário: slug' );

eq( 'estado_civil', sv_leads_slug( 'Estado Civil' ), 'slug com underscore' );
eq( 'sao_paulo', sv_leads_slug( 'São Paulo' ), 'acento removido' );
eq( 'cpf', sv_leads_slug( 'CPF' ), 'maiúsculas viram minúsculas' );
eq( '', sv_leads_slug( '!!!' ), 'sem letras nem números, vazio' );
