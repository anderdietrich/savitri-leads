<?php
/**
 * Definição do formulário: o modelo editável pelo painel.
 *
 * O formulário nasceu fixo em `sv_leads_fields()`. Agora a definição vive numa
 * option (`sv_leads_form`), montada pela tela "Formulário", e `sv_leads_fields()`
 * passou a ser só o formulário padrão — o primeiro da lista de campos é sempre
 * o mesmo que existia antes, para que bases já gravadas continuem legíveis.
 *
 * @package savitri-leads
 */

defined( 'ABSPATH' ) || exit;

/**
 * Option onde mora a definição do formulário.
 */
const SV_LEADS_OPTION_FORM = 'sv_leads_form';

/**
 * Tipos de campo aceitos, na ordem em que aparecem no seletor.
 *
 * @return array<string,array{label:string,options?:bool,mask?:bool,placeholder?:bool}>
 */
function sv_leads_field_types() {
	return array(
		'text'           => array( 'label' => __( 'Texto', 'savitri-leads' ), 'placeholder' => true, 'mask' => true ),
		'email'          => array( 'label' => __( 'E-mail', 'savitri-leads' ), 'placeholder' => true ),
		'tel'            => array( 'label' => __( 'Telefone / WhatsApp', 'savitri-leads' ), 'placeholder' => true, 'mask' => true ),
		'number'         => array( 'label' => __( 'Número', 'savitri-leads' ), 'placeholder' => true ),
		'date'           => array( 'label' => __( 'Data', 'savitri-leads' ), 'placeholder' => true ),
		'url'            => array( 'label' => __( 'Endereço (URL)', 'savitri-leads' ), 'placeholder' => true ),
		'select'         => array( 'label' => __( 'Lista suspensa', 'savitri-leads' ), 'options' => true ),
		'radio'          => array( 'label' => __( 'Escolha única (botões)', 'savitri-leads' ), 'options' => true ),
		'checkbox'       => array( 'label' => __( 'Caixa de aceite', 'savitri-leads' ) ),
		'checkbox-group' => array( 'label' => __( 'Múltipla escolha', 'savitri-leads' ), 'options' => true ),
		'textarea'       => array( 'label' => __( 'Área de texto', 'savitri-leads' ), 'placeholder' => true ),
	);
}

/**
 * Máscaras disponíveis.
 *
 * @return array<string,string>
 */
function sv_leads_mask_types() {
	return array(
		''       => __( 'Sem máscara', 'savitri-leads' ),
		'cpf'    => __( 'CPF — 000.000.000-00', 'savitri-leads' ),
		'cnpj'   => __( 'CNPJ — 00.000.000/0000-00', 'savitri-leads' ),
		'tel'    => __( 'Telefone — (00) 00000-0000', 'savitri-leads' ),
		'cep'    => __( 'CEP — 00000-000', 'savitri-leads' ),
		'data'   => __( 'Data — 00/00/0000', 'savitri-leads' ),
		'moeda'  => __( 'Moeda — R$ 0.000,00', 'savitri-leads' ),
	);
}

/**
 * O formulário padrão (o que existia antes de ser editável).
 *
 * As chaves são fixas de propósito: `name`, `email`, etc. são as colunas da
 * tabela de leads, e mudar a chave quebraria o histórico.
 *
 * @return array
 */
function sv_leads_default_form() {
	return array(
		'titulo'    => __( 'Diagnóstico financeiro gratuito', 'savitri-leads' ),
		'subtitulo' => __( 'Preencha os dados e receba em até 5 dias a análise de 1 indicador do seu negócio.', 'savitri-leads' ),
		'botao'     => __( 'Quero meu diagnóstico gratuito', 'savitri-leads' ),
		'aviso'     => __( 'Seus dados ficam só com a Savitri. Sem spam, contato técnico e confidencial.', 'savitri-leads' ),
		'campos'    => array(
			array(
				'chave'    => 'name',
				'tipo'     => 'text',
				'rotulo'   => __( 'Seu nome', 'savitri-leads' ),
				'curto'    => __( 'Nome', 'savitri-leads' ),
				'ajuda'    => '',
				'exemplo'  => __( 'Como podemos te chamar', 'savitri-leads' ),
				'mascara'  => '',
				'opcoes'   => array(),
				'obrigado' => true,
				'meta'     => true,
				'tamanho'  => 'meio',
			),
			array(
				'chave'    => 'email',
				'tipo'     => 'email',
				'rotulo'   => __( 'E-mail', 'savitri-leads' ),
				'curto'    => __( 'E-mail', 'savitri-leads' ),
				'ajuda'    => '',
				'exemplo'  => __( 'voce@empresa.com.br', 'savitri-leads' ),
				'mascara'  => '',
				'opcoes'   => array(),
				'obrigado' => true,
				'meta'     => true,
				'tamanho'  => 'meio',
			),
			array(
				'chave'    => 'phone',
				'tipo'     => 'tel',
				'rotulo'   => __( 'WhatsApp', 'savitri-leads' ),
				'curto'    => __( 'WhatsApp', 'savitri-leads' ),
				'ajuda'    => __( 'Com DDD.', 'savitri-leads' ),
				'exemplo'  => __( '(41) 99999-9999', 'savitri-leads' ),
				'mascara'  => 'tel',
				'opcoes'   => array(),
				'obrigado' => true,
				'meta'     => true,
				'tamanho'  => 'meio',
			),
			array(
				'chave'    => 'company',
				'tipo'     => 'text',
				'rotulo'   => __( 'Empresa', 'savitri-leads' ),
				'curto'    => __( 'Empresa', 'savitri-leads' ),
				'ajuda'    => '',
				'exemplo'  => __( 'Nome da sua empresa', 'savitri-leads' ),
				'mascara'  => '',
				'opcoes'   => array(),
				'obrigado' => true,
				'meta'     => true,
				'tamanho'  => 'meio',
			),
			array(
				'chave'    => 'size',
				'tipo'     => 'select',
				'rotulo'   => __( 'Faturamento anual', 'savitri-leads' ),
				'curto'    => __( 'Faturamento', 'savitri-leads' ),
				'ajuda'    => '',
				'exemplo'  => '',
				'mascara'  => '',
				// Chaves legadas preservadas: são as que já estão gravadas na tabela.
				'opcoes'   => array(
					'ate-500k'     => __( 'Até R$ 500 mil', 'savitri-leads' ),
					'500k-2m'      => __( 'R$ 500 mil a R$ 2 milhões', 'savitri-leads' ),
					'2m-10m'       => __( 'R$ 2 a 10 milhões', 'savitri-leads' ),
					'10m-50m'      => __( 'R$ 10 a 50 milhões', 'savitri-leads' ),
					'acima-50m'    => __( 'Acima de R$ 50 milhões', 'savitri-leads' ),
					'nao-informar' => __( 'Prefiro não informar', 'savitri-leads' ),
				),
				'obrigado' => true,
				'meta'     => true,
				'tamanho'  => 'meio',
			),
			array(
				'chave'    => 'interest',
				'tipo'     => 'select',
				'rotulo'   => __( 'Indicador de interesse', 'savitri-leads' ),
				'curto'    => __( 'Interesse', 'savitri-leads' ),
				'ajuda'    => '',
				'exemplo'  => '',
				'mascara'  => '',
				'opcoes'   => array(
					'fluxo-caixa'  => __( 'Fluxo de caixa projetado', 'savitri-leads' ),
					'centro-custo' => __( 'Custo por centro de custo', 'savitri-leads' ),
					'preco'        => __( 'Formação de preço', 'savitri-leads' ),
					'dre'          => __( 'DRE gerencial', 'savitri-leads' ),
					'kpis'         => __( 'Painel de indicadores (KPIs)', 'savitri-leads' ),
					'outro'        => __( 'Outro / não sei ainda', 'savitri-leads' ),
				),
				'obrigado' => true,
				'meta'     => true,
				'tamanho'  => 'meio',
			),
			array(
				'chave'    => 'message',
				'tipo'     => 'textarea',
				'rotulo'   => __( 'Conte brevemente seu cenário', 'savitri-leads' ),
				'curto'    => __( 'Mensagem', 'savitri-leads' ),
				'ajuda'    => __( 'Opcional. Ajuda a chegar no diagnóstico mais rápido.', 'savitri-leads' ),
				'exemplo'  => __( 'Ex.: faturamento caiu no último trimestre…', 'savitri-leads' ),
				'mascara'  => '',
				'opcoes'   => array(),
				'obrigado' => false,
				'meta'     => true,
				'tamanho'  => 'cheio',
			),
		),
	);
}

/**
 * A definição salva, já saneada.
 *
 * @return array
 */
function sv_leads_get_form() {
	$salvo = get_option( SV_LEADS_OPTION_FORM, null );

	if ( ! is_array( $salvo ) || empty( $salvo['campos'] ) || ! is_array( $salvo['campos'] ) ) {
		return sv_leads_default_form();
	}

	return sv_leads_sanitize_form( $salvo );
}

/**
 * Sanea a definição inteira.
 *
 * @param array $entrada Dados crus.
 * @return array
 */
function sv_leads_sanitize_form( $entrada ) {
	$padrao = sv_leads_default_form();
	$tipos  = sv_leads_field_types();
	$mascaras = sv_leads_mask_types();

	$saida = array(
		'titulo'    => isset( $entrada['titulo'] ) ? sanitize_text_field( (string) $entrada['titulo'] ) : $padrao['titulo'],
		'subtitulo' => isset( $entrada['subtitulo'] ) ? sanitize_text_field( (string) $entrada['subtitulo'] ) : '',
		'botao'     => isset( $entrada['botao'] ) ? sanitize_text_field( (string) $entrada['botao'] ) : $padrao['botao'],
		'aviso'     => isset( $entrada['aviso'] ) ? sanitize_text_field( (string) $entrada['aviso'] ) : $padrao['aviso'],
		'campos'    => array(),
	);

	$vistas   = array();
	$reservadas = array( 'name', 'email', 'phone', 'company', 'size', 'interest', 'message' );

	foreach ( (array) $entrada['campos'] as $i => $campo ) {
		if ( ! is_array( $campo ) ) {
			continue;
		}

		$tipo = isset( $campo['tipo'] ) ? (string) $campo['tipo'] : 'text';

		if ( ! isset( $tipos[ $tipo ] ) ) {
			$tipo = 'text';
		}

		// Chave: as reservadas são fixas (são colunas da tabela); as novas
		// ganham um prefixo que não colide com elas.
		$chave = isset( $campo['chave'] ) ? sv_leads_slug( (string) $campo['chave'] ) : '';

		if ( '' === $chave || isset( $vistas[ $chave ] ) ) {
			$semente = function_exists( 'wp_generate_password' )
				? wp_generate_password( 6, false, false )
				: (string) wp_rand( 100000, 999999 );
			$chave = 'campo_' . substr( md5( (string) $i . $semente . count( $vistas ) ), 0, 8 );
		}

		$vistas[ $chave ] = true;

		$rotulo = isset( $campo['rotulo'] ) ? sanitize_text_field( (string) $campo['rotulo'] ) : '';

		if ( '' === $rotulo ) {
			continue;
		}

		$mascara = isset( $campo['mascara'] ) ? (string) $campo['mascara'] : '';

		if ( ! isset( $mascaras[ $mascara ] ) ) {
			$mascara = '';
		}

		$opcoes = array();

		if ( ! empty( $tipos[ $tipo ]['options'] ) ) {
			// O painel manda texto separado por vírgula; o modelo guarda lista.
			$fonte = $campo['opcoes'] ?? array();

			if ( isset( $campo['opcoes_txt'] ) ) {
				$fonte = array_map( 'trim', explode( ',', (string) $campo['opcoes_txt'] ) );
			}

			foreach ( (array) $fonte as $ok => $o ) {
				// Duas formas: "Rótulo" (o painel manda assim) ou chave => rótulo
				// (o padrão do plugin usa, para preservar as chaves antigas).
				$chave_op = is_string( $ok ) ? $ok : '';

				$o = sanitize_text_field( (string) $o );

				if ( '' === $o ) {
					continue;
				}

				if ( '' !== $chave_op ) {
					$opcoes[ $chave_op ] = $o;
				} else {
					$opcoes[] = $o;
				}
			}

			if ( ! $opcoes ) {
				$opcoes = array( __( 'Opção 1', 'savitri-leads' ), __( 'Opção 2', 'savitri-leads' ) );
			}
		}

		$tamanho = isset( $campo['tamanho'] ) && in_array( $campo['tamanho'], array( 'meio', 'cheio' ), true )
			? (string) $campo['tamanho']
			: 'meio';

		$saida['campos'][] = array(
			'chave'    => $chave,
			'tipo'     => $tipo,
			'rotulo'   => $rotulo,
			'curto'    => isset( $campo['curto'] ) ? sanitize_text_field( (string) $campo['curto'] ) : $rotulo,
			'ajuda'    => isset( $campo['ajuda'] ) ? sanitize_text_field( (string) $campo['ajuda'] ) : '',
			'exemplo'  => isset( $campo['exemplo'] ) ? sanitize_text_field( (string) $campo['exemplo'] ) : '',
			'mascara'  => $mascara,
			'opcoes'   => $opcoes,
			'obrigado' => ! empty( $campo['obrigado'] ),
			'meta'     => in_array( $chave, $reservadas, true ) || ! empty( $campo['meta'] ),
			'tamanho'  => $tamanho,
		);
	}

	// Todo formulário precisa de pelo menos um campo; sem isso, volta ao padrão.
	if ( ! $saida['campos'] ) {
		return $padrao;
	}

	return $saida;
}

/**
 * Limite de caracteres do campo.
 *
 * Os campos que são coluna da tabela respeitam a largura da coluna; foi o
 * limite que sempre valeu aqui.
 *
 * @param string $chave Chave.
 * @param string $tipo  Tipo.
 * @return int
 */
function sv_leads_field_max( $chave, $tipo ) {
	$por_coluna = array(
		'name'    => 120,
		'email'   => 180,
		'phone'   => 40,
		'company' => 160,
		'size'    => 40,
		'interest' => 40,
		'message' => 2000,
	);

	if ( isset( $por_coluna[ $chave ] ) ) {
		return (int) $por_coluna[ $chave ];
	}

	if ( 'textarea' === $tipo ) {
		return 2000;
	}

	return 'email' === $tipo ? 180 : 190;
}

/**
 * Chave de campo a partir do rótulo: minúsculas, sem acento, com underscore.
 *
 * @param string $texto Texto.
 * @return string
 */
function sv_leads_slug( $texto ) {
	$texto = (string) $texto;

	// remove_accents() é do WordPress; os testes rodam sem ele.
	if ( function_exists( 'remove_accents' ) ) {
		$texto = remove_accents( $texto );
	} else {
		// O //TRANSLIT do iconv escreve "s~ao" ou "s'ao" conforme a libc:
		// melhor trocar o acento pelo que ele é do que depender dela.
		$mapa = array(
			'a' => 'àáâãäå', 'e' => 'èéêë', 'i' => 'ìíîï', 'o' => 'òóôõö', 'u' => 'ùúûü', 'c' => 'ç', 'n' => 'ñ',
		);

		foreach ( $mapa as $sem => $com ) {
			$texto = str_replace( mb_str_split( $com ), $sem, $texto );
		}

		$texto = str_replace( mb_str_split( 'ÀÁÂÃÄÅÈÉÊËÌÍÎÏÒÓÔÕÖÙÚÛÜÇÑ' ), mb_str_split( 'AAAAAAEEEEIIIIOOOOOUUUUCN' ), $texto );
	}

	$texto = strtolower( $texto );
	$texto = preg_replace( '/[^a-z0-9]+/', '_', $texto );
	$texto = trim( (string) $texto, '_' );

	return '' === $texto ? '' : substr( $texto, 0, 40 );
}

/**
 * Valor de uma opção gravada na tabela (a chave é o índice, o texto é o rótulo).
 *
 * @param string $campo Chave do campo.
 * @param string $valor Chave gravada.
 * @return string
 */
function sv_leads_option_label_from_form( $campo, $valor ) {
	$form = sv_leads_get_form();

	foreach ( $form['campos'] as $c ) {
		if ( $c['chave'] !== $campo ) {
			continue;
		}

		foreach ( $c['opcoes'] as $i => $o ) {
			if ( sv_leads_option_key( $o ) === $valor ) {
				return $o;
			}
		}
	}

	return (string) $valor;
}

/**
 * Chave estável de uma opção a partir do texto.
 *
 * @param string $texto Texto da opção.
 * @return string
 */
function sv_leads_option_key( $texto ) {
	$k = sv_leads_slug( $texto );

	return '' === $k ? md5( $texto ) : $k;
}
