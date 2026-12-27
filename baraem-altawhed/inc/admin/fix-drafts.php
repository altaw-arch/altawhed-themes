<?php
/**
 * «مراجعة المسودات» (تنظيم آلي): the import's drafts that a clear rule settles. (Ported from the Altawhed theme.)
 *
 * The import keeps an item as a draft when its old post has no player it knows (an embedded Google Drive or YouTube video).
 * Two rules then decide, from the old post (still on the site):
 *   - a Google Drive or YouTube address anywhere in its text (a link, not a player): it becomes the episode's link;
 *   - only a sound file (mp3 …): the item belongs to الصوتيات, with that file.
 * Such a draft is fixed and published. Every other draft is listed with its reason, untouched.
 */

defined( 'ABSPATH' ) || exit;

/** The first audio file named in an old post's text, or ''. */
function baraem_fd_audio_in( $html ) {
	$html = html_entity_decode( (string) $html, ENT_QUOTES, 'UTF-8' );
	if ( preg_match( '#https?://[^\s"\'<>\]]+?\.(?:mp3|m4a|aac|ogg|opus|wav)(?:\?[^\s"\'<>]*)?#iu', $html, $m ) ) {
		return $m[0];
	}
	return '';
}

/** The first Google Drive or YouTube address in an old post's text (as a link, not a player), or ''. */
function baraem_fd_video_in( $html ) {
	$html = html_entity_decode( (string) $html, ENT_QUOTES, 'UTF-8' );
	if ( preg_match_all( '#https?://[^\s"\'<>\]]+#iu', $html, $m ) ) {
		foreach ( $m[0] as $u ) {
			$d = baraem_detect_link( $u );
			if ( in_array( $d['kind'], array( 'drive', 'youtube' ), true ) ) {
				return $u;
			}
		}
	}
	return '';
}

/** What one draft needs: ['id','title','type','reason','fix' => bool, 'do' => link|audio, 'url' => …]. */
function baraem_fd_check( $post ) {
	$src   = (int) get_post_meta( $post->ID, 'baraem_source_id', true );
	$old   = $src ? get_post( $src ) : null;
	$media = (string) get_post_meta( $post->ID, 'baraem_media_url', true );
	$row   = array( 'id' => $post->ID, 'title' => get_the_title( $post ), 'type' => $post->post_type, 'edit' => get_edit_post_link( $post->ID, 'raw' ), 'fix' => false, 'note' => (string) get_post_meta( $post->ID, '_baraem_import_note', true ), 'why' => array(), 'urls' => array(), 'do' => '', 'url' => '', 'publish' => false );
	list( $key, $s ) = baraem_section_by_type( $post->post_type );
	$has_cat = ! $s || ! $s['cat'] || has_term( '', $s['cat'][0], $post );
	if ( 'baraem_video' === $post->post_type && '' === $media && $old && 'post' === $old->post_type ) {
		$video = baraem_fd_video_in( $old->post_content );
		$audio = '' === $video ? baraem_fd_audio_in( $old->post_content ) : '';
		if ( $video ) {
			$row = array_merge( $row, array( 'fix' => true, 'do' => 'link', 'url' => $video, 'publish' => $has_cat, 'reason' => 'رابط فيديو في نص المنشور القديم: يصير رابط الحلقة' . ( $has_cat ? ' وتُنشر' : ' (تبقى مسودة: بلا قسم)' ) ) );
			return $row;
		}
		if ( $audio ) {
			$row = array_merge( $row, array( 'fix' => true, 'do' => 'audio', 'url' => $audio, 'publish' => true, 'reason' => 'ملف صوتي فقط: يُنقل إلى الصوتيات ويُنشر' ) );
			return $row;
		}
	}
	$why = array();
	if ( '' === $media ) {
		$why[] = 'بلا رابط';
	}
	if ( ! $has_cat ) {
		$why[] = 'بلا قسم';
	}
	if ( 'baraem_recitation' === $post->post_type && ! (int) get_post_meta( $post->ID, 'baraem_surah', true ) && '' === (string) get_post_meta( $post->ID, 'baraem_rec_kind', true ) ) {
		$why[] = 'السورة غير معروفة';
	}
	if ( $old && in_array( $old->post_status, array( 'draft', 'pending' ), true ) ) {
		$why[] = 'كانت مسودة في الموقع القديم';
	}
	$row['reason'] = $why ? implode( '، ', $why ) : 'جاهزة للنشر';
	$row['why']    = $why;
	return $row;
}

add_action(
	'rest_api_init',
	function () {
		$admin = fn() => current_user_can( 'manage_options' );
		register_rest_route(
			'baraem/v1',
			'/fix-drafts',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $admin,
					'callback'            => function () {
						$q = new WP_Query(
							array(
								'post_type'      => array_map( fn( $s ) => $s['type'], array_values( baraem_sections() ) ),
								'post_status'    => 'draft',
								'posts_per_page' => 500,
								'orderby'        => 'ID',
								'order'          => 'ASC',
								'meta_query'     => array( array( 'key' => 'baraem_source_id', 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
							)
						);
						return rest_ensure_response( array( 'items' => array_map( 'baraem_fd_check', $q->posts ), 'total' => (int) $q->found_posts ) );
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
							if ( ! $p || ! baraem_section_by_type( $p->post_type )[0] || ! metadata_exists( 'post', $id, 'baraem_source_id' ) ) {
								continue;
							}
							if ( $back ) {
								if ( 'publish' === $p->post_status && get_post_meta( $id, '_baraem_fd_published', true ) ) {
									delete_post_meta( $id, '_baraem_fd_published' );
									wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
									$done[] = $id;
								}
								continue;
							}
							if ( 'draft' !== $p->post_status ) {
								continue;
							}
							if ( isset( $recs[ $id ] ) && 'baraem_recitation' === $p->post_type ) {
								$rec = $recs[ $id ];
								$sur = array_values( array_map( 'absint', (array) ( $rec['surahs'] ?? array() ) ) );
								update_post_meta( $id, 'baraem_surah', $sur[0] ?? 0 );
								update_post_meta( $id, 'baraem_surahs', implode( ',', $sur ) );
								update_post_meta( $id, 'baraem_rec_kind', sanitize_key( (string) ( $rec['kind'] ?? '' ) ) );
								$rw = '' !== (string) ( $rec['riwaya'] ?? '' ) ? get_term_by( 'name', (string) $rec['riwaya'], 'baraem_riwaya' ) : false;
								if ( $rw ) {
									wp_set_object_terms( $id, array( (int) $rw->term_id ), 'baraem_riwaya' );
								}
							}
							$r = baraem_fd_check( $p );
							// With its own (old) date: a draft without one would be given today's and stand among the new.
							$pub = array( 'ID' => $id, 'post_status' => 'publish', 'post_date' => $p->post_date, 'edit_date' => true );
							if ( ! $r['fix'] ) {
								update_post_meta( $id, '_baraem_fd_published', time() );
								wp_update_post( $pub );
								$done[] = $id;
								continue;
							}
							if ( 'link' === $r['do'] ) {
								// The episode's own link, read from its old post.
								$d = baraem_detect_link( $r['url'] );
								update_post_meta( $id, 'baraem_media_url', esc_url_raw( $r['url'] ) );
								update_post_meta( $id, 'baraem_media_kind', $d['kind'] );
								update_post_meta( $id, 'baraem_youtube_id', (string) ( $d['youtube_id'] ?? '' ) );
							} else {
								// To الصوتيات, with its audio link; the video sections and series do not belong there.
								wp_set_object_terms( $id, array(), 'baraem_video_cat' );
								wp_set_object_terms( $id, array(), 'baraem_series' );
								set_post_type( $id, 'baraem_audio' );
								update_post_meta( $id, 'baraem_media_url', esc_url_raw( $r['url'] ) );
								update_post_meta( $id, 'baraem_media_kind', 'file' );
								delete_post_meta( $id, 'baraem_youtube_id' );
								delete_post_meta( $id, 'baraem_is_short' );
								update_post_meta( $id, '_baraem_moved_from', 'baraem_video' );
							}
							if ( $r['publish'] ) {
								update_post_meta( $id, '_baraem_fd_published', time() );
								wp_update_post( $pub );
							}
							if ( $r['publish'] ) {
								$done[] = $id;
							}
						}
						if ( function_exists( 'baraem_front_invalidate' ) ) {
							baraem_front_invalidate();
						}
						return rest_ensure_response( array( 'done' => $done ) );
					},
				),
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		$GLOBALS['baraem_fix_drafts_hook'] = add_management_page( 'مراجعة المسودات', 'مراجعة المسودات', 'manage_options', 'baraem-fix-drafts', 'baraem_fix_drafts_render' );
	}
);

function baraem_fix_drafts_render() {
	echo '<div class="wrap">' . baraem_import_tabs( 'baraem-fix-drafts' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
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
		if ( empty( $GLOBALS['baraem_fix_drafts_hook'] ) || $hook !== $GLOBALS['baraem_fix_drafts_hook'] ) {
			return;
		}
		wp_enqueue_style( 'baraem-importer', BARAEM_URI . '/assets/admin/importer.css', array( 'baraem-admin' ), BARAEM_VERSION );
		$labels = array();
		foreach ( baraem_sections() as $s ) {
			$labels[ $s['type'] ] = $s['plural'];
		}
		wp_add_inline_style(
			'baraem-importer',
			'.tfd-bar{align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px}.tfd-bar #tfdGo{margin-inline-start:auto}.tfd-tabs{display:inline-flex;border:1px solid var(--line);border-radius:12px;overflow:hidden}'
			. '.tfd-tabs button{all:unset;box-sizing:border-box;cursor:pointer;padding:8px 14px;font:600 13px Cairo,sans-serif;color:var(--ink-2)}.tfd-tabs button+button{border-inline-start:1px solid var(--line)}.tfd-tabs button.on{background:var(--green);color:#fff}.tfd-tabs button:focus-visible{outline:2px solid var(--gold);outline-offset:-2px}.tfd-tabs b{font-weight:700;opacity:.8}'
			. '.tfd-table .c{width:34px;text-align:center}.tfd-table .c input{margin:0}'
			// Phones (owner, 27 Dec 2026: the table was cut at the edge): each item is a card, its state under its title.
			. '@media(max-width:700px){.tfd-bar #tfdGo{margin-inline-start:0;flex:1 1 100%;justify-content:center}.tfd-tabs{flex:1 1 100%}.tfd-tabs button{flex:1;text-align:center;padding:8px 6px}'
			. '.tfd-table,.tfd-table thead,.tfd-table tbody{display:block}.tfd-table tr{display:grid;grid-template-columns:42px minmax(0,1fr);align-items:start;padding:10px 6px;border-top:1px solid var(--sand,#EFE9DC)}.tfd-table thead{position:sticky;top:0;z-index:1;background:var(--sand,#F7F3EA)}.tfd-table thead tr{border:0;padding:6px}.tfd-table th{position:static;padding:4px}.tfd-table th:nth-child(n+3){display:none}'
			. '.tfd-table td{display:block;grid-column:2;border:0;padding:2px 4px;min-width:0;max-width:none;overflow-wrap:anywhere}.tfd-table td.t{min-width:0;max-width:none}.tfd-table .c{grid-column:1;grid-row:1/4;width:auto}.tfd-table td[colspan]{grid-column:1/-1}.tfd-table td:nth-child(3){font-size:12px;color:var(--ink-2)}}'
		);
		wp_enqueue_script( 'baraem-fix-drafts', BARAEM_URI . '/assets/admin/fix-drafts.js', array( 'baraem-admin-common', 'wp-api-fetch' ), BARAEM_VERSION, true );
		wp_add_inline_script( 'baraem-fix-drafts', 'window.BARAEM_FD=' . wp_json_encode( array( 'labels' => $labels, 'check' => false ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ';', 'before' );
	}
);
