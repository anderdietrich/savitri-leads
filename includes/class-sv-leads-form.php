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
 * Renderiza o formulário. Use com o shortcode [savitri_leads].
 *
 * @param array $atts Atributos.
 * @return string HTML.
 */
function sv_leads_form_html( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'source'   => 'planilhas-inteligentes',
			'titulo'   => __( 'Diagnóstico financeiro gratuito', 'savitri-leads' ),
			'subtitulo' => __( 'Preencha os dados e receba em até 5 dias a análise de 1 indicador do seu negócio.', 'savitri-leads' ),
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
			<h3 class="sv-lead__title"><?php echo esc_html( $atts['titulo'] ); ?></h3>
			<p class="sv-lead__sub"><?php echo esc_html( $atts['subtitulo'] ); ?></p>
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

		<form class="sv-lead__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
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

			<?php foreach ( $fields as $key => $field ) : ?>
				<?php
				$id       = 'sv-lead-' . $key;
				$required = ! empty( $field['required'] );
				$classes  = 'sv-lead__field';

				if ( 'textarea' === $field['type'] ) {
					$classes .= ' sv-lead__field--full';
				}
				?>
				<p class="<?php echo esc_attr( $classes ); ?>">
					<label for="<?php echo esc_attr( $id ); ?>">
						<?php echo esc_html( $field['label'] ); ?>
						<?php if ( $required ) : ?>
							<span class="sv-lead__req" aria-hidden="true">*</span>
						<?php endif; ?>
					</label>

					<?php if ( 'select' === $field['type'] ) : ?>
						<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" <?php echo $required ? 'required' : ''; ?>>
							<option value=""><?php esc_html_e( 'Selecione…', 'savitri-leads' ); ?></option>
							<?php foreach ( $field['options'] as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php elseif ( 'textarea' === $field['type'] ) : ?>
						<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" rows="4" maxlength="<?php echo esc_attr( (string) $field['max'] ); ?>" <?php echo $required ? 'required' : ''; ?>></textarea>
					<?php else : ?>
						<input
							type="<?php echo esc_attr( $field['type'] ); ?>"
							id="<?php echo esc_attr( $id ); ?>"
							name="<?php echo esc_attr( $key ); ?>"
							maxlength="<?php echo esc_attr( (string) ( $field['max'] ?? 200 ) ); ?>"
							<?php echo $required ? 'required' : ''; ?>
							<?php echo 'tel' === $field['type'] ? 'inputmode="tel" autocomplete="tel"' : ''; ?>
							<?php echo 'email' === $field['type'] ? 'autocomplete="email"' : ''; ?>
							<?php echo 'name' === $key ? 'autocomplete="name"' : ''; ?>
						>
					<?php endif; ?>

					<?php if ( ! empty( $field['help'] ) ) : ?>
						<span class="sv-lead__help"><?php echo esc_html( $field['help'] ); ?></span>
					<?php endif; ?>
				</p>
			<?php endforeach; ?>

			<div class="sv-lead__actions">
				<button type="submit" class="sv-lead__submit"><?php esc_html_e( 'Quero meu diagnóstico gratuito', 'savitri-leads' ); ?></button>
				<p class="sv-lead__privacy"><?php esc_html_e( 'Seus dados ficam só com a Savitri. Sem spam, contato técnico e confidencial.', 'savitri-leads' ); ?></p>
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
}
add_action( 'wp_enqueue_scripts', 'sv_leads_styles' );
