<?php
/**
 * Template Name: Gutenberg
 * Template Post Type: page
 *
 * @package WDT
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<main>
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<h1><?php echo esc_html( get_the_title() ); ?></h1>
		<?php if ( ! post_password_required() ) : ?>
			<?php the_post_thumbnail( 'full' ); ?>
			<?php $wdt_excerpt = trim( get_the_excerpt() ); ?>
			<?php if ( '' !== $wdt_excerpt ) : ?>
				<p><?php echo wp_kses_data( $wdt_excerpt ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<div><?php the_content(); ?></div>
	<?php endwhile; ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
