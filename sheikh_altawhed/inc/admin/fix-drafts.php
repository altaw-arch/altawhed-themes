<?php
/**
 * «مراجعة المسودات» (الاستيراد): the import's drafts that a clear rule settles.
 *
 * Before 0.6.1 an item of a videos category whose only media was an audio file was kept as a draft «قد يناسب الصوتيات»
 * (and its audio link was not saved). The approved rule decides it: sound without a video belongs to الصوتيات. Each such
 * draft is moved to الصوتيات with the audio link read again from its old post (still on the site), and published when it
 * has its sheikh. Every other draft is listed with its reason, untouched.
 */

defined( 'ABSPATH' ) || exit;

/** The first audio file named in an old post's text, or ''. */
function tawhed_fd_audio_in( $html ) {
	$html = html_entity_decode( (string) $html, ENT_QUOTES, 'UTF-8' );
	if ( preg_match( '#https?://[^\s"\'<>\]]+?\.(?:mp3|m4a|aac|ogg|opus|wav)(?:\?[^\s"\'<>]*)?#iu', $html, $m ) ) {
		return $m[0];
	}
	return '';
}

/** What one draft needs: ['id','title','type','reason','fix' => bool, 'audio' => url]. */
function tawhed_fd_check( $post ) {
	$src   = (int) get_post_meta( $post->ID, 'tawhed_source_id', true );
	$old   = $src ? get_post( $src ) : null;
	$media = (string) get_post_meta( $post->ID, 'tawhed_media_url', true );
	$kind  = (string) get_post_meta( $post->ID, 'tawhed_media_kind', true );
	$skh   = get_the_terms( $post->ID, 'tawhed_sheikh' );
	$row   = array( 'id' => $post->ID, 'title' => get_the_title( $post ), 'type' => $post->post_type, 'edit' => get_edit_post_link( $post->ID, 'raw' ), 'fix' => false, 'note' => (string) get_post_meta( $post->ID, '_tawhed_import_note', true ), 'why' => array(), 'urls' => array(), 'audio' => '', 'publish' => false );
	if ( 'tawhed_video' === $post->post_type && ( '' === $media || ! preg_match( '#youtube|\.(mp4|webm|mov|m3u8)(\?|$)#i', $media ) ) ) {
		$audio = $old && 'post' === $old->post_type ? tawhed_fd_audio_in( $old->post_content ) : '';
		if ( '' === $audio && preg_match( '#\.(mp3|m4a|aac|ogg|opus|wav)(\?|$)#i', $media ) ) {
			$audio = $media;
		}
		if ( $audio ) {
			$row['fix']     = true;
			$row['audio']   = $audio;
			$row['publish'] = $skh && ! is_wp_error( $skh );
			$row['reason']  = 'ملف صوتي في المرئيات: يُنقل إلى الصوتيات' . ( $row['publish'] ? ' ويُنشر' : ' (يبقى مسودة: بلا شيخ)' );
			return $row;
		}
	}
	// Left as it is, with its reason.
	list( $key, $s ) = tawhed_section_by_type( $post->post_type );
	$why = array();
	if ( $s && ! in_array( $s['media'], array( 'none', 'av' ), true ) && '' === $media ) {
		$why[] = 'بلا رابط';
	}
	if ( 'tawhed_recitation' === $post->post_type && ! (int) get_post_meta( $post->ID, 'tawhed_surah', true ) && '' === (string) get_post_meta( $post->ID, 'tawhed_rec_kind', true ) ) {
		$why[] = 'السورة غير معروفة';
	}
	if ( $s && $s['people'] && ! in_array( $key, array( 'book', 'article' ), true ) && ( ! $skh || is_wp_error( $skh ) ) ) {
		$why[] = 'بلا شيخ';
	}
	if ( 'tawhed_magazine' === $post->post_type && ( ! get_post_meta( $post->ID, 'tawhed_year', true ) || ! get_post_meta( $post->ID, 'tawhed_hmonth', true ) ) ) {
		$why[] = 'شهر العدد أو سنته غير معروف';
	}
	// The rest of what the import calls a gap (assets/admin/importer.js), so that both say the same (owner, 27 Dec 2026).
	$text = '' !== trim( wp_strip_all_tags( (string) $post->post_content, true ) );
	if ( 'book' === $key && '' === (string) get_post_meta( $post->ID, 'tawhed_author', true ) && ( ! $skh || is_wp_error( $skh ) ) ) {
		$why[] = 'المؤلف غير معروف';
	}
	if ( 'consult' === $key && '' === $media ) {
		if ( '' === trim( (string) get_post_meta( $post->ID, 'tawhed_question', true ) ) ) {
			$why[] = 'لا نص منفصل للسؤال';
		}
		if ( ! $text ) {
			$why[] = 'لا جواب مكتوب ولا تسجيل';
		}
	}
	if ( in_array( $key, array( 'article', 'msh' ), true ) && ! $text && '' === $media ) {
		$why[] = 'بلا نص';
	}
	// Its links, checked by the screen a few at a time (a YouTube address always answers: not asked).
	if ( preg_match( '#^https?://#i', $media ) && ! preg_match( '#youtu\.?be#i', $media ) ) {
		$row['urls'][] = array( 'url' => $media, 'att' => false );
	}
	foreach ( (array) ( get_post_meta( $post->ID, 'tawhed_attachments', true ) ?: array() ) as $a ) {
		if ( is_array( $a ) && preg_match( '#^https?://#i', (string) ( $a['url'] ?? '' ) ) && ! preg_match( '#youtu\.?be#i', $a['url'] ) ) {
			$row['urls'][] = array( 'url' => (string) $a['url'], 'att' => true );
		}
	}
	$row['reason'] = $why ? implode( '، ', $why ) : 'جاهزة للنشر';
	$row['why']    = $why;
	return $row;
}

/** A link's state: { ok: true | false | null (no answer), code, fixed: the archive's copy that works, or '' }. */
function tawhed_fd_link( $url ) {
	if ( function_exists( 'tawhed_importer_check_link' ) ) {
		$c = tawhed_importer_check_link( $url );
		return array( 'ok' => $c['ok'], 'code' => (int) $c['code'], 'fixed' => (string) $c['fixed'] );
	}
	$r = tawhed_relink_check_url( $url );
	return array( 'ok' => 'ok' === $r ? true : ( 'missing' === $r ? false : null ), 'code' => 'missing' === $r ? 404 : 0, 'fixed' => '' );
}

add_action(
	'rest_api_init',
	function () {
		$admin = fn() => current_user_can( 'manage_options' );
		register_rest_route(
			'tawhed/v1',
			'/fix-drafts',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $admin,
					'callback'            => function () {
						$q = new WP_Query(
							array(
								'post_type'      => array_map( fn( $s ) => $s['type'], array_values( tawhed_sections() ) ),
								'post_status'    => 'draft',
								'posts_per_page' => 500,
								'orderby'        => 'ID',
								'order'          => 'ASC',
								'meta_query'     => array( array( 'key' => 'tawhed_source_id', 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
							)
						);
						return rest_ensure_response( array( 'items' => array_map( 'tawhed_fd_check', $q->posts ), 'total' => (int) $q->found_posts ) );
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $admin,
					'args'                => array(
						'ids' => array( 'required' => true, 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
						'recs' => array( // recitations: what their titles say (recDetect)
							'type'    => 'array',
							'default' => array(),
							'items'   => array(
								'type'       => 'object',
								'properties' => array(
									'id'     => array( 'type' => 'integer' ),
									'surahs' => array( 'type' => 'array', 'items' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 114 ) ),
									'kind'   => array( 'type' => 'string' ),
									'riwaya' => array( 'type' => 'string' ),
								),
							),
						),
						'do'  => array( 'required' => true, 'type' => 'string', 'enum' => array( 'publish', 'draft' ) ), // draft: the last batch taken back
					),
					'callback'            => function ( WP_REST_Request $req ) {
						$done = array();
						$back = 'draft' === $req['do'];
						$recs = array_column( (array) $req['recs'], null, 'id' );
						foreach ( array_slice( array_map( 'absint', (array) $req['ids'] ), 0, 200 ) as $id ) {
							$p = get_post( $id );
							// Only the import's own items of our sections.
							if ( ! $p || ! tawhed_section_by_type( $p->post_type )[0] || ! metadata_exists( 'post', $id, 'tawhed_source_id' ) ) {
								continue;
							}
							if ( $back ) {
								if ( 'publish' === $p->post_status && get_post_meta( $id, '_tawhed_fd_published', true ) ) {
									delete_post_meta( $id, '_tawhed_fd_published' );
									wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
									$done[] = $id;
								}
								continue;
							}
							if ( 'draft' !== $p->post_status ) {
								continue;
							}
							if ( isset( $recs[ $id ] ) && 'tawhed_recitation' === $p->post_type ) {
								$rec = $recs[ $id ];
								$sur = array_values( array_map( 'absint', (array) ( $rec['surahs'] ?? array() ) ) );
								update_post_meta( $id, 'tawhed_surah', $sur[0] ?? 0 );
								update_post_meta( $id, 'tawhed_surahs', implode( ',', $sur ) );
								update_post_meta( $id, 'tawhed_rec_kind', sanitize_key( (string) ( $rec['kind'] ?? '' ) ) );
								$rw = '' !== (string) ( $rec['riwaya'] ?? '' ) ? get_term_by( 'name', (string) $rec['riwaya'], 'tawhed_riwaya' ) : false;
								if ( $rw ) {
									wp_set_object_terms( $id, array( (int) $rw->term_id ), 'tawhed_riwaya' );
								}
							}
							$r = tawhed_fd_check( $p );
							// With its own (old) date: a draft without one would be given today's and stand among the new.
							$pub = array( 'ID' => $id, 'post_status' => 'publish', 'post_date' => $p->post_date, 'edit_date' => true );
							if ( ! $r['fix'] ) {
								// A dead link whose copy in the archive works: that copy.
								$c = $r['urls'] && ! $r['urls'][0]['att'] ? get_transient( 'tawhed_chk_' . md5( esc_url_raw( $r['urls'][0]['url'] ) ) ) : false;
								if ( is_array( $c ) && false === $c['ok'] && ! empty( $c['fixed'] ) ) {
									// Asked again (that answer may be a day old), and logged: it can be undone from «تحديث الروابط».
									delete_transient( 'tawhed_chk_' . md5( esc_url_raw( $r['urls'][0]['url'] ) ) );
									$c = tawhed_fd_link( $r['urls'][0]['url'] );
									if ( false === $c['ok'] && '' !== $c['fixed'] ) {
										tawhed_relink_apply( $r['urls'][0]['url'], esc_url_raw( $c['fixed'] ), false, 'نسخة الأرشيف بدل رابط لا يعمل', array( 'posts' => array( $id ) ) );
									}
								}
								update_post_meta( $id, '_tawhed_fd_published', time() );
								wp_update_post( $pub );
								$done[] = $id;
								continue;
							}
							// To الصوتيات, with its audio link; the video categories do not belong there.
							wp_set_object_terms( $id, array(), 'tawhed_video_cat' );
							set_post_type( $id, 'tawhed_audio' );
							update_post_meta( $id, 'tawhed_media_url', esc_url_raw( $r['audio'] ) );
							update_post_meta( $id, 'tawhed_media_kind', 'file' );
							delete_post_meta( $id, 'tawhed_youtube_id' );
							delete_post_meta( $id, 'tawhed_is_short' );
							update_post_meta( $id, '_tawhed_moved_from', 'tawhed_video' );
							if ( $r['publish'] ) {
								update_post_meta( $id, '_tawhed_fd_published', time() );
								wp_update_post( $pub );
							}
							if ( $r['publish'] ) {
								$done[] = $id;
							}
						}
						if ( function_exists( 'tawhed_front_invalidate' ) ) {
							tawhed_front_invalidate();
						}
						return rest_ensure_response( array( 'done' => $done ) );
					},
				),
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/fix-drafts/links',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'args'                => array( 'urls' => array( 'required' => true, 'type' => 'array', 'maxItems' => 5, 'items' => array( 'type' => 'string' ) ) ),
				'callback'            => fn( WP_REST_Request $req ) => rest_ensure_response( array( 'results' => array_map( 'tawhed_fd_link', array_values( (array) $req['urls'] ) ) ) ),
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		$GLOBALS['tawhed_fix_drafts_hook'] = add_management_page( 'مراجعة المسودات', 'مراجعة المسودات', 'manage_options', 'tawhed-fix-drafts', 'tawhed_fix_drafts_render' );
	}
);

function tawhed_fix_drafts_render() {
	echo '<div class="wrap">' . tawhed_import_tabs( 'tawhed-fix-drafts' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
	?>
	<div class="tve" dir="rtl" id="tfd">
		<div class="tve-head"><h1><i class="ti ti-file-check"></i> مراجعة مسودات النقل</h1></div>
		<p class="hint">ما حفظه الاستيراد مسودة، وما ينقص كل مادة. الجاهز محدد من نفسه: اضغط «نشر المحدد» لينشر كله مرة واحدة.</p>
		<div class="tve-card"><div class="tve-body">
			<p id="tfdMsg" class="tve-loading">جارٍ الفحص…</p>
			<div class="tve-row tfd-bar" id="tfdBar" hidden>
				<span class="tfd-tabs" role="group" aria-label="العرض"><button type="button" data-show="all">الكل <b></b></button><button type="button" data-show="ready">الجاهز <b></b></button><button type="button" data-show="gap">فيه نقص <b></b></button></span>
				<button type="button" class="tve-btn" id="tfdStop" hidden><i class="ti ti-player-stop"></i>إيقاف الفحص</button>
				<button type="button" class="tve-btn" id="tfdUndo" hidden><i class="ti ti-arrow-back-up"></i>إعادة آخر دفعة إلى المسودات</button>
				<button type="button" class="tve-btn pri" id="tfdGo" disabled><i class="ti ti-check"></i><span>نشر المحدد</span></button>
			</div>
			<div class="tvi-tablewrap"><table class="tvi-table tfd-table"><thead><tr><th class="c"><input type="checkbox" id="tfdAll" aria-label="تحديد الكل"></th><th>المادة</th><th>القسم</th><th>حالها</th></tr></thead><tbody id="tfdRows"></tbody></table></div>
		</div></div>
	</div></div>
	<?php
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( empty( $GLOBALS['tawhed_fix_drafts_hook'] ) || $hook !== $GLOBALS['tawhed_fix_drafts_hook'] ) {
			return;
		}
		wp_enqueue_style( 'tawhed-importer', TAWHED_URI . '/assets/admin/importer.css', array( 'tawhed-admin' ), TAWHED_VERSION );
		$labels = array();
		foreach ( tawhed_sections() as $s ) {
			$labels[ $s['type'] ] = $s['plural'];
		}
		wp_add_inline_style(
			'tawhed-importer',
			'.tfd-bar{align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px}.tfd-bar #tfdGo{margin-inline-start:auto}.tfd-tabs{display:inline-flex;border:1px solid var(--line);border-radius:12px;overflow:hidden}'
			. '.tfd-tabs button{all:unset;box-sizing:border-box;cursor:pointer;padding:8px 14px;font:600 13px Cairo,sans-serif;color:var(--ink-2)}.tfd-tabs button+button{border-inline-start:1px solid var(--line)}.tfd-tabs button.on{background:var(--green);color:#fff}.tfd-tabs button:focus-visible{outline:2px solid var(--gold);outline-offset:-2px}.tfd-tabs b{font-weight:700;opacity:.8}'
			. '.tfd-table .c{width:34px;text-align:center}.tfd-table .c input{margin:0}'
			// Phones (owner, 27 Dec 2026: the table was cut at the edge): each item is a card, its state under its title.
			. '@media(max-width:700px){.tfd-bar #tfdGo{margin-inline-start:0;flex:1 1 100%;justify-content:center}.tfd-tabs{flex:1 1 100%}.tfd-tabs button{flex:1;text-align:center;padding:8px 6px}'
			. '.tfd-table,.tfd-table thead,.tfd-table tbody{display:block}.tfd-table tr{display:grid;grid-template-columns:42px minmax(0,1fr);align-items:start;padding:10px 6px;border-top:1px solid var(--sand,#EFE9DC)}.tfd-table thead{position:sticky;top:0;z-index:1;background:var(--sand,#F7F3EA)}.tfd-table thead tr{border:0;padding:6px}.tfd-table th{position:static;padding:4px}.tfd-table th:nth-child(n+3){display:none}'
			. '.tfd-table td{display:block;grid-column:2;border:0;padding:2px 4px;min-width:0;max-width:none;overflow-wrap:anywhere}.tfd-table td.t{min-width:0;max-width:none}.tfd-table .c{grid-column:1;grid-row:1/4;width:auto}.tfd-table td[colspan]{grid-column:1/-1}.tfd-table td:nth-child(3){font-size:12px;color:var(--ink-2)}}'
		);
		wp_enqueue_script( 'tawhed-fix-drafts', TAWHED_URI . '/assets/admin/fix-drafts.js', array( 'tawhed-admin-common', 'wp-api-fetch' ), TAWHED_VERSION, true );
		wp_add_inline_script( 'tawhed-fix-drafts', 'window.TAWHED_FD=' . wp_json_encode( array( 'labels' => $labels, 'check' => true ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ';', 'before' );
	}
);
