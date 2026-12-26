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
	$row   = array( 'id' => $post->ID, 'title' => get_the_title( $post ), 'type' => $post->post_type, 'edit' => get_edit_post_link( $post->ID, 'raw' ), 'fix' => false, 'audio' => '', 'publish' => false );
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
	$row['reason'] = $why ? implode( '، ', $why ) : 'لا نقص ظاهر: يمكن نشرها من محررها';
	return $row;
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
					'args'                => array( 'ids' => array( 'required' => true, 'type' => 'array', 'items' => array( 'type' => 'integer' ) ) ),
					'callback'            => function ( WP_REST_Request $req ) {
						$moved = 0;
						foreach ( array_slice( array_map( 'absint', (array) $req['ids'] ), 0, 200 ) as $id ) {
							$p = get_post( $id );
							if ( ! $p || 'draft' !== $p->post_status ) {
								continue;
							}
							$r = tawhed_fd_check( $p );
							if ( ! $r['fix'] ) {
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
								wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
							}
							$moved++;
						}
						if ( $moved && function_exists( 'tawhed_front_invalidate' ) ) {
							tawhed_front_invalidate();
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
		$GLOBALS['tawhed_fix_drafts_hook'] = add_management_page( 'مراجعة المسودات', 'مراجعة المسودات', 'manage_options', 'tawhed-fix-drafts', 'tawhed_fix_drafts_render' );
	}
);

function tawhed_fix_drafts_render() {
	echo '<div class="wrap">' . tawhed_import_tabs( 'tawhed-fix-drafts' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
	?>
	<div class="tve" dir="rtl" id="tfd">
		<div class="tve-head"><h1><i class="ti ti-file-check"></i> مراجعة مسودات النقل</h1></div>
		<p class="hint">ما له قاعدة واضحة يُنقل إلى قسمه ويُنشر، وما سواه يبقى مع سببه.</p>
		<div class="tve-card"><div class="tve-body">
			<p id="tfdMsg" class="tve-loading">جارٍ الفحص…</p>
			<div class="tve-row"><button type="button" class="tve-btn pri" id="tfdApply" hidden><i class="ti ti-check"></i>نقل ما تحسمه القاعدة</button><button type="button" class="tve-btn pri" id="tfdRec" hidden><i class="ti ti-book"></i><span></span></button></div>
			<div class="tvi-tablewrap"><table class="tvi-table"><thead><tr><th>المادة</th><th>القسم</th><th>ما يحدث لها</th></tr></thead><tbody id="tfdRows"></tbody></table></div>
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
		wp_add_inline_script(
			'tawhed-admin-common',
			'window.TAWHED_FD=' . wp_json_encode( $labels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ';' . <<<'JS'
(function () {
	const $ = id => document.getElementById(id), esc = s => String(s || '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
	let fixable = [], recs = [];
	const SUR = (window.TawhedAdmin || {}).SURAHS || [];
	// A recitation draft whose title says its surahs, its kind or its narration (TawhedAdmin.recDetect, as the import).
	const recRead = x => {
		if (x.type !== 'tawhed_recitation' || !/السورة غير معروفة/.test(x.reason) || !window.TawhedAdmin || !TawhedAdmin.recDetect) return null;
		const d = TawhedAdmin.recDetect(x.title);
		return d.kind === null ? null : d;
	};
	const recText = d => (d.surahs.length ? 'سورة ' + d.surahs.map(n => SUR[n - 1]).join(' و') : d.kind === 'dua' ? 'دعاء' : 'تلاوة منوعة') + (d.riwaya ? ' · رواية ' + d.riwaya : '');
	async function scan() {
		const r = await wp.apiFetch({ path: '/tawhed/v1/fix-drafts' });
		fixable = r.items.filter(x => x.fix);
		recs = r.items.map(x => ({ x, d: recRead(x) })).filter(y => y.d);
		r.items.forEach(x => { const y = recs.find(z => z.x === x); if (y) { x.reason = 'من العنوان: ' + recText(y.d) + (x.reason.replace(/السورة غير معروفة(، )?/, '').trim() ? ' (ويبقى: ' + x.reason.replace(/السورة غير معروفة(، )?/, '').trim() + ')' : ''); x.fix = true; } });
		$('tfdRows').innerHTML = r.items.map(x => `<tr><td class="t"><a href="${esc(x.edit)}" target="_blank">${esc(x.title)}</a></td><td>${esc(window.TAWHED_FD[x.type] || x.type)}</td><td>${x.fix ? '<b>' : ''}${esc(x.reason)}${x.fix ? '</b>' : ''}</td></tr>`).join('') || '<tr><td colspan="3" class="tvi-empty">لا مسودات من النقل.</td></tr>';
		$('tfdMsg').className = 'hint';
		$('tfdMsg').textContent = `مسودات النقل: ${r.total} · تحسمها القاعدة: ${fixable.length}`;
		$('tfdApply').hidden = !fixable.length;
		$('tfdRec').hidden = !recs.length; $('tfdRec').querySelector('span').textContent = 'إخراج ' + recs.length + ' تلاوة من المسودات';
	}
	$('tfdRec').onclick = async () => {
		if (!(await TawhedAdmin.ask({ title: 'تأكيد التصحيح', text: `تُكتب لكل تلاوة سورها ونوعها وروايتها كما في عنوانها، وتُنشر التي لا ينقصها غير ذلك (${recs.length}).`, ok: 'تنفيذ' }))) return;
		$('tfdRec').disabled = true;
		const rw = await wp.apiFetch({ path: '/wp/v2/tawhed_riwaya?per_page=100&_fields=id,name' }).catch(() => []);
		let done = 0, pub = 0;
		for (const { x, d } of recs) {
			const only = /^من العنوان: [^(]*$/.test(x.reason); // nothing else is missing
			const data = { meta: { tawhed_surah: d.surahs[0] || 0, tawhed_surahs: d.surahs.join(','), tawhed_rec_kind: d.kind || '' } };
			const t = d.riwaya && rw.find(r => r.name === d.riwaya); if (t) data.tawhed_riwaya = [t.id];
			if (only) data.status = 'publish';
			try { await wp.apiFetch({ path: '/wp/v2/tawhed_recitation/' + x.id, method: 'POST', data }); done++; if (only) pub++; } catch (_) {}
			$('tfdMsg').textContent = `التلاوات: ${done} من ${recs.length}…`;
		}
		$('tfdRec').disabled = false;
		await scan();
		$('tfdMsg').textContent = `تم: كُتبت سور ${done} تلاوة، ونُشر منها ${pub}. ` + $('tfdMsg').textContent;
	};
	$('tfdApply').onclick = async () => {
		if (!(await TawhedAdmin.ask({ title: 'تأكيد التصحيح', text: `نقل ${fixable.length} مادة صوتية من المرئيات إلى الصوتيات؟`, ok: 'تنفيذ' }))) return;
		$('tfdApply').disabled = true;
		let moved = 0, failMsg = '';
		for (let i = 0; i < fixable.length; i += 50) {
			try {
				const r = await wp.apiFetch({ path: '/tawhed/v1/fix-drafts', method: 'POST', data: { ids: fixable.slice(i, i + 50).map(x => x.id) } });
				moved += r.moved;
			} catch (e) { failMsg = ' توقف: ' + (e.message || 'تعذّر الاتصال') + '.'; break; }
		}
		$('tfdApply').disabled = false;
		await scan();
		$('tfdMsg').textContent = `تم: نُقلت ${moved} مادة إلى الصوتيات. ` + failMsg + $('tfdMsg').textContent;
	};
	scan().catch(e => { $('tfdMsg').textContent = 'تعذّر الفحص: ' + (e.message || ''); });
})();
JS
		);
	}
);
