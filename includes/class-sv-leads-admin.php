<?php
/**
 * A planilha de leads dentro do wp-admin.
 *
 * A marcação usa a mesma linguagem visual do painel do Savitri Bridge:
 * hero escuro, pills de estado, cards e tabela limpa, tudo escopado em .sv-app.
 *
 * @package savitri-leads
 */

defined( 'ABSPATH' ) || exit;

/**
 * O menu pai "Savitri", compartilhado pelos plugins próprios.
 *
 * Leads, Access e Bridge vivem sob um menu só. Cada plugin registra o pai
 * apenas se ele ainda não existir: o primeiro a carregar cria, os outros
 * acrescentam os próprios itens.
 *
 * @return string Slug do menu pai.
 */
function sv_leads_parent_slug() {
	return 'savitri';
}

/**
 * Registra o pai se nenhum dos plugins ainda o criou.
 *
 * @return void
 */
function sv_leads_register_parent() {
	$slug = sv_leads_parent_slug();

	if ( ! empty( $GLOBALS['sv_savitri_parent'] ) ) {
		return;
	}

	// Outro plugin pode ter registrado antes sem deixar a marca.
	global $menu;

	if ( is_array( $menu ) ) {
		foreach ( $menu as $item ) {
			if ( isset( $item[2] ) && $slug === (string) $item[2] ) {
				$GLOBALS['sv_savitri_parent'] = true;

				return;
			}
		}
	}

	// Quem abre "Savitri" vai para a primeira tela que pode ver.
	// 'read' porque a tela é só um atalho: quem não alcança nenhum item do
	// menu perde o pai na limpeza de sv_leads_order_parent_menu().
	add_menu_page(
		__( 'Savitri', 'savitri-leads' ),
		__( 'Savitri', 'savitri-leads' ),
		'read',
		$slug,
		'sv_leads_render_parent',
		sv_leads_menu_icon(),
		58
	);

	$GLOBALS['sv_savitri_parent'] = true;
}

/**
 * Ícone do menu pai: a logo da Savitri.
 *
 * Devolve o endereço do SVG. O desenho e a cor ficam por conta de
 * sv_leads_menu_icon_css(), que aplica o SVG como máscara pintada com a cor
 * do item — assim a logo acompanha o tema claro e o escuro do painel.
 *
 * @return string URL do SVG (PNG se o SVG não existir).
 */
function sv_leads_menu_icon() {
	$svg = SV_LEADS_DIR . 'assets/img/savitri.svg';

	if ( is_readable( $svg ) ) {
		return SV_LEADS_URL . 'assets/img/savitri.svg';
	}

	return SV_LEADS_URL . 'assets/img/savitri.png';
}

/**
 * Destino do clique no menu pai.
 *
 * @return void
 */
function sv_leads_render_parent() {
	// Cada plugin responde pelo que é seu; aqui a ordem é a do menu.
	$targets = array(
		'sv-leads'  => SV_LEADS_CAP,
		'sv-access' => 'manage_options',
		'sv-bridge' => 'manage_options',
	);

	foreach ( $targets as $page => $cap ) {
		if ( current_user_can( $cap ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . rawurlencode( $page ) ) );
			exit;
		}
	}

	wp_die(
		esc_html__( 'Você não tem acesso a nenhuma tela do Savitri.', 'savitri-leads' ),
		'',
		array( 'response' => 403 )
	);
}

/**
 * Menu principal.
 *
 * @return void
 */
function sv_leads_admin_menu() {
	sv_leads_register_parent();

	$parent = sv_leads_parent_slug();

	add_submenu_page(
		$parent,
		__( 'Leads', 'savitri-leads' ),
		__( 'Leads', 'savitri-leads' ),
		SV_LEADS_CAP,
		'sv-leads',
		'sv_leads_render_list'
	);

	// Salva por options.php, que exige administração: a tela de configurações
	// continua restrita ao administrador, mesmo com o menu liberado a outros.
	add_submenu_page(
		$parent,
		__( 'Leads — configurações', 'savitri-leads' ),
		__( 'Leads — configurações', 'savitri-leads' ),
		'manage_options',
		'sv-leads-settings',
		'sv_leads_render_settings'
	);
}
add_action( 'admin_menu', 'sv_leads_admin_menu' );

/**
 * Ordem dos itens do menu pai e limpeza do item duplicado.
 *
 * O WordPress cria, ao registrar o pai, um item de submenu com o mesmo slug
 * dele. Trocamos esse item pelo primeiro item de verdade e fixamos a ordem
 * Leads → Access → Bridge, independente de qual plugin carregou antes.
 *
 * @return void
 */
function sv_leads_order_parent_menu() {
	global $submenu;

	$parent = sv_leads_parent_slug();

	if ( empty( $submenu[ $parent ] ) || ! is_array( $submenu[ $parent ] ) ) {
		return;
	}

	// Sai da lista o item que aponta para o próprio pai: o menu deve ter só
	// Leads, Access e Bridge.
	//
	// A tela de configurações NÃO é removida daqui. O WordPress decide se
	// deixa alguém abrir uma página de plugin procurando o slug no $submenu:
	// fora dele, um administrador com a URL na mão recebe "Sem permissão para
	// acessar esta página." Removê-la daqui escondia o menu e também a porta
	// de entrada. Ela continua fora do que se vê porque o CSS do ícone a
	// esconde na marcação — some do menu, mas a URL abre.
	$escondidos = array( $parent );

	foreach ( $submenu[ $parent ] as $pos => $item ) {
		if ( isset( $item[2] ) && in_array( (string) $item[2], $escondidos, true ) ) {
			unset( $submenu[ $parent ][ $pos ] );
		}
	}

	// Quem não alcança nenhum item do menu perde o pai: um "Savitri" vazio
	// seria só um beco sem saída.
	$reachable = array();

	foreach ( $submenu[ $parent ] as $item ) {
		$cap = isset( $item[1] ) ? (string) $item[1] : '';

		if ( '' === $cap || current_user_can( $cap ) ) {
			$reachable[] = $item;
		}
	}

	if ( ! $reachable ) {
		global $menu;

		if ( is_array( $menu ) ) {
			foreach ( $menu as $pos => $item ) {
				if ( isset( $item[2] ) && $parent === (string) $item[2] ) {
					unset( $menu[ $pos ] );
				}
			}
		}

		return;
	}

	$submenu[ $parent ] = $reachable;

	$order = array( 'sv-leads', 'sv-access', 'sv-bridge' );

	usort(
		$submenu[ $parent ],
		static function ( $a, $b ) use ( $order ) {
			$ia = array_search( (string) ( $a[2] ?? '' ), $order, true );
			$ib = array_search( (string) ( $b[2] ?? '' ), $order, true );

			$ia = false === $ia ? 99 : $ia;
			$ib = false === $ib ? 99 : $ib;

			return $ia === $ib ? 0 : ( $ia < $ib ? -1 : 1 );
		}
	);
}
add_action( 'admin_menu', 'sv_leads_order_parent_menu', 9999 );

/**
 * Desenha a logo no lugar do ícone do menu pai.
 *
 * O WordPress aceita imagem no menu, mas não controla a cor: um SVG preto
 * desaparece no painel escuro e um PNG cinza fica apagado. Aqui o SVG entra
 * como MÁSCARA pintada com currentColor — a logo acompanha a cor do item
 * (normal, hover e aberto), nos dois temas do painel.
 *
 * @return void
 */
function sv_leads_menu_icon_css() {
	$url = esc_url( sv_leads_menu_icon() );
	$sel = '#adminmenu .wp-menu-image img[src$="savitri.svg"],'
		. '#adminmenu .wp-menu-image img[src$="savitri.png"]';

	printf(
		'<style id="sv-leads-menu-icon">'
		// A imagem em si some; quem aparece é a máscara na caixa do ícone.
		// 20px é o tamanho dos dashicons vizinhos — sem isso a logo aparece
		// do tamanho do arquivo, bem maior que os outros ícones.
		. '%1$s{display:none!important;}'
		. '#adminmenu #toplevel_page_savitri .wp-menu-image,'
		. '#adminmenu #toplevel_page_savitri .wp-menu-image.svg{'
		. 'background-image:none!important;background-color:currentColor;'
		. '-webkit-mask:url("%2$s") no-repeat center/20px 20px;'
		. 'mask:url("%2$s") no-repeat center/20px 20px;}'
		. '#adminmenu #toplevel_page_savitri.current .wp-menu-image,'
		. '#adminmenu #toplevel_page_savitri.wp-has-current-submenu .wp-menu-image,'
		. '#adminmenu #toplevel_page_savitri:hover .wp-menu-image{background-color:#72aee6;}'
		. '@media screen and (max-width:782px){'
		. '#adminmenu #toplevel_page_savitri .wp-menu-image{-webkit-mask-size:32px 32px;mask-size:32px 32px;}}'
		// A tela de configurações fica fora do menu, mas registrada: é o
		// registro que autoriza a URL a abrir. O CSS só a tira da vista.
		. '#adminmenu a[href*="page=sv-leads-settings"]{display:none!important;}'
		. '#adminmenu li:has(> a[href*="page=sv-leads-settings"]){display:none!important;}'
		. '</style>' . "\n",
		$sel,
		$url
	);
}
add_action( 'admin_head', 'sv_leads_menu_icon_css', 999 );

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
 * Ações de escrita (situação, exclusão, exportação).
 *
 * @return void
 */
function sv_leads_admin_actions() {
	if ( ! is_admin() || ! current_user_can( SV_LEADS_CAP ) ) {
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
	if ( ! current_user_can( SV_LEADS_CAP ) ) {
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
 * Estilos das telas do plugin.
 *
 * @param string $hook Hook da tela.
 * @return void
 */
function sv_leads_admin_assets( $hook ) {
	// Com o menu pai "Savitri" o hook deixa de começar por toplevel_page_.
	$pages = array(
		'toplevel_page_sv-leads',
		'savitri_page_sv-leads',
		'leads_page_sv-leads-settings',
		'savitri_page_sv-leads-settings',
		'savitri_page_sv-leads-form',
		'leads_page_sv-leads-form',
	);

	if ( ! in_array( $hook, $pages, true ) ) {
		return;
	}

	wp_enqueue_style(
		'sv-leads-admin',
		SV_LEADS_URL . 'assets/admin.css',
		array(),
		SV_LEADS_VERSION
	);

	wp_enqueue_script(
		'sv-leads-notices',
		SV_LEADS_URL . 'assets/notices.js',
		array(),
		SV_LEADS_VERSION,
		true
	);

	// O construtor só carrega na tela dele.
	if ( false !== strpos( $hook, 'sv-leads-form' ) ) {
		wp_enqueue_script(
			'sv-leads-builder',
			SV_LEADS_URL . 'assets/builder.js',
			array(),
			SV_LEADS_VERSION,
			true
		);
	}
}
add_action( 'admin_enqueue_scripts', 'sv_leads_admin_assets' );

/**
 * A tela principal: hero, indicadores, filtros e a planilha.
 *
 * @return void
 */
function sv_leads_render_list() {
	if ( ! current_user_can( SV_LEADS_CAP ) ) {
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
	$all       = array_sum( $counts );
	$msg       = isset( $_GET['sv_msg'] ) ? sanitize_key( wp_unslash( $_GET['sv_msg'] ) ) : '';
	$single_id = isset( $_GET['lead'] ) ? absint( $_GET['lead'] ) : 0;
	$single    = $single_id ? SV_Leads_Store::get( $single_id ) : null;
	$novos     = (int) ( $counts['novo'] ?? 0 );
	$export    = sv_leads_url( array_merge( array( 'sv_action' => 'export', '_wpnonce' => wp_create_nonce( 'sv_leads_export' ) ), $filters ) );
	?>
	<div class="wrap sv-app">

		<header class="sv-hero">
			<div class="sv-hero__text">
				<p class="sv-hero__eyebrow"><?php esc_html_e( 'Savitri Leads', 'savitri-leads' ); ?></p>
				<h1><?php esc_html_e( 'Leads', 'savitri-leads' ); ?></h1>
				<p><?php esc_html_e( 'Tudo o que chega pelos formulários do site, direto na sua planilha.', 'savitri-leads' ); ?></p>
			</div>
			<div class="sv-hero__meta">
				<span class="sv-pill <?php echo $novos > 0 ? 'sv-pill--pending' : 'sv-pill--current'; ?>">
					<span class="sv-pill__dot"></span>
					<?php
					printf(
						/* translators: %s: quantidade de leads novos */
						esc_html( _n( '%s novo', '%s novos', $novos, 'savitri-leads' ) ),
						esc_html( number_format_i18n( $novos ) )
					);
					?>
				</span>
				<span class="sv-pill">
					<span class="sv-pill__dot"></span>
					<?php
					printf(
						/* translators: %s: total de leads */
						esc_html( _n( '%s lead', '%s leads', $all, 'savitri-leads' ) ),
						esc_html( number_format_i18n( $all ) )
					);
					?>
				</span>
				<?php sv_leads_render_version_pill(); ?>
				<a class="sv-hero__btn" href="<?php echo esc_url( $export ); ?>">
					<span class="sv-hero__btn-icon" aria-hidden="true">&#8595;</span>
					<?php esc_html_e( 'Exportar CSV', 'savitri-leads' ); ?>
				</a>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a class="sv-hero__btn sv-hero__btn--ghost" href="<?php echo esc_url( add_query_arg( array( 'page' => 'sv-leads-settings' ), admin_url( 'admin.php' ) ) ); ?>">
						<?php esc_html_e( 'Configurações', 'savitri-leads' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</header>

		<?php sv_leads_render_captured_notices(); ?>
		<?php sv_leads_render_page_notices( isset( $_GET['sv_leads_notice'] ) ? sanitize_key( wp_unslash( $_GET['sv_leads_notice'] ) ) : '' ); ?>

		<?php foreach ( sv_leads_admin_messages( $msg ) as $alert ) : ?>
			<div class="sv-alert sv-alert--<?php echo esc_attr( $alert[0] ); ?>">
				<span class="sv-alert__body"><?php echo esc_html( $alert[1] ); ?></span>
			</div>
		<?php endforeach; ?>

		<ul class="sv-stats">
			<?php foreach ( $statuses as $key => $label ) : ?>
				<?php $is_active = $filters['status'] === $key; ?>
				<li class="sv-stat sv-stat--<?php echo esc_attr( $key ); ?><?php echo $is_active ? ' is-active' : ''; ?>">
					<a href="<?php echo esc_url( sv_leads_url( array( 'status' => $is_active ? '' : $key ) ) ); ?>">
						<span class="sv-stat__num"><?php echo esc_html( number_format_i18n( $counts[ $key ] ?? 0 ) ); ?></span>
						<span class="sv-stat__label"><?php echo esc_html( $label ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php if ( $single ) : ?>
			<?php sv_leads_render_detail( $single ); ?>
		<?php endif; ?>

		<section class="sv-card">
			<div class="sv-card__head">
				<div>
					<h2 class="sv-card__title"><?php esc_html_e( 'Planilha de leads', 'savitri-leads' ); ?></h2>
					<p class="sv-card__hint">
						<?php
						printf(
							/* translators: %s: quantidade de leads encontrados */
							esc_html( _n( '%s lead encontrado', '%s leads encontrados', $total, 'savitri-leads' ) ),
							esc_html( number_format_i18n( $total ) )
						);
						?>
					</p>
				</div>
			</div>

			<form method="get" class="sv-bar">
				<input type="hidden" name="page" value="sv-leads">
				<?php if ( $filters['status'] ) : ?>
					<input type="hidden" name="status" value="<?php echo esc_attr( $filters['status'] ); ?>">
				<?php endif; ?>

				<div class="sv-bar__search">
					<label class="screen-reader-text" for="sv-s"><?php esc_html_e( 'Buscar', 'savitri-leads' ); ?></label>
					<input type="search" id="sv-s" name="s" value="<?php echo esc_attr( $filters['s'] ); ?>" placeholder="<?php esc_attr_e( 'Nome, e-mail, empresa ou telefone', 'savitri-leads' ); ?>">
				</div>

				<label class="sv-bar__date">
					<span><?php esc_html_e( 'De', 'savitri-leads' ); ?></span>
					<input type="date" name="from" value="<?php echo esc_attr( $filters['from'] ); ?>">
				</label>

				<label class="sv-bar__date">
					<span><?php esc_html_e( 'Até', 'savitri-leads' ); ?></span>
					<input type="date" name="to" value="<?php echo esc_attr( $filters['to'] ); ?>">
				</label>

				<button type="submit" class="button"><?php esc_html_e( 'Filtrar', 'savitri-leads' ); ?></button>

				<?php if ( $filters['s'] || $filters['from'] || $filters['to'] || $filters['status'] ) : ?>
					<a href="<?php echo esc_url( sv_leads_url() ); ?>" class="sv-bar__clear"><?php esc_html_e( 'Limpar', 'savitri-leads' ); ?></a>
				<?php endif; ?>
			</form>

			<table class="sv-table">
				<thead>
					<tr>
						<th class="sv-col-date"><?php esc_html_e( 'Recebido', 'savitri-leads' ); ?></th>
						<th><?php esc_html_e( 'Lead', 'savitri-leads' ); ?></th>
						<th><?php esc_html_e( 'Contato', 'savitri-leads' ); ?></th>
						<th><?php esc_html_e( 'Interesse', 'savitri-leads' ); ?></th>
						<th class="sv-col-status"><?php esc_html_e( 'Situação', 'savitri-leads' ); ?></th>
						<th class="sv-col-actions"><?php esc_html_e( 'Ações', 'savitri-leads' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr>
						<td colspan="6">
							<div class="sv-empty">
								<strong><?php esc_html_e( 'Nenhum lead por aqui ainda', 'savitri-leads' ); ?></strong>
								<?php esc_html_e( 'Quando alguém preencher o formulário do site, o registro aparece nesta planilha.', 'savitri-leads' ); ?>
							</div>
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td class="sv-col-date">
								<span class="sv-name"><?php echo esc_html( SV_Leads_Store::local_date( (string) $row->created_at ) ); ?></span>
								<span class="sv-sub"><?php echo esc_html( (string) $row->source ); ?></span>
							</td>
							<td>
								<a class="sv-name sv-name--link" href="<?php echo esc_url( sv_leads_url( array( 'lead' => (int) $row->id ) ) ); ?>"><?php echo esc_html( (string) $row->name ); ?></a>
								<span class="sv-sub"><?php echo esc_html( (string) $row->company ); ?></span>
							</td>
							<td>
								<a class="sv-link" href="mailto:<?php echo esc_attr( (string) $row->email ); ?>"><?php echo esc_html( (string) $row->email ); ?></a>
								<span class="sv-sub"><?php echo esc_html( (string) $row->phone ); ?></span>
							</td>
							<td><?php echo esc_html( sv_leads_option_label( 'interest', (string) $row->interest ) ); ?></td>
							<td class="sv-col-status">
								<span class="sv-tag sv-tag--<?php echo esc_attr( (string) $row->status ); ?>"><?php echo esc_html( $statuses[ (string) $row->status ] ?? (string) $row->status ); ?></span>
							</td>
							<td class="sv-col-actions">
								<div class="sv-actions">
									<a class="button sv-btn--xs" href="<?php echo esc_url( sv_leads_url( array( 'lead' => (int) $row->id ) ) ); ?>"><?php esc_html_e( 'Abrir', 'savitri-leads' ); ?></a>
									<a class="button sv-btn--xs sv-btn--danger" href="<?php echo esc_url( sv_leads_url( array( 'sv_action' => 'delete', 'lead' => (int) $row->id, '_wpnonce' => wp_create_nonce( 'sv_leads_delete' ) ) ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Apagar este lead? Não dá para desfazer.', 'savitri-leads' ) ); ?>');"><?php esc_html_e( 'Apagar', 'savitri-leads' ); ?></a>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>

			<?php if ( $pages > 1 ) : ?>
				<div class="sv-pager">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%' ),
								'format'    => '',
								'current'   => $page,
								'total'     => $pages,
								'prev_text' => '&lsaquo;',
								'next_text' => '&rsaquo;',
							)
						)
					);
					?>
				</div>
			<?php endif; ?>
		</section>
	</div>
	<?php
}

/**
 * Mensagens de retorno das ações, no formato de aviso do painel.
 *
 * @param string $msg Chave da mensagem.
 * @return array<int,array{0:string,1:string}> Pares [tipo, texto].
 */
function sv_leads_admin_messages( $msg ) {
	$map = array(
		'deleted' => array( 'ok', __( 'Lead apagado.', 'savitri-leads' ) ),
		'status'  => array( 'ok', __( 'Situação atualizada.', 'savitri-leads' ) ),
		'notes'   => array( 'ok', __( 'Anotação salva.', 'savitri-leads' ) ),
		'error'   => array( 'error', __( 'Não foi possível atualizar. Tente de novo.', 'savitri-leads' ) ),
	);

	return isset( $map[ $msg ] ) ? array( $map[ $msg ] ) : array();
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
	$wa       = preg_replace( '/\D/', '', (string) $lead->phone );
	?>
	<section class="sv-card sv-detail">
		<div class="sv-card__head">
			<div>
				<h2 class="sv-card__title"><?php echo esc_html( (string) $lead->name ); ?></h2>
				<p class="sv-card__hint">
					<?php echo esc_html( (string) $lead->company ); ?> ·
					<?php echo esc_html( SV_Leads_Store::local_date( (string) $lead->created_at ) ); ?> ·
					<?php echo esc_html( (string) $lead->source ); ?>
				</p>
			</div>
			<div class="sv-detail__tools">
				<?php if ( $wa ) : ?>
					<a class="button" href="https://wa.me/55<?php echo esc_attr( $wa ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp', 'savitri-leads' ); ?></a>
				<?php endif; ?>
				<a class="button" href="mailto:<?php echo esc_attr( (string) $lead->email ); ?>"><?php esc_html_e( 'E-mail', 'savitri-leads' ); ?></a>
				<a class="button" href="<?php echo esc_url( sv_leads_url() ); ?>"><?php esc_html_e( 'Fechar', 'savitri-leads' ); ?></a>
			</div>
		</div>

		<div class="sv-detail__grid">
			<div class="sv-detail__data">
				<dl class="sv-info">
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
						<div class="sv-info__row">
							<dt><?php echo esc_html( sv_leads_admin_label( $key ) ); ?></dt>
							<dd><?php echo nl2br( esc_html( $value ) ); ?></dd>
						</div>
					<?php endforeach; ?>

					<?php
					// Campos criados no construtor (não são coluna da tabela).
					$extras = json_decode( (string) ( $lead->extra ?? '' ), true );

					if ( is_array( $extras ) ) {
						foreach ( $extras as $ek => $ev ) {
							if ( is_array( $ev ) ) {
								$rotulo_ex = (string) ( $ev['rotulo'] ?? $ek );
								$valor_ex  = (string) ( $ev['valor'] ?? '' );
							} else {
								$rotulo_ex = sv_leads_admin_label( (string) $ek );
								$valor_ex  = (string) $ev;
							}

							if ( '' === trim( $valor_ex ) ) {
								continue;
							}
							?>
							<div class="sv-info__row">
								<dt><?php echo esc_html( $rotulo_ex ); ?></dt>
								<dd><?php echo nl2br( esc_html( $valor_ex ) ); ?></dd>
							</div>
							<?php
						}
					}
					?>

					<?php if ( $lead->page_url ) : ?>
						<div class="sv-info__row">
							<dt><?php esc_html_e( 'Página', 'savitri-leads' ); ?></dt>
							<dd><a class="sv-link" href="<?php echo esc_url( (string) $lead->page_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( (string) $lead->page_url ); ?></a></dd>
						</div>
					<?php endif; ?>
				</dl>
			</div>

			<div class="sv-detail__side">
				<p class="sv-detail__label"><?php esc_html_e( 'Situação', 'savitri-leads' ); ?></p>
				<div class="sv-status-picker">
					<?php foreach ( $statuses as $key => $label ) : ?>
						<a class="sv-tag sv-tag--<?php echo esc_attr( $key ); ?><?php echo (string) $lead->status === $key ? ' is-active' : ''; ?>"
							href="<?php echo esc_url( sv_leads_url( array( 'sv_action' => 'status', 'lead' => (int) $lead->id, 'status' => $key, '_wpnonce' => wp_create_nonce( 'sv_leads_status' ) ) ) ); ?>">
							<?php echo esc_html( $label ); ?>
						</a>
					<?php endforeach; ?>
				</div>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sv-notes">
					<input type="hidden" name="action" value="sv_leads_notes">
					<input type="hidden" name="lead_id" value="<?php echo esc_attr( (string) $lead->id ); ?>">
					<?php wp_nonce_field( 'sv_leads_notes' ); ?>
					<label for="sv-notes" class="sv-detail__label"><?php esc_html_e( 'Anotações internas', 'savitri-leads' ); ?></label>
					<textarea id="sv-notes" name="notes" rows="5" placeholder="<?php esc_attr_e( 'Ligação feita, proposta enviada…', 'savitri-leads' ); ?>"><?php echo esc_textarea( (string) $lead->notes ); ?></textarea>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Salvar anotação', 'savitri-leads' ); ?></button>
				</form>
			</div>
		</div>
	</section>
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
	<div class="wrap sv-app">

		<header class="sv-hero">
			<div class="sv-hero__text">
				<p class="sv-hero__eyebrow"><?php esc_html_e( 'Savitri Leads', 'savitri-leads' ); ?></p>
				<h1><?php esc_html_e( 'Configurações', 'savitri-leads' ); ?></h1>
				<p><?php esc_html_e( 'Para onde vão os leads e como usar o formulário no site.', 'savitri-leads' ); ?></p>
			</div>
			<div class="sv-hero__meta">
				<span class="sv-pill sv-pill--current">
					<span class="sv-pill__dot"></span>
					<?php
					printf(
						/* translators: %s: versão do plugin */
						esc_html__( 'Versão %s', 'savitri-leads' ),
						esc_html( SV_LEADS_VERSION )
					);
					?>
				</span>
			</div>
		</header>

		<div class="sv-grid">
			<div>
				<section class="sv-card">
					<div class="sv-card__head">
						<div>
							<h2 class="sv-card__title"><?php esc_html_e( 'Destino dos leads', 'savitri-leads' ); ?></h2>
							<p class="sv-card__hint"><?php esc_html_e( 'O lead é sempre gravado na planilha. O e-mail é um aviso adicional.', 'savitri-leads' ); ?></p>
						</div>
					</div>
					<div class="sv-card__body">
						<form method="post" action="options.php">
							<?php settings_fields( 'sv_leads' ); ?>
							<div class="sv-field">
								<label for="sv_leads_email"><?php esc_html_e( 'E-mail que recebe cada lead', 'savitri-leads' ); ?></label>
								<input type="email" id="sv_leads_email" name="sv_leads_email" value="<?php echo esc_attr( sv_leads_notify_email() ); ?>">
								<p class="sv-help"><?php esc_html_e( 'Enviado pelo wp_mail(), com o provedor que o site já usa. Se o e-mail falhar, o lead continua salvo na planilha.', 'savitri-leads' ); ?></p>
							</div>
							<p class="sv-submit">
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Salvar', 'savitri-leads' ); ?></button>
							</p>
						</form>
					</div>
				</section>

				<section class="sv-card">
					<div class="sv-card__head">
						<div>
							<h2 class="sv-card__title"><?php esc_html_e( 'Últimos envios', 'savitri-leads' ); ?></h2>
							<p class="sv-card__hint"><?php esc_html_e( 'Registro técnico de cada formulário recebido.', 'savitri-leads' ); ?></p>
						</div>
					</div>
					<div class="sv-card__body">
						<?php if ( ! $log ) : ?>
							<div class="sv-empty">
								<strong><?php esc_html_e( 'Nada registrado ainda', 'savitri-leads' ); ?></strong>
								<?php esc_html_e( 'Os envios aparecem aqui conforme chegarem.', 'savitri-leads' ); ?>
							</div>
						<?php else : ?>
							<pre class="sv-log"><?php echo esc_html( implode( "\n", (array) $log ) ); ?></pre>
						<?php endif; ?>
					</div>
				</section>
			</div>

			<aside class="sv-side">
				<section class="sv-card">
					<div class="sv-card__head">
						<h2 class="sv-card__title"><?php esc_html_e( 'Como usar', 'savitri-leads' ); ?></h2>
					</div>
					<div class="sv-card__body">
						<p class="sv-side__text"><?php esc_html_e( 'Cole o shortcode em qualquer página, post ou widget de shortcode do Elementor:', 'savitri-leads' ); ?></p>
						<code class="sv-code">[savitri_leads]</code>
						<p class="sv-help"><?php esc_html_e( 'Parâmetros opcionais: source, titulo e subtitulo.', 'savitri-leads' ); ?></p>
						<pre class="sv-code sv-code--block">[savitri_leads
  source="planilhas-inteligentes"
  titulo="Receba seu diagnóstico"]</pre>
					</div>
				</section>

				<section class="sv-card">
					<div class="sv-card__head">
						<h2 class="sv-card__title"><?php esc_html_e( 'Proteções ativas', 'savitri-leads' ); ?></h2>
					</div>
					<div class="sv-card__body">
						<ul class="sv-checks">
							<li><?php esc_html_e( 'Nonce em cada envio', 'savitri-leads' ); ?></li>
							<li><?php esc_html_e( 'Honeypot contra robô', 'savitri-leads' ); ?></li>
							<li><?php esc_html_e( 'Limite de 5 envios por IP a cada 10 min', 'savitri-leads' ); ?></li>
							<li><?php esc_html_e( 'Validação de e-mail e WhatsApp com DDD', 'savitri-leads' ); ?></li>
						</ul>
					</div>
				</section>
			</aside>
		</div>
	</div>
	<?php
}
