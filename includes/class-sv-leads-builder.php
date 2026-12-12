<?php
/**
 * Tela "Formulário": o construtor, no desenho do painel Savitri.
 *
 * @package savitri-leads
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registra a tela no menu Savitri.
 *
 * @return void
 */
function sv_leads_builder_menu() {
	add_submenu_page(
		sv_leads_parent_slug(),
		__( 'Formulário', 'savitri-leads' ),
		__( 'Formulário', 'savitri-leads' ),
		SV_LEADS_CAP,
		'sv-leads-form',
		'sv_leads_render_builder'
	);
}
add_action( 'admin_menu', 'sv_leads_builder_menu', 20 );

/**
 * Marcas do menu (o item do formulário entra logo depois de Leads).
 *
 * @param array $submenu Submenu global.
 * @return void
 */
function sv_leads_builder_order() {
	global $submenu;

	$pai = sv_leads_parent_slug();

	if ( empty( $submenu[ $pai ] ) || ! is_array( $submenu[ $pai ] ) ) {
		return;
	}

	$ordem = array( 'sv-leads', 'sv-leads-form', 'sv-access', 'sv-bridge' );

	usort(
		$submenu[ $pai ],
		static function ( $a, $b ) use ( $ordem ) {
			$ia = array_search( (string) ( $a[2] ?? '' ), $ordem, true );
			$ib = array_search( (string) ( $b[2] ?? '' ), $ordem, true );
			$ia = false === $ia ? 99 : $ia;
			$ib = false === $ib ? 99 : $ib;

			return $ia === $ib ? 0 : ( $ia < $ib ? -1 : 1 );
		}
	);
}
add_action( 'admin_menu', 'sv_leads_builder_order', 9998 );

/**
 * Salva a definição do formulário.
 *
 * @return void
 */
function sv_leads_builder_save() {
	if ( ! current_user_can( SV_LEADS_CAP ) ) {
		wp_die( esc_html__( 'Sem permissão.', 'savitri-leads' ) );
	}

	check_admin_referer( 'sv_leads_form_save' );

	$bruto = isset( $_POST['sv_form'] ) && is_array( $_POST['sv_form'] )
		? wp_unslash( $_POST['sv_form'] )
		: array();

	$form = sv_leads_sanitize_form( $bruto );

	update_option( SV_LEADS_OPTION_FORM, $form, false );

	wp_safe_redirect(
		add_query_arg(
			array( 'page' => 'sv-leads-form', 'sv_msg' => 'salvo' ),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_sv_leads_form_save', 'sv_leads_builder_save' );

/**
 * Volta o formulário ao padrão.
 *
 * @return void
 */
function sv_leads_builder_reset() {
	if ( ! current_user_can( SV_LEADS_CAP ) ) {
		wp_die( esc_html__( 'Sem permissão.', 'savitri-leads' ) );
	}

	check_admin_referer( 'sv_leads_form_reset' );

	delete_option( SV_LEADS_OPTION_FORM );

	wp_safe_redirect(
		add_query_arg(
			array( 'page' => 'sv-leads-form', 'sv_msg' => 'padrao' ),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_sv_leads_form_reset', 'sv_leads_builder_reset' );

/**
 * URL da tela do formulário.
 *
 * @param array $args Argumentos.
 * @return string
 */
function sv_leads_builder_url( $args = array() ) {
	return add_query_arg(
		array_merge( array( 'page' => 'sv-leads-form' ), $args ),
		admin_url( 'admin.php' )
	);
}

/**
 * Desenha a tela.
 *
 * @return void
 */
function sv_leads_render_builder() {
	if ( ! current_user_can( SV_LEADS_CAP ) ) {
		wp_die( esc_html__( 'Sem permissão.', 'savitri-leads' ) );
	}

	$form = sv_leads_get_form();
	$msg  = isset( $_GET['sv_msg'] ) ? sanitize_key( wp_unslash( $_GET['sv_msg'] ) ) : '';
	$tipos = sv_leads_field_types();
	?>
	<div class="wrap sv-app">

		<header class="sv-hero">
			<div class="sv-hero__text">
				<p class="sv-hero__eyebrow"><?php esc_html_e( 'Savitri Leads', 'savitri-leads' ); ?></p>
				<h1><?php esc_html_e( 'Formulário', 'savitri-leads' ); ?></h1>
				<p><?php esc_html_e( 'Monte o formulário de captação: os campos, a ordem, os textos e as máscaras.', 'savitri-leads' ); ?></p>
			</div>
			<div class="sv-hero__meta">
				<?php sv_leads_render_version_pill(); ?>
				<a class="sv-hero__btn sv-hero__btn--ghost" href="<?php echo esc_url( add_query_arg( array( 'page' => 'sv-leads' ), admin_url( 'admin.php' ) ) ); ?>">
					<?php esc_html_e( 'Ver a planilha', 'savitri-leads' ); ?>
				</a>
			</div>
		</header>

		<?php sv_leads_render_captured_notices(); ?>
		<?php
		if ( 'salvo' === $msg ) {
			sv_leads_render_alert( 'ok', __( 'Formulário salvo. Ele já está valendo no site.', 'savitri-leads' ) );
		} elseif ( 'padrao' === $msg ) {
			sv_leads_render_alert( 'ok', __( 'Formulário voltou ao padrão do plugin.', 'savitri-leads' ) );
		}
		?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="sv-form-builder">
			<input type="hidden" name="action" value="sv_leads_form_save">
			<?php wp_nonce_field( 'sv_leads_form_save' ); ?>

			<div class="sv-grid">

				<main>
					<section class="sv-card">
						<div class="sv-card__head">
							<div>
								<h2 class="sv-card__title"><?php esc_html_e( 'Textos do formulário', 'savitri-leads' ); ?></h2>
								<p class="sv-card__hint"><?php esc_html_e( 'O que aparece acima e abaixo dos campos.', 'savitri-leads' ); ?></p>
							</div>
						</div>
						<div class="sv-card__body">
							<div class="sv-field">
								<label for="sv-f-titulo"><?php esc_html_e( 'Título', 'savitri-leads' ); ?></label>
								<input type="text" id="sv-f-titulo" name="sv_form[titulo]" value="<?php echo esc_attr( $form['titulo'] ); ?>" data-espelha="titulo">
							</div>
							<div class="sv-field">
								<label for="sv-f-subtitulo"><?php esc_html_e( 'Subtítulo', 'savitri-leads' ); ?></label>
								<input type="text" id="sv-f-subtitulo" name="sv_form[subtitulo]" value="<?php echo esc_attr( $form['subtitulo'] ); ?>" data-espelha="subtitulo">
							</div>
							<div class="sv-field">
								<label for="sv-f-botao"><?php esc_html_e( 'Texto do botão', 'savitri-leads' ); ?></label>
								<input type="text" id="sv-f-botao" name="sv_form[botao]" value="<?php echo esc_attr( $form['botao'] ); ?>" data-espelha="botao">
							</div>
							<div class="sv-field">
								<label for="sv-f-aviso"><?php esc_html_e( 'Aviso de privacidade', 'savitri-leads' ); ?></label>
								<input type="text" id="sv-f-aviso" name="sv_form[aviso]" value="<?php echo esc_attr( $form['aviso'] ); ?>">
								<p class="sv-help"><?php esc_html_e( 'Linha pequena embaixo do botão. Deixe vazio para não mostrar.', 'savitri-leads' ); ?></p>
							</div>
						</div>
					</section>

					<section class="sv-card">
						<div class="sv-card__head">
							<div>
								<h2 class="sv-card__title"><?php esc_html_e( 'Campos', 'savitri-leads' ); ?></h2>
								<p class="sv-card__hint"><?php esc_html_e( 'A ordem aqui é a ordem no formulário do site.', 'savitri-leads' ); ?></p>
							</div>
						</div>
						<div class="sv-card__body">
							<div class="sv-builder-list" id="sv-builder-list">
								<?php
								foreach ( $form['campos'] as $i => $campo ) {
									sv_leads_builder_campo( (int) $i, $campo, $tipos );
								}
								?>
							</div>

							<template id="sv-builder-modelo">
								<?php
								sv_leads_builder_campo(
									'__i__',
									array(
										'chave'    => '',
										'tipo'     => 'text',
										'rotulo'   => '',
										'curto'    => '',
										'ajuda'    => '',
										'exemplo'  => '',
										'mascara'  => '',
										'opcoes'   => array(),
										'obrigado' => false,
										'meta'     => false,
										'tamanho'  => 'meio',
									),
									$tipos
								);
								?>
							</template>

							<div class="sv-builder-add">
								<button type="button" class="sv-btn sv-btn--ghost" id="sv-builder-novo"><?php esc_html_e( '+ Adicionar campo', 'savitri-leads' ); ?></button>
								<p class="sv-help"><?php esc_html_e( 'Campos novos vão para o fim da lista e para a coluna "extra" da planilha.', 'savitri-leads' ); ?></p>
							</div>
						</div>
					</section>
				</main>

				<aside class="sv-side">
					<section class="sv-card sv-builder-preview-card">
						<div class="sv-card__head">
							<h2 class="sv-card__title"><?php esc_html_e( 'Prévia', 'savitri-leads' ); ?></h2>
						</div>
						<div class="sv-card__body">
							<div class="sv-builder-preview">
								<h3 class="sv-bp-titulo" data-espelho="titulo"><?php echo esc_html( $form['titulo'] ); ?></h3>
								<p class="sv-bp-sub" data-espelho="subtitulo"><?php echo esc_html( $form['subtitulo'] ); ?></p>
								<div class="sv-bp-campos" id="sv-bp-campos"></div>
								<button type="button" class="sv-bp-botao" data-espelho="botao" disabled><?php echo esc_html( $form['botao'] ); ?></button>
							</div>
							<p class="sv-help"><?php esc_html_e( 'A prévia mostra os campos reais, com as máscaras funcionando.', 'savitri-leads' ); ?></p>
						</div>
					</section>

					<section class="sv-card">
						<div class="sv-card__head">
							<h2 class="sv-card__title"><?php esc_html_e( 'Como usar', 'savitri-leads' ); ?></h2>
						</div>
						<div class="sv-card__body">
							<p class="sv-side__text"><?php esc_html_e( 'Cole o shortcode na página, no post ou num widget do Elementor:', 'savitri-leads' ); ?></p>
							<code class="sv-code">[savitri_leads]</code>
							<p class="sv-help"><?php esc_html_e( 'Para trocar o título só naquela página:', 'savitri-leads' ); ?></p>
							<pre class="sv-code sv-code--block">[savitri_leads
  titulo="Receba seu diagnóstico"]</pre>
						</div>
					</section>

					<section class="sv-card">
						<div class="sv-card__head">
							<h2 class="sv-card__title"><?php esc_html_e( 'Ações', 'savitri-leads' ); ?></h2>
						</div>
						<div class="sv-card__body">
							<button type="submit" class="sv-btn sv-btn--full"><?php esc_html_e( 'Salvar formulário', 'savitri-leads' ); ?></button>
							<p class="sv-help"><?php esc_html_e( 'Vale na hora, no site inteiro.', 'savitri-leads' ); ?></p>
						</div>
					</section>
				</aside>
			</div>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sv-builder-reset">
			<input type="hidden" name="action" value="sv_leads_form_reset">
			<?php wp_nonce_field( 'sv_leads_form_reset' ); ?>
			<button type="submit" class="sv-btn sv-btn--quiet sv-btn--sm" onclick="return confirm('<?php echo esc_js( __( 'Voltar ao formulário padrão? A definição atual será perdida.', 'savitri-leads' ) ); ?>');">
				<?php esc_html_e( 'Voltar ao padrão', 'savitri-leads' ); ?>
			</button>
		</form>
	</div>
	<?php
}

/**
 * Um bloco de campo no construtor.
 *
 * @param int|string $i     Índice.
 * @param array      $campo Definição.
 * @param array      $tipos Tipos disponíveis.
 * @return void
 */
function sv_leads_builder_campo( $i, $campo, $tipos ) {
	$nome      = 'sv_form[campos][' . $i . ']';
	$tem_opc   = ! empty( $tipos[ $campo['tipo'] ]['options'] );
	$tem_mask  = ! empty( $tipos[ $campo['tipo'] ]['mask'] );
	$tem_ph    = ! empty( $tipos[ $campo['tipo'] ]['placeholder'] );
	$reservada = in_array( $campo['chave'], array( 'name', 'email', 'phone', 'company', 'size', 'interest', 'message' ), true );
	?>
	<div class="sv-builder-item" data-campo="<?php echo esc_attr( (string) $i ); ?>" data-tipo="<?php echo esc_attr( $campo['tipo'] ); ?>">
		<div class="sv-builder-item__topo">
			<span class="sv-builder-item__pega" aria-hidden="true">⠿</span>
			<strong class="sv-builder-item__nome"><?php echo esc_html( '' !== $campo['rotulo'] ? $campo['rotulo'] : __( 'Novo campo', 'savitri-leads' ) ); ?></strong>
			<span class="sv-tag"><?php echo esc_html( $tipos[ $campo['tipo'] ]['label'] ?? $campo['tipo'] ); ?></span>
			<span class="sv-builder-item__acoes">
				<button type="button" class="sv-icon-btn sv-icon-btn--sm" data-acao="subir" title="<?php esc_attr_e( 'Subir', 'savitri-leads' ); ?>" aria-label="<?php esc_attr_e( 'Subir', 'savitri-leads' ); ?>">↑</button>
				<button type="button" class="sv-icon-btn sv-icon-btn--sm" data-acao="descer" title="<?php esc_attr_e( 'Descer', 'savitri-leads' ); ?>" aria-label="<?php esc_attr_e( 'Descer', 'savitri-leads' ); ?>">↓</button>
				<button type="button" class="sv-icon-btn sv-icon-btn--sm sv-icon-btn--perigo" data-acao="remover" title="<?php esc_attr_e( 'Remover', 'savitri-leads' ); ?>" aria-label="<?php esc_attr_e( 'Remover', 'savitri-leads' ); ?>">✕</button>
			</span>
		</div>

		<div class="sv-builder-item__corpo">
			<div class="sv-field">
				<label><?php esc_html_e( 'Rótulo', 'savitri-leads' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $nome ); ?>[rotulo]" value="<?php echo esc_attr( $campo['rotulo'] ); ?>" data-campo-rotulo>
			</div>

			<div class="sv-field">
				<label><?php esc_html_e( 'Tipo', 'savitri-leads' ); ?></label>
				<select name="<?php echo esc_attr( $nome ); ?>[tipo]" data-campo-tipo>
					<?php foreach ( $tipos as $chave => $t ) : ?>
						<option value="<?php echo esc_attr( $chave ); ?>" <?php selected( $campo['tipo'], $chave ); ?>><?php echo esc_html( $t['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="sv-field" data-linha="exemplo" <?php echo $tem_ph ? '' : 'hidden'; ?>>
				<label><?php esc_html_e( 'Texto de exemplo', 'savitri-leads' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $nome ); ?>[exemplo]" value="<?php echo esc_attr( $campo['exemplo'] ); ?>">
			</div>

			<div class="sv-field" data-linha="mascara" <?php echo $tem_mask ? '' : 'hidden'; ?>>
				<label><?php esc_html_e( 'Máscara', 'savitri-leads' ); ?></label>
				<select name="<?php echo esc_attr( $nome ); ?>[mascara]">
					<?php foreach ( sv_leads_mask_types() as $mv => $ml ) : ?>
						<option value="<?php echo esc_attr( $mv ); ?>" <?php selected( $campo['mascara'], $mv ); ?>><?php echo esc_html( $ml ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="sv-field sv-field--full" data-linha="opcoes" <?php echo $tem_opc ? '' : 'hidden'; ?>>
				<label><?php esc_html_e( 'Opções', 'savitri-leads' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $nome ); ?>[opcoes_txt]" value="<?php echo esc_attr( implode( ', ', (array) $campo['opcoes'] ) ); ?>" placeholder="<?php esc_attr_e( 'Opção 1, Opção 2, Opção 3', 'savitri-leads' ); ?>">
				<p class="sv-help"><?php esc_html_e( 'Separadas por vírgula.', 'savitri-leads' ); ?></p>
			</div>

			<div class="sv-field sv-field--full">
				<label><?php esc_html_e( 'Texto de ajuda', 'savitri-leads' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $nome ); ?>[ajuda]" value="<?php echo esc_attr( $campo['ajuda'] ); ?>" placeholder="<?php esc_attr_e( 'Opcional, aparece embaixo do campo', 'savitri-leads' ); ?>">
			</div>

			<div class="sv-field">
				<label><?php esc_html_e( 'Tamanho', 'savitri-leads' ); ?></label>
				<select name="<?php echo esc_attr( $nome ); ?>[tamanho]">
					<option value="meio" <?php selected( $campo['tamanho'], 'meio' ); ?>><?php esc_html_e( 'Meia largura', 'savitri-leads' ); ?></option>
					<option value="cheio" <?php selected( $campo['tamanho'], 'cheio' ); ?>><?php esc_html_e( 'Largura total', 'savitri-leads' ); ?></option>
				</select>
			</div>

			<div class="sv-field sv-builder-item__checks">
				<label class="inline-check">
					<input type="checkbox" name="<?php echo esc_attr( $nome ); ?>[obrigado]" value="1" <?php checked( ! empty( $campo['obrigado'] ) ); ?>>
					<?php esc_html_e( 'Obrigatório', 'savitri-leads' ); ?>
				</label>

				<?php if ( $reservada ) : ?>
					<input type="hidden" name="<?php echo esc_attr( $nome ); ?>[chave]" value="<?php echo esc_attr( $campo['chave'] ); ?>">
					<input type="hidden" name="<?php echo esc_attr( $nome ); ?>[meta]" value="1">
					<span class="sv-tag sv-tag--fixo" title="<?php esc_attr_e( 'Coluna da planilha', 'savitri-leads' ); ?>"><?php esc_html_e( 'Coluna da planilha', 'savitri-leads' ); ?></span>
				<?php else : ?>
					<label class="inline-check">
						<input type="checkbox" name="<?php echo esc_attr( $nome ); ?>[meta]" value="1" <?php checked( ! empty( $campo['meta'] ) ); ?>>
						<?php esc_html_e( 'Coluna própria na planilha', 'savitri-leads' ); ?>
					</label>
				<?php endif; ?>
			</div>

			<div class="sv-field sv-field--full">
				<label><?php esc_html_e( 'Nome curto (cabeçalho da planilha)', 'savitri-leads' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $nome ); ?>[curto]" value="<?php echo esc_attr( $campo['curto'] ); ?>">
			</div>
		</div>
	</div>
	<?php
}
