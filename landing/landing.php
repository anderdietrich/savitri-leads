<?php
/**
 * Template Name: Landing (sem cabeçalho e rodapé)
 *
 * Página em largura total, sem o cabeçalho e o rodapé do tema. Serve para
 * landing pages: o conteúdo ocupa a tela inteira, sem faixas nas laterais.
 *
 * @package hello-elementor-child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$sv_landing_viewport = apply_filters( 'hello_elementor_viewport_content', 'width=device-width, initial-scale=1' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="<?php echo esc_attr( $sv_landing_viewport ); ?>">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'sv-lp-body' ); ?>>

<?php wp_body_open(); ?><main id="content" class="sv-lp-main"><?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?></main><?php wp_footer(); ?>

</body>
</html>
