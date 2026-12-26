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
	$row   = array( 'id' => $post->ID, 'title' => get_the_title( $post ), 'type' => $post->post_type, 'edit' => get_edit_post_link( $post->ID, 'raw' ), 'fix' => false, 'do' => '', 'url' => '', 'publish' => false );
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
	$row['reason'] = $why ? implode( '، ', $why ) : 'لا نقص ظاهر: يمكن نشرها من محررها';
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
					'args'                => array( 'ids' => array( 'required' => true, 'type' => 'array', 'items' => array( 'type' => 'integer' ) ) ),
					'callback'            => function ( WP_REST_Request $req ) {
						$moved = 0;
						foreach ( array_slice( array_map( 'absint', (array) $req['ids'] ), 0, 200 ) as $id ) {
							$p = get_post( $id );
							if ( ! $p || 'draft' !== $p->post_status ) {
								continue;
							}
							$r = baraem_fd_check( $p );
							if ( ! $r['fix'] ) {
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
								wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
							}
							$moved++;
						}
						if ( $moved && function_exists( 'baraem_front_invalidate' ) ) {
							baraem_front_invalidate();
						}
						return rest_ensure_response( array( 'moved' => $moved ) );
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
		<p class="hint">ما له قاعدة واضحة يُصلَح ويُنشر، وما سواه يبقى مع سببه لتكمله من محرره.</p>
		<div class="tve-card"><div class="tve-body">
			<p id="tfdMsg" class="tve-loading">جارٍ الفحص…</p>
			<div class="tve-row"><button type="button" class="tve-btn pri" id="tfdApply" hidden><i class="ti ti-check"></i>إصلاح ما تحسمه القاعدة</button><button type="button" class="tve-btn pri" id="tfdRec" hidden><i class="ti ti-book"></i><span></span></button></div>
			<div class="tvi-tablewrap"><table class="tvi-table"><thead><tr><th>المادة</th><th>القسم</th><th>ما يحدث لها</th></tr></thead><tbody id="tfdRows"></tbody></table></div>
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
		wp_add_inline_script(
			'baraem-admin-common',
			'window.BARAEM_FD=' . wp_json_encode( $labels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ';' . <<<'JS'
(function () {
	const $ = id => document.getElementById(id), esc = s => String(s || '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
	let fixable = [], recs = [];
	const SUR = (window.BaraemAdmin || {}).SURAHS || [];
	// A recitation draft whose title says its surahs, its kind or its narration (BaraemAdmin.recDetect, as the import).
	const recRead = x => {
		if (x.type !== 'baraem_recitation' || !/السورة غير معروفة/.test(x.reason) || !window.BaraemAdmin || !BaraemAdmin.recDetect) return null;
		const d = BaraemAdmin.recDetect(x.title);
		return d.kind === null ? null : d;
	};
	const recText = d => (d.surahs.length ? 'سورة ' + d.surahs.map(n => SUR[n - 1]).join(' و') : d.kind === 'dua' ? 'دعاء' : 'تلاوة منوعة') + (d.riwaya ? ' · رواية ' + d.riwaya : '');
	async function scan() {
		const r = await wp.apiFetch({ path: '/baraem/v1/fix-drafts' });
		fixable = r.items.filter(x => x.fix);
		recs = r.items.map(x => ({ x, d: recRead(x) })).filter(y => y.d);
		r.items.forEach(x => { const y = recs.find(z => z.x === x); if (y) { x.reason = 'من العنوان: ' + recText(y.d) + (x.reason.replace(/السورة غير معروفة(، )?/, '').trim() ? ' (ويبقى: ' + x.reason.replace(/السورة غير معروفة(، )?/, '').trim() + ')' : ''); x.fix = true; } });
		$('tfdRows').innerHTML = r.items.map(x => `<tr><td class="t"><a href="${esc(x.edit)}" target="_blank">${esc(x.title)}</a></td><td>${esc(window.BARAEM_FD[x.type] || x.type)}</td><td>${x.fix ? '<b>' : ''}${esc(x.reason)}${x.fix ? '</b>' : ''}</td></tr>`).join('') || '<tr><td colspan="3" class="tvi-empty">لا مسودات من النقل.</td></tr>';
		$('tfdMsg').className = 'hint';
		$('tfdMsg').textContent = `مسودات النقل: ${r.total} · تحسمها القاعدة: ${fixable.length}`;
		$('tfdApply').hidden = !fixable.length;
		$('tfdRec').hidden = !recs.length; $('tfdRec').querySelector('span').textContent = 'إخراج ' + recs.length + ' تلاوة من المسودات';
	}
	$('tfdRec').onclick = async () => {
		if (!(await BaraemAdmin.ask({ title: 'تأكيد الإصلاح', text: `تُكتب لكل تلاوة سورها ونوعها وروايتها كما في عنوانها، وتُنشر التي لا ينقصها غير ذلك (${recs.length}).`, ok: 'تنفيذ' }))) return;
		$('tfdRec').disabled = true;
		const rw = await wp.apiFetch({ path: '/wp/v2/baraem_riwaya?per_page=100&_fields=id,name' }).catch(() => []);
		let done = 0, pub = 0;
		for (const { x, d } of recs) {
			const only = /^من العنوان: [^(]*$/.test(x.reason); // nothing else is missing
			const data = { meta: { baraem_surah: d.surahs[0] || 0, baraem_surahs: d.surahs.join(','), baraem_rec_kind: d.kind || '' } };
			const t = d.riwaya && rw.find(r => r.name === d.riwaya); if (t) data.baraem_riwaya = [t.id];
			if (only) data.status = 'publish';
			try { await wp.apiFetch({ path: '/wp/v2/baraem_recitation/' + x.id, method: 'POST', data }); done++; if (only) pub++; } catch (_) {}
			$('tfdMsg').textContent = `التلاوات: ${done} من ${recs.length}…`;
		}
		$('tfdRec').disabled = false;
		await scan();
		$('tfdMsg').textContent = `تم: كُتبت سور ${done} تلاوة، ونُشر منها ${pub}. ` + $('tfdMsg').textContent;
	};
	$('tfdApply').onclick = async () => {
		if (!(await BaraemAdmin.ask({ title: 'تأكيد الإصلاح', text: `إصلاح ${fixable.length} مسودة بالقاعدة الموضحة أمام كل منها؟`, ok: 'تنفيذ' }))) return;
		$('tfdApply').disabled = true;
		let moved = 0, failMsg = '';
		for (let i = 0; i < fixable.length; i += 50) {
			try {
				const r = await wp.apiFetch({ path: '/baraem/v1/fix-drafts', method: 'POST', data: { ids: fixable.slice(i, i + 50).map(x => x.id) } });
				moved += r.moved;
			} catch (e) { failMsg = ' توقف: ' + (e.message || 'تعذّر الاتصال') + '.'; break; }
		}
		$('tfdApply').disabled = false;
		await scan();
		$('tfdMsg').textContent = `تم: أُصلحت ${moved} مسودة. ` + failMsg + $('tfdMsg').textContent;
	};
	scan().catch(e => { $('tfdMsg').textContent = 'تعذّر الفحص: ' + (e.message || ''); });
})();
JS
		);
	}
);
