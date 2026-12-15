<?php
/**
 * Site header.
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit; // not opened directly (it would show the server's folder in an error)

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">تخطَّ إلى المحتوى</a>

<header class="site-header">
	<svg class="header-clouds" viewBox="0 0 1440 160" preserveAspectRatio="none" aria-hidden="true"><g fill="#FFFFFF"><ellipse cx="180" cy="40" rx="110" ry="28"/><ellipse cx="250" cy="26" rx="60" ry="26"/><ellipse cx="1220" cy="60" rx="130" ry="30"/><ellipse cx="1300" cy="42" rx="70" ry="30"/><ellipse cx="720" cy="22" rx="80" ry="18"/></g></svg>
	<div class="wrap header-top">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<img class="brand-logo" src="<?php echo esc_url( baraem_logo_url() ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="72" height="72">
		</a>

		<div class="header-tools">
			<button class="search-toggle" type="button" aria-expanded="false" aria-controls="site-search">
				<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2.8"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"/></svg>
				<span class="screen-reader-text">بحث</span>
			</button>
			<button class="series-toggle" type="button" aria-expanded="false" aria-controls="series-drawer">
				<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><rect x="3" y="3" width="7.5" height="7.5" rx="2.2" fill="currentColor"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="2.2" fill="currentColor"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="2.2" fill="currentColor"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="2.2" fill="currentColor"/></svg>
				<span class="series-toggle-label">المسلسلات</span>
			</button>
		</div>
	</div>

	<div id="site-search" class="search-drawer" hidden><?php get_search_form(); ?></div>

</header>
<div class="header-spacer" aria-hidden="true"></div>

<main id="main" class="site-main">
