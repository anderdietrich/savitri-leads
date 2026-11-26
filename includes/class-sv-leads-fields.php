<?php
/**
 * Campos do formulário: definição, sanitização e validação.
 *
 * @package savitri-leads
 */

defined( 'ABSPATH' ) || exit;

/**
 * Definição dos campos, na ordem em que aparecem no formulário, no e-mail e na planilha.
 *
 * @return array<string,array<string,mixed>>
 */
function sv_leads_fields() {
	return array(
		'name'       => array(
			'label'    => __( 'Seu nome', 'savitri-leads' ),
			'admin'    => __( 'Nome', 'savitri-leads' ),
			'type'     => 'text',
			'required' => true,
			'max'      => 120,
		),
		'email'      => array(
			'label'    => __( 'E-mail', 'savitri-leads' ),
			'admin'    => __( 'E-mail', 'savitri-leads' ),
			'type'     => 'email',
			'required' => true,
			'max'      => 180,
		),
		'phone'      => array(
			'label'    => __( 'WhatsApp', 'savitri-leads' ),
			'admin'    => __( 'WhatsApp', 'savitri-leads' ),
			'type'     => 'tel',
			'required' => true,
			'help'     => __( 'Com DDD. Ex.: (41) 99999-9999', 'savitri-leads' ),
			'max'      => 40,
		),
		'company'    => array(
			'label'    => __( 'Empresa', 'savitri-leads' ),
			'admin'    => __( 'Empresa', 'savitri-leads' ),
			'type'     => 'text',
			'required' => true,
			'max'      => 160,
		),
		'size'       => array(
			'label'    => __( 'Faturamento anual', 'savitri-leads' ),
			'admin'    => __( 'Faturamento', 'savitri-leads' ),
			'type'     => 'select',
			'required' => true,
			'options'  => array(
				'ate-500k'   => __( 'Até R$ 500 mil', 'savitri-leads' ),
				'500k-2m'    => __( 'R$ 500 mil a R$ 2 milhões', 'savitri-leads' ),
				'2m-10m'     => __( 'R$ 2 a 10 milhões', 'savitri-leads' ),
				'10m-50m'    => __( 'R$ 10 a 50 milhões', 'savitri-leads' ),
				'acima-50m'  => __( 'Acima de R$ 50 milhões', 'savitri-leads' ),
				'nao-informar' => __( 'Prefiro não informar', 'savitri-leads' ),
			),
		),
		'interest'   => array(
			'label'    => __( 'Indicador de interesse', 'savitri-leads' ),
			'admin'    => __( 'Interesse', 'savitri-leads' ),
			'type'     => 'select',
			'required' => true,
			'options'  => array(
				'fluxo-caixa'   => __( 'Fluxo de caixa projetado', 'savitri-leads' ),
				'centro-custo'  => __( 'Custo por centro de custo', 'savitri-leads' ),
				'preco'         => __( 'Formação de preço', 'savitri-leads' ),
				'dre'           => __( 'DRE gerencial', 'savitri-leads' ),
				'kpis'          => __( 'Painel de indicadores (KPIs)', 'savitri-leads' ),
				'outro'         => __( 'Outro / não sei ainda', 'savitri-leads' ),
			),
		),
		'message'    => array(
			'label'    => __( 'Conte brevemente seu cenário', 'savitri-leads' ),
			'admin'    => __( 'Mensagem', 'savitri-leads' ),
			'type'     => 'textarea',
			'required' => false,
			'help'     => __( 'Opcional. Ajuda a chegar no diagnóstico mais rápido.', 'savitri-leads' ),
			'max'      => 2000,
		),
	);
}

/**
 * Rótulo curto do campo para as telas do admin.
 *
 * @param string $key Chave do campo.
 * @return string
 */
function sv_leads_admin_label( $key ) {
	$fields = sv_leads_fields();

	return (string) ( $fields[ $key ]['admin'] ?? $fields[ $key ]['label'] ?? $key );
}

/**
 * Nome legível de uma opção de campo de escolha.
 *
 * @param string $field Chave do campo.
 * @param string $value Valor escolhido.
 * @return string
 */
function sv_leads_option_label( $field, $value ) {
	$fields = sv_leads_fields();

	if ( ! isset( $fields[ $field ]['options'][ $value ] ) ) {
		return (string) $value;
	}

	return (string) $fields[ $field ]['options'][ $value ];
}

/**
 * Limpa e valida os dados enviados.
 *
 * @param array $raw Dados brutos ($_POST).
 * @return array{data:array<string,string>,errors:array<string,string>}
 */
function sv_leads_clean( $raw ) {
	$fields = sv_leads_fields();
	$data   = array();
	$errors = array();

	foreach ( $fields as $key => $field ) {
		$value = isset( $raw[ $key ] ) ? $raw[ $key ] : '';
		$value = is_array( $value ) ? '' : (string) $value;

		// Limite sempre maior que o maxlength do HTML, para não truncar nada legítimo.
		if ( ! empty( $field['max'] ) && mb_strlen( $value ) > (int) $field['max'] ) {
			$value = mb_substr( $value, 0, (int) $field['max'] );
		}

		if ( 'email' === $field['type'] ) {
			$value = sanitize_email( $value );
		} elseif ( 'textarea' === $field['type'] ) {
			$value = sanitize_textarea_field( $value );
		} elseif ( 'select' === $field['type'] ) {
			$value = sanitize_text_field( $value );

			if ( '' !== $value && ! isset( $field['options'][ $value ] ) ) {
				$value = '';
			}
		} else {
			$value = sanitize_text_field( $value );
		}

		$value = trim( $value );

		if ( ! empty( $field['required'] ) && '' === $value ) {
			/* translators: %s: nome do campo */
			$errors[ $key ] = sprintf( __( 'Preencha %s.', 'savitri-leads' ), mb_strtolower( $field['label'] ) );
		}

		if ( 'email' === $field['type'] && '' !== $value && ! is_email( $value ) ) {
			$errors[ $key ] = __( 'Informe um e-mail válido.', 'savitri-leads' );
		}

		if ( 'phone' === $key && '' !== $value && strlen( preg_replace( '/\D/', '', $value ) ) < 10 ) {
			$errors[ $key ] = __( 'Informe o WhatsApp com DDD.', 'savitri-leads' );
		}

		$data[ $key ] = $value;
	}

	return array(
		'data'   => $data,
		'errors' => $errors,
	);
}
