<?php
/**
 * Campos do formulário: definição, sanitização e validação.
 *
 * A definição vem de `sv_leads_get_form()` (tela "Formulário"); esta camada só
 * a converte para o formato que o resto do plugin já consumia — chave, label,
 * tipo, required, options — e acrescenta o que o construtor trouxe (máscara,
 * tamanho, ajuda, exemplo).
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
	$form   = sv_leads_get_form();
	$fields = array();

	foreach ( $form['campos'] as $c ) {
		$opcoes = array();

		foreach ( $c['opcoes'] as $ko => $o ) {
			// Chave explícita (formulário padrão, com as chaves legadas) ou
			// derivada do rótulo (campo criado no painel).
			$opcoes[ is_string( $ko ) ? $ko : sv_leads_option_key( $o ) ] = $o;
		}

		$fields[ $c['chave'] ] = array(
			'label'    => $c['rotulo'],
			'admin'    => '' !== (string) $c['curto'] ? $c['curto'] : $c['rotulo'],
			'type'     => $c['tipo'],
			'required' => ! empty( $c['obrigado'] ),
			'help'     => $c['ajuda'],
			'ph'       => $c['exemplo'],
			'mask'     => $c['mascara'],
			'size'     => $c['tamanho'],
			'meta'     => ! empty( $c['meta'] ),
			'options'  => $opcoes,
			'max'      => sv_leads_field_max( $c['chave'], $c['tipo'] ),
		);
	}

	return $fields;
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

	if ( isset( $fields[ $field ]['options'][ $value ] ) ) {
		return (string) $fields[ $field ]['options'][ $value ];
	}

	return sv_leads_option_label_from_form( $field, (string) $value );
}

/**
 * Limpa e valida os dados enviados.
 *
 * Campos de múltipla escolha voltam como lista; o resto, texto. Os campos que
 * não são coluna da tabela viajam em `extra` (JSON) na linha do lead.
 *
 * @param array $raw Dados brutos ($_POST).
 * @return array{data:array<string,mixed>,errors:array<string,string>}
 */
function sv_leads_clean( $raw ) {
	$fields = sv_leads_fields();
	$data   = array();
	$errors = array();

	foreach ( $fields as $key => $field ) {
		$bruto = $raw[ $key ] ?? ( $raw[ 'sv_extra_' . $key ] ?? '' );

		// Múltipla escolha: lista de opções.
		if ( 'checkbox-group' === $field['type'] ) {
			$lista = is_array( $bruto ) ? $bruto : array();
			$vals  = array();

			foreach ( $lista as $v ) {
				$v = sanitize_text_field( (string) $v );

				if ( isset( $field['options'][ $v ] ) ) {
					$vals[] = $v;
				}
			}

			$vals = array_values( array_unique( $vals ) );

			if ( ! empty( $field['required'] ) && ! $vals ) {
				/* translators: %s: nome do campo */
				$errors[ $key ] = sprintf( __( 'Escolha %s.', 'savitri-leads' ), mb_strtolower( $field['label'] ) );
			}

			$data[ $key ] = implode( ',', $vals );
			continue;
		}

		$value = is_array( $bruto ) ? '' : (string) $bruto;

		if ( 'type=url' === $value ) {
			$value = '';
		}
		$value = trim( $value );

		// Limite sempre maior que o maxlength do HTML, para não truncar nada legítimo.
		if ( ! empty( $field['max'] ) && mb_strlen( $value ) > (int) $field['max'] ) {
			$value = mb_substr( $value, 0, (int) $field['max'] );
		}

		switch ( $field['type'] ) {
			case 'email':
				$value = sanitize_email( $value );
				break;
			case 'textarea':
				$value = sanitize_textarea_field( $value );
				break;
			case 'url':
				$value = esc_url_raw( $value );
				break;
			case 'select':
			case 'radio':
				$value = sanitize_text_field( $value );

				if ( '' !== $value && ! isset( $field['options'][ $value ] ) ) {
					$value = '';
				}
				break;
			case 'checkbox':
				$value = '' !== $value ? '1' : '';
				break;
			case 'number':
				$value = '' === $value ? '' : preg_replace( '/[^0-9.,-]/', '', $value );
				break;
			default:
				$value = sanitize_text_field( $value );
		}

		$value = trim( (string) $value );

		if ( ! empty( $field['required'] ) && '' === $value ) {
			if ( 'checkbox' === $field['type'] ) {
				$errors[ $key ] = __( 'Marque a caixa para continuar.', 'savitri-leads' );
			} else {
				/* translators: %s: nome do campo */
				$errors[ $key ] = sprintf( __( 'Preencha %s.', 'savitri-leads' ), mb_strtolower( $field['label'] ) );
			}
		}

		if ( 'email' === $field['type'] && '' !== $value && ! is_email( $value ) ) {
			$errors[ $key ] = __( 'Informe um e-mail válido.', 'savitri-leads' );
		}

		if ( 'phone' === $key && '' !== $value && strlen( preg_replace( '/\D/', '', $value ) ) < 10 ) {
			$errors[ $key ] = __( 'Informe o WhatsApp com DDD.', 'savitri-leads' );
		}

		if ( 'tel' === $field['type'] && 'phone' !== $key && '' !== $value && strlen( preg_replace( '/\D/', '', $value ) ) < 8 ) {
			$errors[ $key ] = __( 'Informe um telefone válido.', 'savitri-leads' );
		}

		$data[ $key ] = $value;
	}

	return array(
		'data'   => $data,
		'errors' => $errors,
	);
}

/**
 * Separa o que vai para colunas da tabela e o que vai para `extra`.
 *
 * @param array $data Dados limpos.
 * @return array{colunas:array,extra:array}
 */
function sv_leads_split_lead( $data ) {
	$colunas_ok = array( 'name', 'email', 'phone', 'company', 'size', 'interest', 'message' );
	$colunas    = array();
	$extra      = array();
	$labels     = sv_leads_fields();

	foreach ( $data as $k => $v ) {
		if ( in_array( $k, $colunas_ok, true ) ) {
			$colunas[ $k ] = is_array( $v ) ? implode( ', ', $v ) : (string) $v;
		} else {
			$extra[ $k ] = array(
				'rotulo' => $labels[ $k ]['label'] ?? $k,
				'valor'  => (string) $v,
			);
		}
	}

	return array( 'colunas' => $colunas, 'extra' => $extra );
}
