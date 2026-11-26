<?php
/**
 * A planilha de leads dentro do wp-admin.
 *
 * @package savitri-leads
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menu principal.
 *
 * @return void
 */
function sv_leads_admin_menu() {
	add_menu_page(
		__( 'Leads', 'savitri-leads' ),
		__( 'Leads', 'savitri-leads' ),
		'manage_options',
		'sv-leads',
		'sv_leads_render_list',
		'dashicons-list-view',
		26
	);

	add_submenu_page(
		'sv-leads',
		__( 'Todos os leads', 'savitri-leads' ),
		__( 'Todos os leads', 'savitri-leads' ),
		'manage_options',
		'sv-leads',
		'sv_leads_render_list'
	);

	add_submenu_page(
		'sv-leads',
		__( 'Configurações', 'savitri-leads' ),
		__( 'Configurações', 'savitri-leads' ),
		'manage_options',
		'sv-leads-settings',
		'sv_leads_render_settings'
	);
}
add_action( 'admin_menu', 'sv_leads_admin_menu' );

/**
 * Registra a option do e-mail.
 *
 * @return void
 */
function sv_leads_register_settings() {
	register_setting(
		'sv_leads',
		'sv_leads_email',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_email',
			'default'           => 'contato@savitribc.com.br',
		)
	);
}
add_action( 'admin_init', 'sv_leads_register_settings' );

/**
 * URL da tela de leads com filtros.
 *
 * @param array $args Argumentos de query.
 * @return string
 */
function sv_leads_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'sv-leads' ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Ações de escrita (situação, anotação, exclusão, exportação).
 *
 * @return void
 */
function sv_leads_admin_actions() {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$action = isset( $_GET['sv_action'] ) ? sanitize_key( wp_unslash( $_GET['sv_action'] ) ) : '';

	if ( '' === $action ) {
		return;
	}

	$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'sv_leads_' . $action ) ) {
		wp_die( esc_html__( 'Link expirado. Volte à lista e tente de novo.', 'savitri-leads' ), 403 );
	}

	$id = isset( $_GET['lead'] ) ? absint( $_GET['lead'] ) : 0;

	switch ( $action ) {
		case 'delete':
			SV_Leads_Store::delete( $id );
			wp_safe_redirect( add_query_arg( 'sv_msg', 'deleted', sv_leads_url() ) );
			exit;

		case 'status':
			$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
			$lead   = SV_Leads_Store::get( $id );

			if ( $lead && SV_Leads_Store::update_status( $id, $status, (string) $lead->notes ) ) {
				wp_safe_redirect( add_query_arg( 'sv_msg', 'status', sv_leads_url() ) );
				exit;
			}

			wp_safe_redirect( add_query_arg( 'sv_msg', 'error', sv_leads_url() ) );
			exit;

		case 'export':
			sv_leads_export_csv();
			break;
	}
}
add_action( 'admin_init', 'sv_leads_admin_actions' );

/**
 * Salva a anotação de um lead (POST).
 *
 * @return void
 */
function sv_leads_save_notes() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sem permissão.', 'savitri-leads' ), 403 );
	}

	check_admin_referer( 'sv_leads_notes' );

	$id    = isset( $_POST['lead_id'] ) ? absint( $_POST['lead_id'] ) : 0;
	$notes = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';
	$lead  = SV_Leads_Store::get( $id );

	if ( $lead ) {
		SV_Leads_Store::update_status( $id, (string) $lead->status, $notes );
	}

	wp_safe_redirect( add_query_arg( 'sv_msg', 'notes', sv_leads_url( array( 'lead' => $id ) ) ) );
	exit;
}
add_action( 'admin_post_sv_leads_notes', 'sv_leads_save_notes' );

/**
 * Exporta os leads filtrados em CSV.
 *
 * @return void
 */
function sv_leads_export_csv() {
	check_admin_referer( 'sv_leads_export' );

	$filters = array(
		's'      => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
		'status' => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '',
		'from'   => isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '',
		'to'     => isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '',
	);

	$rows = SV_Leads_Store::all( $filters );
	$file = 'leads-savitri-' . wp_date( 'Y-m-d-His' ) . '.csv';

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $file . '"' );

	$out = fopen( 'php://output', 'w' );

	// BOM para o Excel abrir os acentos certo.
	fwrite( $out, "\xEF\xBB\xBF" );

	fputcsv(
		$out,
		array(
			__( 'Data', 'savitri-leads' ),
			__( 'Nome', 'savitri-leads' ),
			__( 'E-mail', 'savitri-leads' ),
			__( 'WhatsApp', 'savitri-leads' ),
			__( 'Empresa', 'savitri-leads' ),
			__( 'Faturamento', 'savitri-leads' ),
			__( 'Interesse', 'savitri-leads' ),
			__( 'Mensagem', 'savitri-leads' ),
			__( 'Situação', 'savitri-leads' ),
			__( 'Anotações', 'savitri-leads' ),
			__( 'Origem', 'savitri-leads' ),
			__( 'Página', 'savitri-leads' ),
			__( 'IP', 'savitri-leads' ),
		),
		';'
	);

	$statuses = SV_Leads_Store::statuses();

	foreach ( $rows as $row ) {
		fputcsv(
			$out,
			array(
				SV_Leads_Store::local_date( (string) $row->created_at ),
				(string) $row->name,
				(string) $row->email,
				(string) $row->phone,
				(string) $row->company,
				sv_leads_option_label( 'size', (string) $row->size ),
				sv_leads_option_label( 'interest', (string) $row->interest ),
				(string) $row->message,
				$statuses[ (string) $row->status ] ?? (string) $row->status,
				(string) $row->notes,
				(string) $row->source,
				(string) $row->page_url,
				(string) $row->ip,
			),
			';'
		);
	}

	fclose( $out );
	exit;
}

/**
 * Estilos da tela de leads.
 *
 * @param string $hook Hook da tela.
 * @return void
 */
function sv_leads_admin_assets( $hook ) {
	$pages = array( 'toplevel_page_sv-leads', 'leads_page_sv-leads-settings' );

	if ( ! in_array( $hook, $pages, true ) ) {
		return;
	}

	wp_enqueue_style( 'sv-leads', SV_LEADS_URL . 'assets/leads.css', array(), SV_LEADS_VERSION );
	wp_enqueue_style( 'sv-leads-admin', SV_LEADS_URL . 'assets/admin.css', array( 'sv-leads' ), SV_LEADS_VERSION );
}
add_action( 'admin_enqueue_scripts', 'sv_leads_admin_assets' );

/**
 * A tela principal: cartões, filtros e a planilha.
 *
 * @return void
 */
function sv_leads_render_list() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$filters = array(
		's'      => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
		'status' => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '',
		'from'   => isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '',
		'to'     => isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '',
	);

	$per_page  = 25;
	$page      = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$total     = SV_Leads_Store::count( $filters );
	$pages     = max( 1, (int) ceil( $total / $per_page ) );
	$rows      = SV_Leads_Store::query( array_merge( $filters, array( 'per_page' => $per_page, 'page' => $page ) ) );
	$counts    = SV_Leads_Store::counts_by_status();
	$statuses  = SV_Leads_Store::statuses();
	$msg       = isset( $_GET['sv_msg'] ) ? sanitize_key( wp_unslash( $_GET['sv_msg'] ) ) : '';
	$single_id = isset( $_GET['lead'] ) ? absint( $_GET['lead'] ) : 0;
	$single    = $single_id ? SV_Leads_Store::get( $single_id ) : null;
	?>
	<div class="wrap sv-leads-admin">

		<h1 class="wp-heading-inline"><?php esc_html_e( 'Leads', 'savitri-leads' ); ?></h1>
		<a href="<?php echo esc_url( sv_leads_url( array( 'sv_action' => 'export', '_wpnonce' => wp_create_nonce( 'sv_leads_export' ) ) + $filters ) ); ?>" class="page-title-action"><?php esc_html_e( 'Exportar CSV', 'savitri-leads' ); ?></a>
		<hr class="wp-header-end">

		<?php if ( 'deleted' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Lead apagado.', 'savitri-leads' ); ?></p></div>
		<?php elseif ( 'status' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Situação atualizada.', 'savitri-leads' ); ?></p></div>
		<?php elseif ( 'notes' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Anotação salva.', 'savitri-leads' ); ?></p></div>
		<?php elseif ( 'error' === $msg ) : ?>
			<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Não foi possível atualizar. Tente de novo.', 'savitri-leads' ); ?></p></div>
		<?php endif; ?>

		<ul class="sv-cards">
			<?php foreach ( $statuses as $key => $label ) : ?>
				<li class="sv-card<?php echo $filters['status'] === $key ? ' is-active' : ''; ?>">
					<a href="<?php echo esc_url( sv_leads_url( array( 'status' => $filters['status'] === $key ? '' : $key ) ) ); ?>">
						<span class="sv-card__num"><?php echo esc_html( number_format_i18n( $counts[ $key ] ?? 0 ) ); ?></span>
						<span class="sv-card__label"><?php echo esc_html( $label ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
			<li class="sv-card sv-card--total">
				<a href="<?php echo esc_url( sv_leads_url() ); ?>">
					<span class="sv-card__num"><?php echo esc_html( number_format_i18n( array_sum( $counts ) ) ); ?></span>
					<span class="sv-card__label"><?php esc_html_e( 'Total de leads', 'savitri-leads' ); ?></span>
				</a>
			</li>
		</ul>

		<form method="get" class="sv-filters">
			<input type="hidden" name="page" value="sv-leads">
			<?php if ( $filters['status'] ) : ?>
				<input type="hidden" name="status" value="<?php echo esc_attr( $filters['status'] ); ?>">
			<?php endif; ?>
			<p class="sv-filters__row">
				<label class="screen-reader-text" for="sv-s"><?php esc_html_e( 'Buscar', 'savitri-leads' ); ?></label>
				<input type="search" id="sv-s" name="s" value="<?php echo esc_attr( $filters['s'] ); ?>" placeholder="<?php esc_attr_e( 'Nome, e-mail, empresa ou telefone', 'savitri-leads' ); ?>">
				<label class="sv-filters__date">
					<span><?php esc_html_e( 'De', 'savitri-leads' ); ?></span>
					<input type="date" name="from" value="<?php echo esc_attr( $filters['from'] ); ?>">
				</label>
				<label class="sv-filters__date">
					<span><?php esc_html_e( 'Até', 'savitri-leads' ); ?></span>
					<input type="date" name="to" value="<?php echo esc_attr( $filters['to'] ); ?>">
				</label>
				<button type="submit" class="button"><?php esc_html_e( 'Filtrar', 'savitri-leads' ); ?></button>
				<?php if ( $filters['s'] || $filters['from'] || $filters['to'] || $filters['status'] ) : ?>
					<a href="<?php echo esc_url( sv_leads_url() ); ?>" class="button-link"><?php esc_html_e( 'Limpar', 'savitri-leads' ); ?></a>
				<?php endif; ?>
			</p>
		</form>

		<?php if ( $single ) : ?>
			<?php sv_leads_render_detail( $single ); ?>
		<?php endif; ?>

		<p class="sv-count">
			<?php
			printf(
				/* translators: %s: quantidade de leads */
				esc_html( _n( '%s lead encontrado', '%s leads encontrados', $total, 'savitri-leads' ) ),
				esc_html( number_format_i18n( $total ) )
			);
			?>
		</p>

		<table class="wp-list-table widefat fixed striped sv-table">
			<thead>
				<tr>
					<th class="sv-col-date"><?php esc_html_e( 'Data', 'savitri-leads' ); ?></th>
					<th><?php esc_html_e( 'Nome', 'savitri-leads' ); ?></th>
					<th><?php esc_html_e( 'Contato', 'savitri-leads' ); ?></th>
					<th><?php esc_html_e( 'Empresa', 'savitri-leads' ); ?></th>
					<th><?php esc_html_e( 'Interesse', 'savitri-leads' ); ?></th>
					<th class="sv-col-status"><?php esc_html_e( 'Situação', 'savitri-leads' ); ?></th>
					<th class="sv-col-actions"><?php esc_html_e( 'Ações', 'savitri-leads' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr>
					<td colspan="7" class="sv-empty">
						<?php esc_html_e( 'Nenhum lead ainda. Quando alguém preencher o formulário, aparece aqui.', 'savitri-leads' ); ?>
					</td>
				</tr>
			<?php else : ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td class="sv-col-date"><?php echo esc_html( SV_Leads_Store::local_date( (string) $row->created_at ) ); ?></td>
						<td>
							<strong>
								<a href="<?php echo esc_url( sv_leads_url( array( 'lead' => (int) $row->id ) ) ); ?>"><?php echo esc_html( (string) $row->name ); ?></a>
							</strong>
						</td>
						<td>
							<a href="mailto:<?php echo esc_attr( (string) $row->email ); ?>"><?php echo esc_html( (string) $row->email ); ?></a><br>
							<span class="sv-muted"><?php echo esc_html( (string) $row->phone ); ?></span>
						</td>
						<td><?php echo esc_html( (string) $row->company ); ?></td>
						<td><?php echo esc_html( sv_leads_option_label( 'interest', (string) $row->interest ) ); ?></td>
						<td class="sv-col-status">
							<span class="sv-pill sv-pill--<?php echo esc_attr( (string) $row->status ); ?>"><?php echo esc_html( $statuses[ (string) $row->status ] ?? (string) $row->status ); ?></span>
						</td>
						<td class="sv-col-actions">
							<a href="<?php echo esc_url( sv_leads_url( array( 'lead' => (int) $row->id ) ) ); ?>"><?php esc_html_e( 'Abrir', 'savitri-leads' ); ?></a>
							<span aria-hidden="true">·</span>
							<a class="sv-danger" href="<?php echo esc_url( sv_leads_url( array( 'sv_action' => 'delete', 'lead' => (int) $row->id, '_wpnonce' => wp_create_nonce( 'sv_leads_delete' ) ) ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Apagar este lead? Não dá para desfazer.', 'savitri-leads' ) ); ?>');"><?php esc_html_e( 'Apagar', 'savitri-leads' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>

		<?php if ( $pages > 1 ) : ?>
			<div class="tablenav bottom">
				<div class="tablenav-pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%' ),
								'format'    => '',
								'current'   => $page,
								'total'     => $pages,
								'prev_text' => '‹',
								'next_text' => '›',
							)
						)
					);
					?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Detalhe de um lead: tudo que ele enviou, situação e anotação.
 *
 * @param object $lead Lead.
 * @return void
 */
function sv_leads_render_detail( $lead ) {
	$statuses = SV_Leads_Store::statuses();
	$fields   = sv_leads_fields();
	?>
	<div class="sv-detail">
		<div class="sv-detail__head">
			<div>
				<h2 class="sv-detail__title"><?php echo esc_html( (string) $lead->name ); ?></h2>
				<p class="sv-detail__meta">
					<?php echo esc_html( (string) $lead->company ); ?> ·
					<?php echo esc_html( SV_Leads_Store::local_date( (string) $lead->created_at ) ); ?> ·
					<?php echo esc_html( (string) $lead->source ); ?>
				</p>
			</div>
			<a href="<?php echo esc_url( sv_leads_url() ); ?>" class="button"><?php esc_html_e( 'Fechar', 'savitri-leads' ); ?></a>
		</div>

		<div class="sv-detail__grid">
			<div class="sv-detail__data">
				<dl>
					<?php foreach ( $fields as $key => $field ) : ?>
						<?php
						$value = (string) ( $lead->$key ?? '' );

						if ( 'size' === $key || 'interest' === $key ) {
							$value = sv_leads_option_label( $key, $value );
						}

						if ( '' === $value ) {
							continue;
						}
						?>
						<dt><?php echo esc_html( sv_leads_admin_label( $key ) ); ?></dt>
						<dd>
							<?php if ( 'email' === $key ) : ?>
								<a href="mailto:<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $value ); ?></a>
							<?php elseif ( 'phone' === $key ) : ?>
								<a href="https://wa.me/55<?php echo esc_attr( preg_replace( '/\D/', '', $value ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $value ); ?></a>
							<?php else : ?>
								<?php echo nl2br( esc_html( $value ) ); ?>
							<?php endif; ?>
						</dd>
					<?php endforeach; ?>
					<?php if ( $lead->page_url ) : ?>
						<dt><?php esc_html_e( 'Página', 'savitri-leads' ); ?></dt>
						<dd><a href="<?php echo esc_url( (string) $lead->page_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( (string) $lead->page_url ); ?></a></dd>
					<?php endif; ?>
				</dl>
			</div>

			<div class="sv-detail__side">
				<p class="sv-detail__label"><?php esc_html_e( 'Situação', 'savitri-leads' ); ?></p>
				<p>
					<?php foreach ( $statuses as $key => $label ) : ?>
						<a class="sv-pill sv-pill--<?php echo esc_attr( $key ); ?><?php echo (string) $lead->status === $key ? ' is-active' : ''; ?>"
							href="<?php echo esc_url( sv_leads_url( array( 'sv_action' => 'status', 'lead' => (int) $lead->id, 'status' => $key, '_wpnonce' => wp_create_nonce( 'sv_leads_status' ) ) ) ); ?>">
							<?php echo esc_html( $label ); ?>
						</a>
					<?php endforeach; ?>
				</p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sv-detail__notes">
					<input type="hidden" name="action" value="sv_leads_notes">
					<input type="hidden" name="lead_id" value="<?php echo esc_attr( (string) $lead->id ); ?>">
					<?php wp_nonce_field( 'sv_leads_notes' ); ?>
					<label for="sv-notes" class="sv-detail__label"><?php esc_html_e( 'Anotações internas', 'savitri-leads' ); ?></label>
					<textarea id="sv-notes" name="notes" rows="5" placeholder="<?php esc_attr_e( 'Ligação feita, proposta enviada…', 'savitri-leads' ); ?>"><?php echo esc_textarea( (string) $lead->notes ); ?></textarea>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Salvar anotação', 'savitri-leads' ); ?></button>
				</form>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Tela de configurações.
 *
 * @return void
 */
function sv_leads_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$log = get_option( 'sv_leads_log', array() );
	?>
	<div class="wrap sv-leads-admin">
		<h1><?php esc_html_e( 'Configurações dos leads', 'savitri-leads' ); ?></h1>

		<form method="post" action="options.php">
			<?php settings_fields( 'sv_leads' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sv_leads_email"><?php esc_html_e( 'E-mail que recebe cada lead', 'savitri-leads' ); ?></label></th>
					<td>
						<input type="email" id="sv_leads_email" name="sv_leads_email" class="regular-text" value="<?php echo esc_attr( sv_leads_notify_email() ); ?>">
						<p class="description"><?php esc_html_e( 'Enviado pelo Resend, que já está ativo no site. O lead fica salvo na planilha do WordPress mesmo se o e-mail falhar.', 'savitri-leads' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Como usar o formulário', 'savitri-leads' ); ?></h2>
		<p><?php esc_html_e( 'Cole o shortcode abaixo em qualquer página, post ou widget de shortcode do Elementor:', 'savitri-leads' ); ?></p>
		<p><code>[savitri_leads]</code></p>
		<p class="description"><?php esc_html_e( 'Parâmetros opcionais: source="nome-da-origem", titulo="...", subtitulo="..."', 'savitri-leads' ); ?></p>

		<h2><?php esc_html_e( 'Últimos envios', 'savitri-leads' ); ?></h2>
		<?php if ( ! $log ) : ?>
			<p><?php esc_html_e( 'Nada registrado ainda.', 'savitri-leads' ); ?></p>
		<?php else : ?>
			<pre class="sv-log"><?php echo esc_html( implode( "\n", (array) $log ) ); ?></pre>
		<?php endif; ?>
	</div>
	<?php
}
