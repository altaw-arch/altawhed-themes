<?php
/**
 * «تصحيح مشايخ المواد المنقولة» (Tools), once, after 0.6.1.
 *
 * Before 0.6.1 the import could give an item the wrong sheikh: a name was matched to a sheikh by its first two words
 * only («محمد حسن عبد الغفار» → «محمد حسن يعقوب»). This screen corrects what was already imported, without importing
 * again: for each imported item it reads the evidence again from the old post (still on the site, untouched): its
 * sheikh or series category in the import mapping, else the name written in its old title; and compares it with the
 * item's sheikhs now. An item whose sheikhs agree with that evidence is never touched (whatever was chosen by hand
 * stays); one that disagrees is listed with the sheikh it should have, and one button applies the list. A sheikh who
 * is not on the site yet is added, as the import does.
 *
 * The name rules are those of the importer (assets/admin/importer.js: norm, nameKey, words, extractSheikh, splitTitle),
 * with its corrected matching.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Names, as the importer reads them ---------- */

function tawhed_fs_norm( $s ) {
	$s = (string) $s;
	$s = strtr( $s, array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' ) );
	$s = preg_replace( '/[\x{064B}-\x{0652}\x{0670}\x{0640}]/u', '', $s );
	$s = str_replace( array( 'أ', 'إ', 'آ', 'ى', 'ة' ), array( 'ا', 'ا', 'ا', 'ي', 'ه' ), $s );
	$s = preg_replace( '/[«»"“”\'‘’()\[\]]/u', ' ', $s );
	return mb_strtolower( trim( preg_replace( '/\s+/u', ' ', $s ) ) );
}

function tawhed_fs_words( $name ) {
	$honor = '/^(?:فضيله\s+)?(?:الشيخ\s+الدكتور|الشيخ\s+د\s*[.\/]|الشيخ|الدكتور|الاستاذ\s+الدكتور|الاستاذ|د\s*[.\/])\s*/u';
	$k     = preg_replace( '/([.\/])/u', '$1 ', tawhed_fs_norm( $name ) );
	$k     = preg_replace( $honor, '', preg_replace( $honor, '', $k ) );
	$k     = preg_replace( '/(^|\s)عبد\s+/u', '$1عبد', $k );
	$k     = trim( preg_replace( '/\s+/u', ' ', preg_replace( '/[.\/,،:]/u', ' ', $k ) ) );
	$out   = array();
	foreach ( preg_split( '/\s+/u', $k, -1, PREG_SPLIT_NO_EMPTY ) as $w ) {
		$out[] = preg_replace( '/^ال(?=..)/u', '', $w );
	}
	return $out;
}

/** "د. أحمد سليمان" / "الشيخ زكريا حسيني" inside a text → [ name, dr ] or null. */
function tawhed_fs_extract( $text ) {
	$t = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) ) );
	if ( ! preg_match( '/(?:^|\s)(فضيلة\s+)?(الشيخ\s+الدكتور|الشيخ\s+د\s*[.\/]|الشيخ|الدكتور|د\s*[.\/])\s*(.+)$/u', $t, $m ) ) {
		return null;
	}
	$name = trim( preg_replace( '/\s*(?:حفظه الله|رحمه الله)\s*$/u', '', preg_replace( '/\s*\(.*$/u', '', $m[3] ) ) );
	if ( count( preg_split( '/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY ) ) < 2 ) {
		return null;
	}
	return array( $name, (bool) preg_match( '/د|الدكتور/u', $m[2] ) );
}

/** The sheikh written at the end of a title ("عنوان - فضيلة الشيخ فلان"), or null. */
function tawhed_fs_title_sheikh( $raw ) {
	$parts = preg_split( '/\s+(?:l|\||–|-|ـ)\s+/u', html_entity_decode( (string) $raw, ENT_QUOTES, 'UTF-8' ) );
	for ( $i = count( $parts ) - 1; $i > 0; $i-- ) {
		$sk = tawhed_fs_extract( $parts[ $i ] );
		if ( $sk && preg_match( '/^(فضيلة\s+)?(الشيخ|الدكتور|د\s*[.\/])/u', trim( $parts[ $i ] ) ) ) {
			return $sk;
		}
	}
	return null;
}

/** Two names of the same person: every word of one is in the other (at least two words). */
function tawhed_fs_same( $a, $b ) {
	$wa = tawhed_fs_words( $a );
	$wb = tawhed_fs_words( $b );
	if ( $wa && $wa === $wb ) {
		return true; // one word, the same
	}
	if ( count( $wa ) < 2 || count( $wb ) < 2 ) {
		return false;
	}
	return ! array_diff( $wa, $wb ) || ! array_diff( $wb, $wa );
}

/** The site's sheikh for a name (corrected matching): the exact name, else the only compatible one; 0 when none. */
function tawhed_fs_match( $name, $terms ) {
	$w     = implode( ' ', tawhed_fs_words( $name ) );
	$exact = array_filter( $terms, fn( $t ) => implode( ' ', tawhed_fs_words( $t->name ) ) === $w );
	if ( 1 === count( $exact ) ) {
		return (int) reset( $exact )->term_id;
	}
	$hits = array_filter( $terms, fn( $t ) => tawhed_fs_same( $t->name, $name ) );
	return 1 === count( $hits ) ? (int) reset( $hits )->term_id : 0;
}

/* ---------- The file's folder: a Latin name compared with an Arabic one by their consonants ---------- */

/** «أحمد عبد السلام» → «hmdbdlslm»: consonants only, as they are usually written in Latin letters. */
function tawhed_fs_skel_ar( $s ) {
	$map = array( 'ب' => 'b', 'ت' => 't', 'ث' => 't', 'ج' => 'g', 'ح' => 'h', 'خ' => 'k', 'د' => 'd', 'ذ' => 'd', 'ر' => 'r', 'ز' => 'z', 'س' => 's', 'ش' => 's', 'ص' => 's', 'ض' => 'd', 'ط' => 't', 'ظ' => 'z', 'غ' => 'g', 'ف' => 'f', 'ق' => 'k', 'ك' => 'k', 'ل' => 'l', 'م' => 'm', 'ن' => 'n', 'ه' => 'h' );
	$out = '';
	foreach ( preg_split( '//u', (string) $s, -1, PREG_SPLIT_NO_EMPTY ) as $ch ) {
		$out .= $map[ $ch ] ?? '';
	}
	return $out;
}

/** «021_AhmedAbdElSalam» → «hmdbdlslm». */
function tawhed_fs_skel_lat( $s ) {
	$s = strtolower( preg_replace( '/[^A-Za-z]/', '', (string) $s ) );
	$s = strtr( $s, array( 'sh' => 's', 'kh' => 'k', 'gh' => 'g', 'th' => 't', 'dh' => 'd', 'q' => 'k', 'j' => 'g', 'c' => 'k' ) );
	return preg_replace( '/[aeiouyw]/', '', $s );
}

/** Whether a folder in the file's address names this sheikh (common first names alone never count). */
function tawhed_fs_file_names( $url, $name ) {
	$path = rawurldecode( (string) wp_parse_url( (string) $url, PHP_URL_PATH ) );
	if ( '' === $path ) {
		return false;
	}
	$words  = array_values( array_filter( tawhed_fs_words( $name ) ) );
	$full   = tawhed_fs_skel_ar( implode( '', $words ) );
	$common = array( 'محمد', 'احمد', 'محمود', 'عبد', 'الله', 'عبدالله', 'علي', 'حسن', 'حسين', 'ابراهيم', 'مصطفي', 'سيد', 'السيد' );
	foreach ( explode( '/', $path ) as $seg ) {
		$seg = preg_replace( '/^[\d_\-.]+/', '', $seg );
		if ( preg_match( '/\.[a-z0-9]{2,4}$/i', $seg ) ) {
			continue; // the file's own name: a title, not a sheikh
		}
		$k = tawhed_fs_skel_lat( $seg );
		if ( strlen( $k ) < 3 ) {
			continue;
		}
		if ( strlen( $full ) >= 6 && ( false !== strpos( $k, $full ) || ( strlen( $k ) >= 6 && false !== strpos( $full, $k ) ) ) ) {
			return true;
		}
		foreach ( $words as $w ) {
			$ws = tawhed_fs_skel_ar( preg_replace( '/^ال/u', '', $w ) );
			if ( strlen( $ws ) >= 3 && ! in_array( $w, $common, true ) && ( $k === $ws || ( strlen( $ws ) >= 4 && false !== strpos( $k, $ws ) ) ) ) {
				return true;
			}
		}
	}
	return false;
}

/* ---------- One imported item ---------- */

/**
 * The names the old post gives for its sheikh: [ [name, dr, why, kind], … ] with kind cat (a sheikh's category),
 * series (the name after « - » in a series category) or title. Categories are read from the import mapping, and from
 * their own names where the mapping does not know them.
 */
function tawhed_fs_evidence( $old, $mapping ) {
	$out = array();
	foreach ( wp_get_post_categories( $old->ID ) as $cat ) {
		$row  = $mapping[ $cat ] ?? null;
		$term = get_term( $cat, 'category' );
		$name = (string) ( $row['name'] ?? ( ( $term && ! is_wp_error( $term ) ) ? $term->name : '' ) );
		$role = (string) ( $row['role'] ?? '' );
		if ( '' === $name ) {
			continue;
		}
		$who = preg_split( '/\s+[-–]\s+/u', $name );
		if ( 'series' === $role || ( '' === $role && ! empty( $who[1] ) ) ) {
			if ( ! empty( $who[1] ) ) {
				$sk    = tawhed_fs_extract( $who[1] ) ?: array( trim( $who[1] ), false );
				$out[] = array( $sk[0], $sk[1], 'اسم السلسلة «' . $name . '»', 'series' );
			}
		} elseif ( 'sheikh' === $role || '' === $role ) {
			$sk = tawhed_fs_extract( $name );
			if ( $sk ) {
				$out[] = array( $sk[0], $sk[1], 'تصنيف «' . $name . '»', 'cat' );
			}
		}
	}
	if ( ! $out ) {
		$sk = tawhed_fs_title_sheikh( $old->post_title );
		if ( ! $sk && preg_match( '/<iframe[^>]*\btitle="([^"]+)"/u', (string) $old->post_content, $m ) ) {
			$sk = tawhed_fs_title_sheikh( $m[1] );
		}
		if ( $sk ) {
			$out[] = array( $sk[0], $sk[1], 'العنوان «' . wp_html_excerpt( html_entity_decode( $old->post_title, ENT_QUOTES, 'UTF-8' ), 70, '…' ) . '»', 'title' );
		}
	}
	return $out;
}

/** The evidence as persons: the names of one person (by tawhed_fs_same) together, with every source that names them. */
function tawhed_fs_persons( $ev ) {
	$people = array();
	foreach ( $ev as $e ) {
		$found = false;
		foreach ( $people as $i => $p ) {
			if ( tawhed_fs_same( $p['name'], $e[0] ) ) {
				$people[ $i ]['why'][]   = $e[2];
				$people[ $i ]['kinds'][] = $e[3];
				$people[ $i ]['dr']      = $p['dr'] || $e[1];
				$found                   = true;
				break;
			}
		}
		if ( ! $found ) {
			$people[] = array( 'name' => $e[0], 'dr' => $e[1], 'why' => array( $e[2] ), 'kinds' => array( $e[3] ) );
		}
	}
	return $people;
}

/**
 * What one item needs, or null when nothing:
 * - the old post names one person and the item has someone else → a correction (applied with the others at once);
 * - the old post names two people or more (a sheikh's category says one, the series' name another) → a conflict, never
 *   changed by itself: listed with every source, the one the file's own folder names first, for the owner to decide.
 */
function tawhed_fs_check( $post, $mapping, $terms ) {
	$src = (int) get_post_meta( $post->ID, 'tawhed_source_id', true );
	$old = $src ? get_post( $src ) : null;
	if ( ! $old || 'post' !== $old->post_type ) {
		return null; // a magazine issue, or the old post is not on this site
	}
	$ev = tawhed_fs_evidence( $old, $mapping );
	if ( ! $ev ) {
		return null;
	}
	$cur    = get_the_terms( $post->ID, 'tawhed_sheikh' );
	$cur    = ( $cur && ! is_wp_error( $cur ) ) ? $cur : array();
	$people = tawhed_fs_persons( $ev );
	$base   = array(
		'id'      => $post->ID,
		'title'   => get_the_title( $post ),
		'type'    => $post->post_type,
		'edit'    => get_edit_post_link( $post->ID, 'raw' ),
		'current' => array_values( array_map( fn( $c ) => $c->name, $cur ) ),
	);
	$as_want = function ( $p ) use ( $terms ) {
		$id = tawhed_fs_match( $p['name'], $terms );
		return $id ? array( 'id' => $id, 'name' => get_term( $id )->name ) : array( 'id' => 0, 'name' => $p['name'], 'dr' => $p['dr'] );
	};

	if ( count( $people ) > 1 ) {
		if ( get_post_meta( $post->ID, '_tawhed_sheikh_chosen', true ) ) {
			return null; // decided by the owner already
		}
		$url   = (string) get_post_meta( $post->ID, 'tawhed_media_url', true );
		$cands = array();
		foreach ( $people as $p ) {
			$c         = $as_want( $p );
			$c['dr']   = $p['dr'];
			$c['why']  = implode( '، ', array_unique( $p['why'] ) );
			$c['file'] = tawhed_fs_file_names( $url, $p['name'] );
			$c['cat']  = in_array( 'cat', $p['kinds'], true );
			$c['now']  = (bool) array_filter( $cur, fn( $t ) => tawhed_fs_same( $t->name, $p['name'] ) );
			$cands[]   = $c;
		}
		// Suggested: the one the file's folder names; else the one of a sheikh's category; else the first.
		$files = array_keys( array_filter( $cands, fn( $c ) => $c['file'] ) );
		$cats  = array_keys( array_filter( $cands, fn( $c ) => $c['cat'] ) );
		$pick  = 1 === count( $files ) ? $files[0] : ( 1 === count( $cats ) ? $cats[0] : 0 );
		$ser   = get_the_terms( $post->ID, 'tawhed_series' );
		$ser   = ( $ser && ! is_wp_error( $ser ) ) ? $ser[0] : null;
		return $base + array(
			'conflict'   => true,
			'candidates' => $cands,
			'pick'       => $pick,
			'group'      => $ser ? 's' . $ser->term_id : 'x' . md5( implode( '|', array_map( fn( $c ) => $c['name'], $cands ) ) ),
			'groupName'  => $ser ? $ser->name : '',
		);
	}

	// One person: agrees, or a correction.
	$p = $people[0];
	if ( $cur && ! array_filter( $cur, fn( $c ) => ! tawhed_fs_same( $c->name, $p['name'] ) ) ) {
		return null;
	}
	return $base + array( 'want' => array( $as_want( $p ) ), 'why' => implode( '، ', array_unique( $p['why'] ) ) );
}

/** The sheikh's term for a name (made when it is not on the site yet, as the import does). */
function tawhed_fs_term_for( $name, $dr ) {
	$id = tawhed_fs_match( $name, get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) ) );
	if ( $id ) {
		return $id;
	}
	$new = wp_insert_term( $name, 'tawhed_sheikh' );
	if ( is_wp_error( $new ) ) {
		return (int) $new->get_error_data( 'term_exists' );
	}
	update_term_meta( (int) $new['term_id'], 'tawhed_title', $dr ? 'dr' : 'sheikh' );
	return (int) $new['term_id'];
}

/* ---------- REST: scan in pieces, then apply ---------- */

add_action(
	'rest_api_init',
	function () {
		$admin = fn() => current_user_can( 'manage_options' );
		register_rest_route(
			'tawhed/v1',
			'/fix-sheikhs',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $admin,
					'args'                => array( 'offset' => array( 'type' => 'integer', 'default' => 0 ) ),
					'callback'            => function ( WP_REST_Request $req ) {
						$types   = array_values( array_map( fn( $s ) => $s['type'], array_filter( tawhed_sections(), fn( $s ) => $s['people'] ) ) );
						$q       = new WP_Query(
							array(
								'post_type'      => $types,
								'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
								'posts_per_page' => 100,
								'offset'         => max( 0, (int) $req['offset'] ),
								'orderby'        => 'ID',
								'order'          => 'ASC',
								'meta_query'     => array( array( 'key' => 'tawhed_source_id', 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
							)
						);
						$mapping = (array) get_option( 'tawhed_import_mapping', array() );
						$terms   = get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) );
						$items     = array();
						$conflicts = array();
						foreach ( $q->posts as $p ) {
							$r = tawhed_fs_check( $p, $mapping, $terms );
							if ( $r && ! empty( $r['conflict'] ) ) {
								$conflicts[] = $r;
							} elseif ( $r ) {
								$items[] = $r;
							}
						}
						$next = (int) $req['offset'] + count( $q->posts );
						$done = $next >= (int) $q->found_posts;
						return rest_ensure_response( array( 'items' => $items, 'conflicts' => $conflicts, 'next' => $next, 'total' => (int) $q->found_posts, 'done' => $done, 'mapping' => $done ? tawhed_fs_fix_mapping( false ) : 0 ) );
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $admin,
					'args'                => array( 'ids' => array( 'required' => true, 'type' => 'array', 'items' => array( 'type' => 'integer' ) ) ),
					'callback'            => function ( WP_REST_Request $req ) {
						// Checked again here (never trusts what the page sends): only items that still disagree change.
						$mapping = (array) get_option( 'tawhed_import_mapping', array() );
						$done    = 0;
						foreach ( array_slice( array_map( 'absint', (array) $req['ids'] ), 0, 200 ) as $id ) {
							$p = get_post( $id );
							if ( ! $p || ! current_user_can( 'edit_post', $id ) ) {
								continue;
							}
							$terms = get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) );
							$r     = tawhed_fs_check( $p, $mapping, $terms );
							if ( ! $r || ! empty( $r['conflict'] ) ) {
								continue; // a conflict waits for the owner's choice
							}
							$ids = array();
							foreach ( $r['want'] as $w ) {
								if ( $w['id'] ) {
									$ids[] = (int) $w['id'];
									continue;
								}
								$new = wp_insert_term( $w['name'], 'tawhed_sheikh' );
								if ( is_wp_error( $new ) ) {
									$tid = (int) $new->get_error_data( 'term_exists' );
								} else {
									$tid = (int) $new['term_id'];
									update_term_meta( $tid, 'tawhed_title', ! empty( $w['dr'] ) ? 'dr' : 'sheikh' );
								}
								if ( $tid ) {
									$ids[] = $tid;
								}
							}
							if ( $ids ) {
								wp_set_object_terms( $id, $ids, 'tawhed_sheikh' );
								update_post_meta( $id, '_tawhed_sheikh_fixed', $r['current'] ); // what it had, kept in case
								$done++;
							}
						}
						// The import's category mapping had the same mistake: an old category of one sheikh linked to another. It is
						// corrected too, so the old category's link leads to the right sheikh, and a later import does not repeat it.
						$mapped = tawhed_fs_fix_mapping( true );
						if ( ( $done || $mapped ) && function_exists( 'tawhed_front_invalidate' ) ) {
							tawhed_front_invalidate(); // the site's pages show the corrected sheikhs
						}
						return rest_ensure_response( array( 'fixed' => $done, 'mapping' => $mapped ) );
					},
				),
			)
		);
	}
);

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/fix-sheikhs/choose',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
				'args'                => array(
					'ids'  => array( 'required' => true, 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
					'name' => array( 'required' => true, 'type' => 'string' ),
					'dr'   => array( 'type' => 'boolean', 'default' => false ),
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$mapping = (array) get_option( 'tawhed_import_mapping', array() );
					$terms   = get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) );
					$name    = sanitize_text_field( (string) $req['name'] );
					$tid     = 0;
					$done    = 0;
					foreach ( array_slice( array_map( 'absint', (array) $req['ids'] ), 0, 300 ) as $id ) {
						$p = get_post( $id );
						if ( ! $p || ! current_user_can( 'edit_post', $id ) ) {
							continue;
						}
						// Only a name the item's own sources give (never any name sent).
						$r = tawhed_fs_check( $p, $mapping, $terms );
						if ( ! $r || empty( $r['conflict'] ) || ! array_filter( $r['candidates'], fn( $c ) => tawhed_fs_same( $c['name'], $name ) || $c['name'] === $name ) ) {
							continue;
						}
						$tid = $tid ?: tawhed_fs_term_for( $name, (bool) $req['dr'] );
						if ( ! $tid ) {
							break;
						}
						update_post_meta( $id, '_tawhed_sheikh_fixed', $r['current'] ); // what it had, kept in case
						wp_set_object_terms( $id, array( $tid ), 'tawhed_sheikh' );
						update_post_meta( $id, '_tawhed_sheikh_chosen', $name );
						$done++;
					}
					if ( $done && function_exists( 'tawhed_front_invalidate' ) ) {
						tawhed_front_invalidate();
					}
					return rest_ensure_response( array( 'done' => $done ) );
				},
			)
		);
	}
);

/** Mapping rows (sheikh or series categories) linked to a sheikh their own name does not name: linked to the right one. */
function tawhed_fs_fix_mapping( $apply ) {
	$mapping = (array) get_option( 'tawhed_import_mapping', array() );
	$changed = 0;
	foreach ( $mapping as $cat => $row ) {
		$role = $row['role'] ?? '';
		$sid  = (int) ( $row['sheikh'] ?? 0 );
		if ( ! $sid || ! in_array( $role, array( 'sheikh', 'series' ), true ) ) {
			continue;
		}
		$name = (string) ( $row['name'] ?? '' );
		if ( 'series' === $role ) {
			$who = preg_split( '/\s+[-–]\s+/u', $name );
			$sk  = ! empty( $who[1] ) ? ( tawhed_fs_extract( $who[1] ) ?: array( trim( $who[1] ), false ) ) : null;
		} else {
			$sk = tawhed_fs_extract( $name );
		}
		$term = get_term( $sid, 'tawhed_sheikh' );
		if ( ! $sk || ! $term || is_wp_error( $term ) || tawhed_fs_same( $term->name, $sk[0] ) ) {
			continue;
		}
		if ( ! $apply ) {
			$changed++;
			continue;
		}
		$id = tawhed_fs_match( $sk[0], get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) ) );
		if ( ! $id ) {
			$new = wp_insert_term( $sk[0], 'tawhed_sheikh' );
			$id  = is_wp_error( $new ) ? (int) $new->get_error_data( 'term_exists' ) : (int) $new['term_id'];
			if ( $id && ! is_wp_error( $new ) ) {
				update_term_meta( $id, 'tawhed_title', $sk[1] ? 'dr' : 'sheikh' );
			}
		}
		if ( $id ) {
			$mapping[ $cat ]['sheikh'] = $id;
			$changed++;
		}
	}
	if ( $changed && $apply ) {
		update_option( 'tawhed_import_mapping', $mapping, false );
	}
	return $changed;
}

/* ---------- The screen ---------- */

add_action(
	'admin_menu',
	function () {
		$GLOBALS['tawhed_fix_sheikhs_hook'] = add_management_page( 'تصحيح مشايخ المواد المنقولة', 'تصحيح مشايخ المواد المنقولة', 'manage_options', 'tawhed-fix-sheikhs', 'tawhed_fix_sheikhs_render' );
	}
);

function tawhed_fix_sheikhs_render() {
	?>
	<style>#tfs [hidden]{display:none!important}#tfs .tve-card+.tve-card{margin-top:14px}.tfs-g{border:.5px solid #E7E0D0;border-radius:12px;padding:12px 14px;margin-bottom:10px;display:grid;gap:8px;background:#fff}.tfs-g h3{margin:0;font:700 14.5px Cairo,sans-serif;display:flex;align-items:center;gap:6px;flex-wrap:wrap}.tfs-g h3 small{font-weight:400;color:#4B5563}.tfs-c{display:flex;gap:8px;align-items:flex-start;padding:8px 10px;border-radius:10px;border:.5px solid #EFE9DC;cursor:pointer;line-height:1.7}.tfs-c:has(input:checked){border-color:#1F6B45;background:#EEF6F0}.tfs-c small{color:#4B5563}.tfs-ok{display:inline-flex;align-items:center;gap:3px;font:700 11.5px Cairo,sans-serif;color:#1F6B45;background:#EAF3EE;border-radius:999px;padding:1px 8px}.tfs-g .tve-btn{justify-self:start}</style><div class="wrap"><?php echo tawhed_import_tabs( 'tawhed-fix-sheikhs' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped ?><div class="tve" dir="rtl" id="tfs">
		<div class="tve-head"><h1><i class="ti ti-user-check"></i> تصحيح مشايخ المواد المنقولة</h1></div>
		<p class="hint">تقارن شيخ كل مادة منقولة بمنشورها القديم، وتصحح المخالف بزر واحد.</p>
		<div class="tve-card"><div class="tve-body">
			<p id="tfsMsg" class="tve-loading">جارٍ الفحص…</p>
			<div class="tve-row"><button type="button" class="tve-btn pri" id="tfsApply" hidden><i class="ti ti-check"></i>تصحيح الكل</button></div>
			<div class="tvi-tablewrap"><table class="tvi-table"><thead><tr><th>المادة</th><th>الشيخ الآن</th><th>الشيخ الصحيح</th><th>من أين عُرف</th></tr></thead><tbody id="tfsRows"></tbody></table></div>
		</div></div>
		<div class="tve-card" id="tfsConf" hidden><h2><i class="ti ti-arrows-split"></i>تعارض يحتاج قرارك</h2><div class="tve-body">
			<p class="hint">منشورها القديم يذكر شيخين: اختر الصحيح، ويُطبَّق على السلسلة كلها.</p>
			<div id="tfsGroups"></div>
		</div></div>
	</div></div>
	<?php
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( empty( $GLOBALS['tawhed_fix_sheikhs_hook'] ) || $hook !== $GLOBALS['tawhed_fix_sheikhs_hook'] ) {
			return;
		}
		tawhed_enqueue_admin_base();
		wp_enqueue_style( 'tawhed-importer', TAWHED_URI . '/assets/admin/importer.css', array( 'tawhed-admin' ), TAWHED_VERSION );
		wp_add_inline_script(
			'tawhed-admin-common',
			<<<'JS'
(function () {
	const $ = id => document.getElementById(id), esc = s => String(s || '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
	const api = o => wp.apiFetch(o);
	let all = [], mapping = 0, conf = [];
	// The conflicts by series: each group with its candidates, the suggested one chosen.
	const paintConf = () => {
		const groups = {};
		conf.forEach(r => { (groups[r.group] = groups[r.group] || { name: r.groupName, items: [] }).items.push(r); });
		const keys = Object.keys(groups);
		$('tfsConf').hidden = !keys.length;
		$('tfsGroups').innerHTML = keys.map(k => {
			const g = groups[k], r0 = g.items[0];
			return `<div class="tfs-g" data-g="${esc(k)}"><h3><i class="ti ${g.name ? 'ti-list-numbers' : 'ti-file'}"></i>${g.name ? 'سلسلة «' + esc(g.name) + '»' : esc(r0.title)} <small>· ${g.items.length} مادة · الشيخ الآن: ${r0.current.length ? r0.current.map(esc).join('، ') : 'بلا شيخ'}</small></h3>
				${r0.candidates.map((c, i) => `<label class="tfs-c"><input type="radio" name="g${esc(k)}" value="${i}"${i === r0.pick ? ' checked' : ''}><span><b>${esc(c.name)}</b>${c.file ? ' <span class="tfs-ok"><i class="ti ti-folder-check"></i>يوافق مجلد الملف</span>' : ''}${c.id ? '' : ' <small>(يُضاف)</small>'}<br><small>${esc(c.why)}</small></span></label>`).join('')}
				<button type="button" class="tve-btn pri" data-apply="${esc(k)}"><i class="ti ti-check"></i>طبّق على ${g.items.length} مادة</button></div>`;
		}).join('');
		$('tfsGroups').onclick = async e => {
			const b = e.target.closest('[data-apply]'); if (!b) return;
			const g = groups[b.dataset.apply], i = +((document.querySelector('input[name="g' + CSS.escape(b.dataset.apply) + '"]:checked') || {}).value || 0), c = g.items[0].candidates[i];
			b.disabled = true;
			const r = await api({ path: '/tawhed/v1/fix-sheikhs/choose', method: 'POST', data: { ids: g.items.map(x => x.id), name: c.name, dr: !!c.dr } });
			conf = conf.filter(x => x.group !== b.dataset.apply); paintConf();
			$('tfsMsg').textContent = `طُبّق: ${r.done} مادة صار شيخها «${c.name}». ` + $('tfsMsg').textContent;
		};
	};
	const row = r => `<tr><td class="t"><a href="${esc(r.edit)}" target="_blank">${esc(r.title)}</a></td><td>${r.current.length ? r.current.map(esc).join('، ') : '<span class="hint">بلا شيخ</span>'}</td><td><b>${r.want.map(w => esc(w.name) + (w.id ? '' : ' <small>(يُضاف)</small>')).join('، ')}</b></td><td><small>${esc(r.why)}</small></td></tr>`;
	async function scan() {
		let offset = 0, total = 0;
		for (;;) {
			const r = await api({ path: '/tawhed/v1/fix-sheikhs?offset=' + offset });
			all = all.concat(r.items); conf = conf.concat(r.conflicts || []); total = r.total; offset = r.next; paintConf();
			$('tfsMsg').textContent = `فُحصت ${Math.min(offset, total)} من ${total} مادة منقولة · تحتاج تصحيحًا: ${all.length}`;
			$('tfsRows').innerHTML = all.map(row).join('');
			if (r.done) { mapping = r.mapping || 0; break; }
		}
		$('tfsMsg').className = 'hint';
		$('tfsMsg').textContent = (conf.length ? `في ${conf.length} مادة تعارض بين مصادرها ينتظر قرارك (أسفل). ` : '') + (all.length ? `اكتمل الفحص: ${all.length} مادة من ${total} شيخها لا يوافق المنشور القديم.` : (conf.length ? `اكتمل الفحص (${total} مادة منقولة): لا تصحيح تلقائي مطلوب، وما بقي ينتظر قرارك.` : `اكتمل الفحص: كل المواد المنقولة (${total}) توافق مشايخها المنشورات القديمة.`)) + (mapping ? ` وفي ربط التصنيفات ${mapping} تصنيفًا قديمًا مربوطًا بشيخ غير شيخه.` : (all.length ? '' : ' لا شيء يحتاج تصحيحًا.'));
		$('tfsApply').hidden = !all.length && !mapping;
	}
	$('tfsApply').onclick = async () => {
		if (!(await TawhedAdmin.ask({ title: 'تأكيد التصحيح', text: `تصحيح شيخ ${all.length} مادة${mapping ? ' و' + mapping + ' تصنيفًا في الربط' : ''}؟ يُحفظ الشيخ السابق مع كل مادة.`, ok: 'تنفيذ' }))) return;
		$('tfsApply').disabled = true;
		let fixed = 0;
		for (let i = 0; i < Math.max(all.length, 1); i += 50) {
			const r = await api({ path: '/tawhed/v1/fix-sheikhs', method: 'POST', data: { ids: all.slice(i, i + 50).map(x => x.id) } });
			fixed += r.fixed;
			$('tfsMsg').textContent = `صُحِّحت ${fixed} من ${all.length}…`;
		}
		$('tfsMsg').textContent = `تم: صُحِّح شيخ ${fixed} مادة. وصفحات الموقع تتحدث تلقائيًا.`;
		$('tfsApply').hidden = true;
	};
	scan().catch(e => { $('tfsMsg').textContent = 'تعذّر الفحص: ' + (e.message || ''); });
})();
JS
		);
	}
);
