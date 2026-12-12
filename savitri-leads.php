<?php
/**
 * Plugin Name:       Savitri Leads
 * Description:       Formulário de captação com planilha própria no WordPress: guarda cada envio em uma tabela, com busca, filtros, situação e exportação para CSV.
 * Version:           2.4.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Anderson Dietrich
 * License:           GPL-3.0-or-later
 * Text Domain:       savitri-leads
 *
 * @package savitri-leads
 */

defined( 'ABSPATH' ) || exit;

define( 'SV_LEADS_VERSION', '2.4.0' );

/**
 * Capacidade que dá acesso à tela de leads.
 *
 * Não usa manage_options para que a tela possa ser liberada a um papel ou
 * usuário específico pelo Savitri Access, sem dar administração do site.
 */
define( 'SV_LEADS_CAP', 'sv_leads_access' );
define( 'SV_LEADS_FILE', __FILE__ );
define( 'SV_LEADS_DIR', plugin_dir_path( __FILE__ ) );
define( 'SV_LEADS_URL', plugin_dir_url( __FILE__ ) );

require_once SV_LEADS_DIR . 'includes/class-sv-leads-formdef.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-store.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-fields.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-notify.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-handler.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-form.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-admin.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-builder.php';

// Atualização pelo GitHub (repositório público anderdietrich/savitri-leads).
require_once SV_LEADS_DIR . 'includes/class-sv-leads-update.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-notices.php';

/**
 * Ativação: cria a tabela e limpa a fila de reescrita.
 *
 * @return void
 */
function sv_leads_activate() {
	SV_Leads_Store::install();
	sv_leads_grant_cap();

	if ( ! get_option( 'sv_leads_email' ) ) {
		update_option( 'sv_leads_email', 'contato@savitribc.com.br' );
	}
}
register_activation_hook( __FILE__, 'sv_leads_activate' );

/**
 * Dá a capacidade de ver os leads ao administrador.
 *
 * Sem isso, atualizar o plugin por upload deixaria o próprio dono sem a tela.
 *
 * @return void
 */
function sv_leads_grant_cap() {
	$role = get_role( 'administrator' );

	if ( $role && ! $role->has_cap( SV_LEADS_CAP ) ) {
		$role->add_cap( SV_LEADS_CAP );
	}
}

/**
 * Garante a tabela em sites onde o plugin foi atualizado por upload
 * (o hook de ativação não roda nesse caso).
 *
 * @return void
 */
function sv_leads_maybe_upgrade() {
	sv_leads_grant_cap();

	if ( get_option( 'sv_leads_db_version' ) !== SV_Leads_Store::DB_VERSION ) {
		SV_Leads_Store::install();
	}
}
add_action( 'plugins_loaded', 'sv_leads_maybe_upgrade' );

/**
 * E-mail que recebe cada lead.
 *
 * @return string
 */
function sv_leads_notify_email() {
	$email = (string) get_option( 'sv_leads_email', 'contato@savitribc.com.br' );

	return is_email( $email ) ? $email : 'contato@savitribc.com.br';
}
