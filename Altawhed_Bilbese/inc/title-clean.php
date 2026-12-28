<?php
/**
 * Titles that come from YouTube, made fit for the site (owner, 14 Dec 2026): emoji and signs, hashtags, tags such as
 * [HD] or (حصريًا), the site's own phrases (option tawhed_title_strip), and the sheikh's name with his titles
 * («لفضيلة الشيخ الدكتور فلان حفظه الله») go; the lesson's number stays in the title («المجلس الخامس …»). A numbered
 * title also gives its series and place in it («شرح تجريد التوحيد للمقريزي», 5), for the series suggestion.
 *
 * @package Altawhed_Bilbese
 */

defined( 'ABSPATH' ) || exit;

/** The site's own phrases to take out of titles, one per line. */
function tawhed_title_strip_phrases() {
	$v = (string) get_option( 'tawhed_title_strip', '' );
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', $v ) ), fn( $p ) => mb_strlen( $p ) >= 2 ) );
}

/** The sheikhs' names, without spaces and with the letters made one (for finding a name in a title). */
function tawhed_title_sheikh_names() {
	static $names = null;
	if ( null === $names ) {
		$names = array();
		foreach ( (array) get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) ) as $t ) {
			if ( $t instanceof WP_Term ) {
				$n = str_replace( ' ', '', tawhed_title_no_bin( tawhed_normalize_ar( $t->name ) ) );
				if ( mb_strlen( $n ) >= 4 ) {
					$names[] = $n;
				}
			}
		}
	}
	return $names;
}

/** «محمد بن عبد العزيز» and «محمد عبد العزيز» are one name: «بن» and «ابن» between names go. */
function tawhed_title_no_bin( $s ) {
	return preg_replace( '/(?<=\S)\s+(?:بن|ابن)\s+(?=\S)/u', ' ', (string) $s );
}

/**
 * The site's sheikhs' names as patterns that find them as they are written in titles (15 Dec 2026, owner: titles from
 * the channel kept «لشيخنا د. محمد بن عبدالعزيز», «الشيح د محمد عبد العزيز»): any form of alef, ه or ة, ي or ى, with
 * or without the space in «عبد العزيز», with or without «بن» between the names.
 */
function tawhed_title_name_patterns() {
	static $out = null;
	if ( null === $out ) {
		$out = array();
		foreach ( (array) get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) ) as $t ) {
			if ( ! $t instanceof WP_Term ) {
				continue;
			}
			$n     = preg_replace( '/^' . tawhed_title_honorific() . '/u', '', tawhed_normalize_ar( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ) );
			$words = array_values( array_filter( preg_split( '/\s+/u', tawhed_title_no_bin( $n ) ), fn( $w ) => '' !== $w ) );
			if ( count( $words ) < 2 ) {
				continue; // one word alone would be found inside other words
			}
			$letters = function ( $w ) {
				$p = '';
				foreach ( preg_split( '//u', $w, -1, PREG_SPLIT_NO_EMPTY ) as $c ) {
					$p .= ( array( 'ا' => '[اأإآ]', 'ه' => '[هة]', 'ي' => '[يى]' )[ $c ] ?? preg_quote( $c, '/' ) ) . '[\x{064B}-\x{0652}\x{0640}]*';
				}
				return $p;
			};
			$out[] = implode( '\s*(?:(?:بن|ابن)\s+)?', array_map( $letters, $words ) );
		}
	}
	return $out;
}

/** Whether the word before a place in a title makes the name there its topic («ترجمة الشيخ فلان», «الرد على فلان»). */
function tawhed_title_topic_before( $t, $offset ) {
	// The word before (and the two before, for «الرد على»): «على فلان» keeps him too, so no «تعليق على في مسألة» is left.
	$two = preg_match( '/(?:(\S+)\s+)?(\S+)\s*$/u', substr( (string) $t, 0, $offset ), $w ) ? array( tawhed_normalize_ar( $w[1] ), tawhed_normalize_ar( $w[2] ) ) : array( '', '' );
	return (bool) preg_match( '/^(?:ترجمه|سيره|وفاه|رثاء|نعي|مناقب|عن|حول|الرد|رد)$/u', $two[1] ) || 'علي' === $two[1];
}

/** Whether a piece of text names one of the site's sheikhs. */
function tawhed_title_has_sheikh( $text ) {
	$n = str_replace( ' ', '', tawhed_title_no_bin( tawhed_normalize_ar( $text ) ) );
	foreach ( tawhed_title_sheikh_names() as $name ) {
		if ( false !== mb_strpos( $n, $name ) ) {
			return true;
		}
	}
	return false;
}

/** The words that open a sheikh's name: «فضيلة», «الشيخ», «الدكتور», «د/»… with «ل» or «مع» before them. */
function tawhed_title_honorific() {
	return '(?:مع\s+|ل(?=فضيل|سماح|معال|ال|ل)|لـ\s*)?(?:(?:صاحب\s+)?(?:فضيلة|فضيله|سماحة|سماحه|معالي)\s+)?'
		. '(?:(?:الشيخ|للشيخ|الشيخة|الشيح|للشيح|لشيخنا|شيخنا|الدكتور|للدكتور|الدكتورة|د\s*[\/\.]|د(?=\s)|الأستاذ|الاستاذ|للأستاذ|العلامة|العلامه|المحدث|الإمام|الامام|القارئ|المقرئ)\s*)+';
}

/**
 * A YouTube title made fit for the site.
 *
 * @param string $raw The title as it came.
 */
function tawhed_clean_title( $raw ) {
	$t = html_entity_decode( (string) $raw, ENT_QUOTES, 'UTF-8' );
	// Emoji, arrows, stars and other signs.
	$t = preg_replace( '/[\x{1F000}-\x{1FAFF}\x{2190}-\x{21FF}\x{2300}-\x{23FF}\x{2460}-\x{24FF}\x{25A0}-\x{27BF}\x{2900}-\x{297F}\x{2B00}-\x{2BFF}\x{3030}\x{303D}\x{FE0F}\x{200D}\x{20E3}\x{2022}\x{2023}]/u', ' ', $t );
	// Hashtags, and a «#» alone.
	$t = preg_replace( '/#[\p{L}\p{N}_]+|#/u', ' ', $t );
	// Tags: in brackets, or alone ones that are never part of a title.
	$tags = 'HD|FHD|4K|1080p?|720p?|حصري(?:ا|ًا|اً)?|جديد|بث\s+مباشر|مباشر|كامل(?:ة|ه)?|Live|Shorts?|شورتس|مترجم|Official';
	$t    = preg_replace( '/[\[\(\{【]\s*(?:' . $tags . ')\s*[\]\)\}】]/iu', ' ', $t );
	$t    = preg_replace( '/(?<![\p{L}])(?:HD|4K|Shorts?|شورتس)(?![\p{L}])/iu', ' ', $t );
	// The site's own phrases.
	foreach ( tawhed_title_strip_phrases() as $p ) {
		$t = str_ireplace( $p, ' ', $t );
	}
	// Pieces between separators that only name the sheikh are dropped («الشيخ فلان | العنوان»).
	$parts = preg_split( '/\s*(?:\|{1,2}|｜|–|—|\s-\s|\s_\s|\sـ+\s)\s*/u', ' ' . $t . ' ' );
	$keep  = array();
	foreach ( $parts as $p ) {
		$p = trim( $p );
		if ( '' === $p || preg_match( '/^(?:' . $tags . ')$/iu', $p ) ) {
			continue; // empty, or a tag alone («بث مباشر | …»)
		}
		$opens = preg_match( '/^' . tawhed_title_honorific() . '/u', $p ) && preg_match( '/^' . tawhed_title_honorific() . '\S/u', $p );
		if ( ( $opens || tawhed_title_has_sheikh( $p ) ) && count( preg_split( '/\s+/u', $p ) ) <= 8 && ( $opens || tawhed_title_sheikh_only( $p ) ) ) {
			continue;
		}
		$keep[] = $p;
	}
	if ( $keep ) {
		$t = implode( ' - ', $keep );
	}
	// The sheikh's name with his titles at the end («… لفضيلة الشيخ الدكتور فلان حفظه الله»).
	if ( preg_match_all( '/(?<=^|\s)' . tawhed_title_honorific() . '/u', $t, $m, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m[0] as $hit ) {
			if ( '' === trim( $hit[0] ) || 0 === $hit[1] || tawhed_title_topic_before( $t, $hit[1] ) ) {
				continue;
			}
			$tail  = substr( $t, $hit[1] );
			$words = count( preg_split( '/\s+/u', trim( $tail ) ) );
			// Only the name (and its titles) to the end: «كلمة الشيخ فلان في عرس» keeps «في عرس» (the name alone goes below).
			$named = tawhed_title_sheikh_only( $tail ) || preg_match( '/^\s*(?:مع\s+|ل|لـ\s*)?(?:صاحب\s+)?(?:فضيل|سماح|معال)/u', $tail ) || preg_match( '/(?:حفظه|رحمه|غفر\s+له)\s+الله(?:\s+تعالى)?\s*$/u', $tail );
			if ( $named && $words <= 10 ) {
				$t = substr( $t, 0, $hit[1] );
				break;
			}
		}
	}
	// A site sheikh's name, with its titles before it and «حفظه الله» after it, wherever it is left («تعليق الشيخ د. فلان
	// على مقطع» → «تعليق على مقطع»; owner, 15 Dec 2026).
	// Not where the name is what the title is about («ترجمة الشيخ فلان», «الرد على فلان»), and not when nothing would be left.
	$before = $t;
	foreach ( tawhed_title_name_patterns() as $name ) {
		$t = preg_replace_callback(
			'/(?:(?<=^)|(?<=[\s\(\[\-–—|:]))(?:' . tawhed_title_honorific() . ')?' . $name . '(?:\s*(?:حفظه|رحمه)\s+الله(?:\s+تعالى)?)?(?![\p{L}])/u',
			fn( $m ) => tawhed_title_topic_before( $t, $m[0][1] ) ? $m[0][0] : ' ',
			$t,
			-1,
			$count,
			PREG_OFFSET_CAPTURE
		);
	}
	if ( mb_strlen( trim( preg_replace( '/[^\p{L}\p{N}]+/u', '', $t ) ) ) < 2 ) {
		$t = $before;
	}
	// Titles left at the end without a name («… لفضيلة», «… فضيلة الشيح»).
	$t = preg_replace( '/(?:^|\s)(?:ل|لـ\s*)?(?:فضيلة|فضيله|سماحة)(?:\s+(?:الشيخ|الشيح|الدكتور|د\.?|د\/))*\s*$/u', '', $t );
	$t = preg_replace( '/(?:^|\s)(?:ال|لل)شيح(?:\s+(?:الدكتور|د\.?|د\/))?\s*$/u', '', $t ); // «الشيح»: a slip, never a word of a title
	$t = preg_replace( '/\s*[\-–—|:]\s*(?:ل|لـ\s*)?(?:الشيخ|للشيخ|الدكتور|للدكتور|د\.?|د\/)(?:\s+(?:الدكتور|د\.?|د\/))?\s*$/u', '', $t );
	$t = preg_replace( '/\s+/u', ' ', $t );
	$t = preg_replace( '/([\(\[«])\s+/u', '$1', $t );
	$t = preg_replace( '/\s+([\)\]»])/u', '$1', $t );
	$t = preg_replace( '/[\(\[]\s*[\)\]]/u', '', $t ); // brackets left empty
	$t = preg_replace( '/(?<=[\p{L}\p{N}])([\(\[])/u', ' $1', $t ); // «على( رسالة» → «على (رسالة»
	$t = preg_replace( '/^[\s\-–—_|:،,.؛~*]+|[\s\-–—_|:،,.؛~*]+$/u', '', $t );
	// A title wholly in brackets: without them («(حكم …)» → «حكم …»).
	if ( preg_match( '/^[\(\[«]([^\(\)\[\]«»]+)[\)\]»]$/u', $t, $m ) ) {
		$t = trim( $m[1] );
	}
	return '' !== $t ? $t : trim( wp_strip_all_tags( (string) $raw ) );
}

/** A piece that is only the sheikh's name (with his titles), nothing of the lesson. */
function tawhed_title_sheikh_only( $p ) {
	$n = tawhed_normalize_ar( preg_replace( '/^' . tawhed_title_honorific() . '/u', '', $p ) );
	$n = preg_replace( '/(?:حفظه|رحمه)\s+الله(?:\s+تعالي)?/u', '', $n );
	$flat = str_replace( ' ', '', tawhed_title_no_bin( $n ) );
	foreach ( tawhed_title_sheikh_names() as $name ) {
		if ( false !== mb_strpos( $flat, $name ) && mb_strlen( $flat ) - mb_strlen( $name ) <= 3 ) {
			return true;
		}
	}
	return false;
}

/**
 * The number of a numbered lesson and the series it belongs to, from its title: «المجلس الخامس شرح تجريد التوحيد»
 * → «شرح تجريد التوحيد», 5. Also «الدرس 12», «الحلقة الحادية والعشرون», «رقم 3», «(7)», «ح 4», «05 - …».
 *
 * @param string $title A title (cleaned).
 * @return array|null [ 'name' => series name, 'order' => number, 'before' => the words before the number, 'after' => those after ]
 */
function tawhed_title_series( $title ) {
	$tokens = preg_split( '/\s+/u', trim( (string) $title ) );
	$norm   = array_map( fn( $w ) => tawhed_normalize_ar( strtr( $w, array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' ) ) ), $tokens );
	$norm   = array_map( fn( $w ) => preg_replace( '/[:،,.؛\-]+$/u', '', $w ), $norm ); // «عشرة:» is «عشرة»
	$units  = array( 'الاول' => 1, 'الاولي' => 1, 'الحادي' => 1, 'الحاديه' => 1, 'الثاني' => 2, 'الثانيه' => 2, 'الثالث' => 3, 'الثالثه' => 3, 'الرابع' => 4, 'الرابعه' => 4, 'الخامس' => 5, 'الخامسه' => 5, 'السادس' => 6, 'السادسه' => 6, 'السابع' => 7, 'السابعه' => 7, 'الثامن' => 8, 'الثامنه' => 8, 'التاسع' => 9, 'التاسعه' => 9, 'العاشر' => 10, 'العاشره' => 10 );
	$tens   = array( 'العشرون' => 20, 'العشرين' => 20, 'الثلاثون' => 30, 'الثلاثين' => 30, 'الاربعون' => 40, 'الاربعين' => 40, 'الخمسون' => 50, 'الخمسين' => 50, 'الستون' => 60, 'الستين' => 60, 'السبعون' => 70, 'السبعين' => 70, 'الثمانون' => 80, 'الثمانين' => 80, 'التسعون' => 90, 'التسعين' => 90, 'المائه' => 100, 'المئه' => 100 );
	$keys   = '/^(?:ال|و?ب?ال)?(?:مجلس|درس|حلقه|محاضره|لقاء|جزء|مقطع|شريط|خطبه|حصه)$/u';
	$num    = 0;
	$from   = -1;
	$len    = 0;
	// An ordinal or a number at token $i: [value, tokens used].
	$read = function ( $i ) use ( $norm, $units, $tens ) {
		$w = $norm[ $i ] ?? '';
		if ( preg_match( '/^\(?(\d{1,4})\)?[:\-]?$/u', $w, $d ) ) {
			return array( (int) $d[1], 1 );
		}
		if ( isset( $tens[ $w ] ) ) {
			return array( $tens[ $w ], 1 );
		}
		if ( isset( $units[ $w ] ) ) {
			$u    = $units[ $w ];
			$next = $norm[ $i + 1 ] ?? '';
			if ( in_array( $next, array( 'عشر', 'عشره' ), true ) ) {
				return array( 10 + ( 1 === $u && in_array( $w, array( 'الاول', 'الاولي' ), true ) ? 1 : $u ), 2 );
			}
			$t = preg_replace( '/^و/u', '', $next );
			if ( isset( $tens[ $t ] ) && 'و' === mb_substr( $next, 0, 1 ) ) {
				return array( $tens[ $t ] + $u, 2 );
			}
			if ( 'الحادي' === $w || 'الحاديه' === $w ) {
				return null; // «الحادي» alone is not a number
			}
			return array( $u, 1 );
		}
		return null;
	};
	$n = count( $norm );
	for ( $i = 0; $i < $n && ! $num; $i++ ) {
		if ( preg_match( $keys, $norm[ $i ] ) ) {
			$j = $i + 1;
			if ( 'رقم' === ( $norm[ $j ] ?? '' ) ) {
				$j++;
			}
			$r = $read( $j );
			if ( $r ) {
				$num  = $r[0];
				$from = $i;
				$len  = $j - $i + $r[1];
			}
		} elseif ( 'رقم' === $norm[ $i ] || 'ح' === $norm[ $i ] ) {
			$r = $read( $i + 1 );
			if ( $r && is_numeric( preg_replace( '/\D/', '', $norm[ $i + 1 ] ) ) ) {
				$num  = $r[0];
				$from = $i;
				$len  = 1 + $r[1];
			}
		} elseif ( preg_match( '/^ح(\d{1,4})$/u', $norm[ $i ], $d ) || preg_match( '/^[\(\[](\d{1,4})[\)\]]$/u', $norm[ $i ], $d ) ) {
			$num  = (int) $d[1];
			$from = $i;
			$len  = 1;
		}
	}
	// A number first («05 - البداية») or last («شرح الأربعين 5»).
	if ( ! $num && $n > 2 && preg_match( '/^(\d{1,4})[\.\-_:)]?$/u', $norm[0], $d ) ) {
		$num  = (int) $d[1];
		$from = 0;
		$len  = 1;
	} elseif ( ! $num && $n > 2 && preg_match( '/^(\d{1,4})$/u', $norm[ $n - 1 ], $d ) ) {
		$num  = (int) $d[1];
		$from = $n - 1;
		$len  = 1;
	}
	if ( $num < 1 || $num > 999 ) {
		return null;
	}
	$before = implode( ' ', array_slice( $tokens, 0, $from ) );
	$after  = implode( ' ', array_slice( $tokens, $from + $len ) );
	array_splice( $tokens, $from, $len );
	$name = implode( ' ', $tokens );
	$name = preg_replace( '/^[\s\-–—_|:،,.؛]+|[\s\-–—_|:،,.؛]+$/u', '', $name );
	$name = preg_replace( '/^(?:من|في)\s+/u', '', $name );
	$name = preg_replace( '/^[\s\-–—_|:،,.؛]+|[\s\-–—_|:،,.؛]+$/u', '', $name );
	if ( count( preg_split( '/\s+/u', $name ) ) < 2 ) {
		$name = ''; // «المجلس الخامس» alone: its number, and no series name
	}
	return array( 'name' => $name, 'order' => $num, 'before' => $before, 'after' => $after );
}

/** The site's series of that name, if there is one (for one sheikh when several have it). */
function tawhed_title_series_find( $name, $sheikh_id = 0 ) {
	$want = str_replace( ' ', '', tawhed_normalize_ar( $name ) );
	$hits = array();
	foreach ( (array) get_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => false ) ) as $t ) {
		if ( $t instanceof WP_Term && str_replace( ' ', '', tawhed_normalize_ar( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ) ) === $want ) {
			$hits[] = $t;
		}
	}
	if ( count( $hits ) > 1 && $sheikh_id ) {
		foreach ( $hits as $t ) {
			if ( (int) get_term_meta( $t->term_id, 'tawhed_sheikh', true ) === (int) $sheikh_id ) {
				return (int) $t->term_id;
			}
		}
	}
	return $hits ? (int) $hits[0]->term_id : 0;
}

// The phrases to take out, kept by an editor from the review list (tawhed/v1/title-strip).
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/title-strip',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => fn() => current_user_can( 'edit_posts' ),
					'callback'            => fn() => array( 'phrases' => tawhed_title_strip_phrases() ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => fn() => current_user_can( 'edit_others_posts' ),
					'args'                => array( 'phrases' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'required' => true ) ),
					'callback'            => function ( WP_REST_Request $r ) {
						$list = array_slice( array_values( array_unique( array_filter( array_map( fn( $p ) => mb_substr( sanitize_text_field( $p ), 0, 120 ), (array) $r['phrases'] ), fn( $p ) => mb_strlen( $p ) >= 2 ) ) ), 0, 100 );
						update_option( 'tawhed_title_strip', implode( "\n", $list ), false );
						return array( 'phrases' => $list );
					},
				),
			)
		);
		// Titles cleaned and their series, many at once (the review list).
		register_rest_route(
			'tawhed/v1',
			'/clean-titles',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_posts' ),
				'args'                => array( 'titles' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'required' => true ) ),
				'callback'            => function ( WP_REST_Request $r ) {
					$out = array();
					foreach ( array_slice( (array) $r['titles'], 0, 500 ) as $raw ) {
						$c     = tawhed_clean_title( $raw );
						$s     = tawhed_title_series( $c );
						$sp    = tawhed_split_title_and_sheikh( $raw );
						$sh    = $sp['sheikh_id'] ? get_term( (int) $sp['sheikh_id'] ) : null;
						$out[] = array( 'title' => $c, 'series' => $s ? $s['name'] : '', 'order' => $s ? $s['order'] : 0, 'sheikh' => $sh instanceof WP_Term ? $sh->name : '' );
					}
					return array( 'items' => $out );
				},
			)
		);
	}
);

/**
 * Number words as digits («المجلس الخامس» → «المجلس 5», «الحادي والعشرون» → «21»), for Latin file names (owner,
 * 14 Dec 2026: «الأعداد يحولها لأرقام»). Words, spaces, dashes and underscores between them become single spaces.
 *
 * @param string $text A name.
 */
function tawhed_words_to_digits( $text ) {
	$words = preg_split( '/[\s_\-]+/u', trim( (string) $text ) );
	$norm  = array_map( fn( $w ) => tawhed_normalize_ar( $w ), $words );
	$units = array( 'الاول' => 1, 'الاولي' => 1, 'الثاني' => 2, 'الثانيه' => 2, 'الثالث' => 3, 'الثالثه' => 3, 'الرابع' => 4, 'الرابعه' => 4, 'الخامس' => 5, 'الخامسه' => 5, 'السادس' => 6, 'السادسه' => 6, 'السابع' => 7, 'السابعه' => 7, 'الثامن' => 8, 'الثامنه' => 8, 'التاسع' => 9, 'التاسعه' => 9, 'العاشر' => 10, 'العاشره' => 10 );
	$tens  = array( 'العشرون' => 20, 'العشرين' => 20, 'الثلاثون' => 30, 'الثلاثين' => 30, 'الاربعون' => 40, 'الاربعين' => 40, 'الخمسون' => 50, 'الخمسين' => 50, 'الستون' => 60, 'الستين' => 60, 'السبعون' => 70, 'السبعين' => 70, 'الثمانون' => 80, 'الثمانين' => 80, 'التسعون' => 90, 'التسعين' => 90, 'المائه' => 100, 'المئه' => 100 );
	$out   = array();
	$n     = count( $words );
	for ( $i = 0; $i < $n; $i++ ) {
		$w    = $norm[ $i ];
		$next = $norm[ $i + 1 ] ?? '';
		$one  = in_array( $w, array( 'الحادي', 'الحاديه' ), true ) ? 1 : ( $units[ $w ] ?? 0 );
		if ( $one && in_array( $next, array( 'عشر', 'عشره' ), true ) ) { // الحادي عشر … التاسع عشر
			$out[] = (string) ( 10 + $one );
			$i++;
			continue;
		}
		$t = preg_replace( '/^و/u', '', $next );
		if ( $one && 'و' === mb_substr( $next, 0, 1 ) && isset( $tens[ $t ] ) ) { // الحادي والعشرون
			$out[] = (string) ( $tens[ $t ] + $one );
			$i++;
			continue;
		}
		if ( isset( $units[ $w ] ) ) {
			$out[] = (string) $units[ $w ];
		} elseif ( isset( $tens[ $w ] ) ) {
			$out[] = (string) $tens[ $w ];
		} else {
			$out[] = $words[ $i ];
		}
	}
	return implode( ' ', $out );
}
