<?php
/**
 * Marcação do formulário (shortcode) e estilos.
 *
 * @package savitri-leads
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL da página atual, sem os parâmetros do próprio formulário.
 *
 * Sem isso, o retorno depois do envio carregaria ?lead=ok de novo.
 *
 * @return string
 */
function sv_leads_current_url() {
	$url = '';

	if ( is_singular() ) {
		$url = (string) get_permalink();
	}

	if ( '' === $url ) {
		$url = home_url( add_query_arg( array() ) );
	}

	$url = strtok( $url, '?' );

	return false === $url ? home_url( '/' ) : $url;
}

/**
 * Um campo do formulário.
 *
 * @param string $key   Chave.
 * @param array  $field Definição.
 * @return string HTML.
 */
function sv_leads_field_html( $key, $field ) {
	$id       = 'sv-lead-' . $key;
	$required = ! empty( $field['required'] );
	$req_attr = $required ? ' required' : '';
	$classes  = 'sv-lead__field';

	if ( 'textarea' === $field['type'] || 'full' === ( $field['size'] ?? '' ) || 'cheio' === ( $field['size'] ?? '' ) ) {
		$classes .= ' sv-lead__field--full';
	}

	$name     = $key;
	$mask     = (string) ( $field['mask'] ?? '' );
	$ph       = (string) ( $field['ph'] ?? '' );
	$ph_attr  = '' !== $ph ? ' placeholder="' . esc_attr( $ph ) . '"' : '';
	$mask_attr = '' !== $mask ? ' data-mask="' . esc_attr( $mask ) . '"' : '';

	ob_start();
	?>
	<p class="<?php echo esc_attr( $classes ); ?>">
		<?php if ( 'checkbox' !== $field['type'] ) : ?>
			<label for="<?php echo esc_attr( $id ); ?>">
				<?php echo esc_html( $field['label'] ); ?>
				<?php if ( $required ) : ?>
					<span class="sv-lead__req" aria-hidden="true">*</span>
				<?php endif; ?>
			</label>
		<?php endif; ?>

		<?php
		switch ( $field['type'] ) {
			case 'select':
				?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"<?php echo $req_attr; // phpcs:ignore ?>>
					<option value=""><?php esc_html_e( 'Selecione…', 'savitri-leads' ); ?></option>
					<?php foreach ( $field['options'] as $valor => $rotulo ) : ?>
						<option value="<?php echo esc_attr( $valor ); ?>"><?php echo esc_html( $rotulo ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php
				break;

			case 'radio':
				?>
				<span class="sv-lead__opcoes">
					<?php foreach ( $field['options'] as $valor => $rotulo ) : ?>
						<label class="sv-lead__opcao">
							<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $valor ); ?>"<?php echo $required ? ' required' : ''; // phpcs:ignore ?>>
							<?php echo esc_html( $rotulo ); ?>
						</label>
					<?php endforeach; ?>
				</span>
				<?php
				break;

			case 'checkbox-group':
				?>
				<span class="sv-lead__opcoes">
					<?php foreach ( $field['options'] as $valor => $rotulo ) : ?>
						<label class="sv-lead__opcao">
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[]" value="<?php echo esc_attr( $valor ); ?>">
							<?php echo esc_html( $rotulo ); ?>
						</label>
					<?php endforeach; ?>
				</span>
				<?php
				break;

			case 'checkbox':
				?>
				<label class="sv-lead__opcao sv-lead__opcao--aceite" for="<?php echo esc_attr( $id ); ?>">
					<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1"<?php echo $req_attr; // phpcs:ignore ?>>
					<span>
						<?php echo esc_html( $field['label'] ); ?>
						<?php if ( $required ) : ?><span class="sv-lead__req" aria-hidden="true">*</span><?php endif; ?>
					</span>
				</label>
				<?php
				break;

			case 'textarea':
				?>
				<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="4" maxlength="<?php echo esc_attr( (string) ( $field['max'] ?? 2000 ) ); ?>"<?php echo $ph_attr . $req_attr; // phpcs:ignore ?>></textarea>
				<?php
				break;

			case 'tel':
			case 'phone':
				?>
				<input type="tel" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" inputmode="tel" autocomplete="tel" maxlength="<?php echo esc_attr( (string) ( $field['max'] ?? 40 ) ); ?>"<?php echo $ph_attr . $mask_attr . $req_attr; // phpcs:ignore ?>>
				<?php
				break;

			case 'email':
				?>
				<input type="email" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" autocomplete="email" maxlength="<?php echo esc_attr( (string) ( $field['max'] ?? 180 ) ); ?>"<?php echo $ph_attr . $req_attr; // phpcs:ignore ?>>
				<?php
				break;

			default:
				$tipo_html = in_array( $field['type'], array( 'text', 'number', 'date', 'url' ), true ) ? $field['type'] : 'text';
				$extra     = 'number' === $tipo_html ? ' inputmode="numeric"' : '';
				$extra    .= 'url' === $tipo_html ? ' inputmode="url"' : '';
				$extra    .= 'name' === $key ? ' autocomplete="name"' : '';
				?>
				<input type="<?php echo esc_attr( $tipo_html ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" maxlength="<?php echo esc_attr( (string) ( $field['max'] ?? 190 ) ); ?>"<?php echo $ph_attr . $mask_attr . $req_attr . $extra; // phpcs:ignore ?>>
				<?php
		}
		?>

		<?php if ( ! empty( $field['help'] ) ) : ?>
			<span class="sv-lead__help"><?php echo esc_html( $field['help'] ); ?></span>
		<?php endif; ?>
	</p>
	<?php
	return (string) ob_get_clean();
}

/**
 * Renderiza o formulário. Use com o shortcode [savitri_leads].
 *
 * Os textos vêm da tela "Formulário". Os atributos do shortcode continuam
 * valendo para sobrescrever só aquela página.
 *
 * @param array $atts Atributos.
 * @return string HTML.
 */
function sv_leads_form_html( $atts = array() ) {
	$form = sv_leads_get_form();

	$atts = shortcode_atts(
		array(
			'source'    => 'planilhas-inteligentes',
			'titulo'    => $form['titulo'],
			'subtitulo' => $form['subtitulo'],
			'botao'     => $form['botao'],
		),
		$atts,
		'savitri_leads'
	);

	$status = isset( $_GET['lead'] ) ? sanitize_key( wp_unslash( $_GET['lead'] ) ) : '';
	$back   = sv_leads_current_url();
	$fields = sv_leads_fields();

	ob_start();
	?>
	<div class="sv-lead" id="formulario">
		<div class="sv-lead__head">
			<?php if ( '' !== (string) $atts['titulo'] ) : ?>
				<h3 class="sv-lead__title"><?php echo esc_html( $atts['titulo'] ); ?></h3>
			<?php endif; ?>
			<?php if ( '' !== (string) $atts['subtitulo'] ) : ?>
				<p class="sv-lead__sub"><?php echo esc_html( $atts['subtitulo'] ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( 'ok' === $status ) : ?>
			<div class="sv-lead__msg sv-lead__msg--ok" role="status">
				<strong><?php esc_html_e( 'Recebemos seus dados.', 'savitri-leads' ); ?></strong>
				<?php esc_html_e( 'Em até 5 dias úteis alguém da Savitri entra em contato pelo e-mail ou WhatsApp informado.', 'savitri-leads' ); ?>
			</div>
		<?php elseif ( 'invalido' === $status ) : ?>
			<div class="sv-lead__msg sv-lead__msg--erro" role="alert"><?php esc_html_e( 'Confira os campos destacados e envie de novo.', 'savitri-leads' ); ?></div>
		<?php elseif ( 'limite' === $status ) : ?>
			<div class="sv-lead__msg sv-lead__msg--erro" role="alert"><?php esc_html_e( 'Muitos envios em pouco tempo. Tente de novo em alguns minutos.', 'savitri-leads' ); ?></div>
		<?php elseif ( 'erro' === $status ) : ?>
			<div class="sv-lead__msg sv-lead__msg--erro" role="alert"><?php esc_html_e( 'Não conseguimos registrar agora. Tente novamente ou fale com a gente pelo WhatsApp.', 'savitri-leads' ); ?></div>
		<?php endif; ?>

		<form class="sv-lead__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate data-sv-leads-form>
			<input type="hidden" name="action" value="sv_leads_submit">
			<input type="hidden" name="sv_leads_form" value="1">
			<input type="hidden" name="sv_leads_redirect" value="<?php echo esc_url( $back ); ?>">
			<input type="hidden" name="sv_leads_source" value="<?php echo esc_attr( $atts['source'] ); ?>">
			<input type="hidden" name="sv_leads_page" value="<?php echo esc_url( $back ); ?>">
			<?php wp_nonce_field( 'sv_leads_submit', 'sv_leads_nonce' ); ?>

			<p class="sv-lead__hp" aria-hidden="true">
				<label for="sv-leads-website"><?php esc_html_e( 'Não preencha este campo', 'savitri-leads' ); ?></label>
				<input type="text" id="sv-leads-website" name="sv_leads_website" value="" tabindex="-1" autocomplete="off">
			</p>

			<?php
			foreach ( $fields as $key => $field ) {
				echo sv_leads_field_html( $key, $field ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- já escapado dentro.
			}
			?>

			<div class="sv-lead__actions">
				<button type="submit" class="sv-lead__submit"><?php echo esc_html( '' !== (string) $atts['botao'] ? $atts['botao'] : __( 'Enviar', 'savitri-leads' ) ); ?></button>
				<?php if ( '' !== (string) $form['aviso'] ) : ?>
					<p class="sv-lead__privacy"><?php echo esc_html( $form['aviso'] ); ?></p>
				<?php endif; ?>
			</div>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'savitri_leads', 'sv_leads_form_html' );

/**
 * Estilos do formulário.
 *
 * @return void
 */
function sv_leads_styles() {
	// Só carrega onde o formulário realmente aparece.
	$needs = is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_the_ID() ), 'savitri_leads' );

	if ( ! apply_filters( 'sv_leads_enqueue_styles', $needs ) ) {
		return;
	}

	wp_enqueue_style(
		'sv-leads',
		SV_LEADS_URL . 'assets/leads.css',
		array(),
		SV_LEADS_VERSION
	);

	wp_enqueue_script(
		'sv-leads-mask',
		SV_LEADS_URL . 'assets/masks.js',
		array(),
		SV_LEADS_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'sv_leads_styles' );
