<?php
/**
 * Plugin Name:       Savitri Leads
 * Description:       Formulário de captação com planilha própria no WordPress: guarda cada envio em uma tabela, com busca, filtros, situação e exportação para CSV.
 * Version:           2.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Anderson Dietrich
 * License:           GPL-3.0-or-later
 * Text Domain:       savitri-leads
 *
 * @package savitri-leads
 */

defined( 'ABSPATH' ) || exit;

define( 'SV_LEADS_VERSION', '2.1.0' );
define( 'SV_LEADS_FILE', __FILE__ );
define( 'SV_LEADS_DIR', plugin_dir_path( __FILE__ ) );
define( 'SV_LEADS_URL', plugin_dir_url( __FILE__ ) );

require_once SV_LEADS_DIR . 'includes/class-sv-leads-store.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-fields.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-notify.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-handler.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-form.php';
require_once SV_LEADS_DIR . 'includes/class-sv-leads-admin.php';

/**
 * Ativação: cria a tabela e limpa a fila de reescrita.
 *
 * @return void
 */
function sv_leads_activate() {
	SV_Leads_Store::install();

	if ( ! get_option( 'sv_leads_email' ) ) {
		update_option( 'sv_leads_email', 'contato@savitribc.com.br' );
	}
}
register_activation_hook( __FILE__, 'sv_leads_activate' );

/**
 * Garante a tabela em sites onde o plugin foi atualizado por upload
 * (o hook de ativação não roda nesse caso).
 *
 * @return void
 */
function sv_leads_maybe_upgrade() {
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
