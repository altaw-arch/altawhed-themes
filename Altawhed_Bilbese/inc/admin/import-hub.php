<?php
/**
 * «تنظيم آلي» (named «الاستيراد» before 0.6.3): one place for every import and tidying tool (the owner's request:
 * one entry in the dashboard's menu).
 * The hub page lists them as cards; each tool's page starts with the same row of tabs (tawhed_import_tabs()).
 */

defined( 'ABSPATH' ) || exit;

/** The tools, in order: page slug => [label, icon, one line]. */
function tawhed_import_tools() {
	$tools = array(
		'tawhed-importer'     => array( 'النقل من الموقع القديم', 'ti-cloud-download', tawhed_one() ? 'منشورات موقع الشيخ الحالي (ووردبريس) بعنوانه: تصنيفاته وسلاسله وروابطه القديمة إلى أقسام هذا الموقع.' : 'نقل منشورات الموقع الحالي إلى أقسامه الجديدة.' ),
		'tawhed-import-excel' => array( 'من ملف Excel', 'ti-file-spreadsheet', 'قائمة دروس وروابط في ملف xlsx أو csv، تُراجَع ثم تُنشر.' ),
		'tawhed-safe-names'   => array( 'أسماء آمنة للملفات', 'ti-forms', 'أسماء لاتينية لملفات مجلد قبل رفعه بـ FTP، وتبقى العناوين عربية.' ),
		'tawhed-import-folder' => array( 'من مجلد', 'ti-folder-down', 'ملفات مجلد من «الملفات» أو حساب FTP تصير مواد.' ),
		'tawhed-fix-articles' => array( 'إصلاح المقالات المستوردة', 'ti-wand', 'عناوين المقالات المستوردة من Word وكتّابها وصورها، تُراجَع ثم تُصلَح: العنوان من أول سطر، وحذف تكراره وسطري «كتبه»، وصورة كتّابها.' ),
		'tawhed-import-word'  => array( 'مقالات من ملفات Word', 'ti-file-word', 'ملفات Word تصير مقالات، بعد مراجعة عناوينها وكتّابها وتصنيفاتها.' ),
		'tawhed-fix-drafts'   => array( 'مراجعة المسودات', 'ti-file-check', 'ما حُفظ مسودة في النقل وله قاعدة واضحة يُنقل إلى قسمه ويُنشر.' ),
		'tawhed-fix-series'   => array( 'ضمّ المواد إلى سلاسلها', 'ti-stack-2', 'مواد بلا سلسلة تُجمع حسب عناوينها، وتُراجَع ثم تُضمّ بأرقامها.' ),
		'tawhed-channels'     => array( 'مقارنة القنوات', 'ti-brand-youtube', 'ما نُشر في يوتيوب وتليجرام في مدة ولم يُنشر في الموقع، بروابطه.' ),
		'tawhed-fix-sheikhs'  => array( 'تصحيح المشايخ', 'ti-user-check', 'ما نُقل بشيخ لا يوافق منشوره القديم.' ),
		'tawhed-mag-links'    => array( 'أعداد المجلة من روابط', 'ti-news', 'روابط ملفات PDF لأعداد مجلة التوحيد تصير أعدادًا: الشهر والسنة والعنوان من اسم كل ملف.' ),
		'tawhed-mag-covers'   => array( 'أغلفة مجلة التوحيد', 'ti-photo-search', 'إكمال غلاف كل عدد بلا غلاف.' ),
		'tawhed-duplicates'   => array( 'فحص المواد المكررة', 'ti-copy', 'النسخ المكررة في كل قسم: نفس الشيخ ونفس المدة أو الحجم (صوت مع صوت، وفيديو مع فيديو)، وتُنقل الزائدة إلى المحذوفات.' ),
		'tawhed-durations'    => array( 'إكمال المدد', 'ti-clock-play', 'مدة كل صوت وفيديو بلا مدة، تُقرأ في المتصفح.' ),
		'tawhed-images'       => array( 'تخفيف الصور', 'ti-photo-down', 'نسخة خفيفة (WebP) من كل صورة يعرضها الموقع، دون المساس بالأصل.' ),
		'tawhed-old-content'  => array( 'المحتوى القديم', 'ti-archive', 'منشورات الموقع القديم بعد نقلها: تُخفى أو تُعاد أو تُحذف بضغطة.' ),
	);
	if ( tawhed_one() ) { // no magazine and no list of sheikhs there
		unset( $tools['tawhed-fix-sheikhs'], $tools['tawhed-mag-links'], $tools['tawhed-mag-covers'] );
	}
	return (array) apply_filters( 'tawhed_import_tools', $tools );
}

/** The tools in three groups (0.6.8, the owner asked for more order): title, icon, slugs. */
function tawhed_import_groups() {
	return array(
		array( 'جلب المواد', 'ti-download', array( 'tawhed-importer', 'tawhed-import-excel', 'tawhed-import-word', 'tawhed-safe-names', 'tawhed-import-folder', 'tawhed-channels', 'tawhed-mag-links' ) ),
		array( 'مراجعة وتصحيح', 'ti-checklist', array( 'tawhed-fix-articles', 'tawhed-fix-drafts', 'tawhed-fix-series', 'tawhed-fix-sheikhs', 'tawhed-old-content', 'tawhed-duplicates' ) ),
		array( 'إكمال وتحسين', 'ti-sparkles', array( 'tawhed-mag-covers', 'tawhed-durations', 'tawhed-images' ) ),
	);
}

/** The tabs at the top of each tool's page: the hub link, then one box per group. */
function tawhed_import_tabs( $current ) {
	$tools = tawhed_import_tools();
	$out   = '<nav class="tvm-imp-tabs" dir="rtl" aria-label="أدوات التنظيم الآلي"><a class="hub' . ( 'tawhed-import' === $current ? ' on' : '' ) . '" href="' . esc_url( admin_url( 'tools.php?page=tawhed-import' ) ) . '"><i class="ti ti-layout-grid"></i>تنظيم آلي</a>';
	foreach ( tawhed_import_groups() as list( $title, , $slugs ) ) {
		$out .= '<div class="grp"><em>' . esc_html( $title ) . '</em><div>';
		foreach ( $slugs as $slug ) {
			if ( ! isset( $tools[ $slug ] ) ) {
				continue;
			}
			list( $label, $icon ) = $tools[ $slug ];
			$out .= '<a href="' . esc_url( admin_url( 'tools.php?page=' . $slug ) ) . '"' . ( $slug === $current ? ' class="on" aria-current="page"' : '' ) . '><i class="ti ' . esc_attr( $icon ) . '"></i>' . esc_html( $label ) . '</a>';
		}
		$out .= '</div></div>';
	}
	return $out . '</nav>';
}

add_action(
	'admin_menu',
	function () {
		add_management_page( 'تنظيم آلي', 'تنظيم آلي', 'manage_options', 'tawhed-import', 'tawhed_import_hub_render' );
	},
	5
);

function tawhed_import_hub_render() {
	echo '<div class="wrap"><div class="tve" dir="rtl">' . tawhed_import_tabs( 'tawhed-import' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
	echo '<div class="tve-head"><h1><i class="ti ti-wand"></i> تنظيم آلي</h1></div>';
	$tools = tawhed_import_tools();
	foreach ( tawhed_import_groups() as list( $title, $gicon, $slugs ) ) {
		echo '<h2 class="tvm-imp-h"><i class="ti ' . esc_attr( $gicon ) . '"></i>' . esc_html( $title ) . '</h2><div class="tvm-imp-grid">';
		foreach ( $slugs as $slug ) {
			if ( ! isset( $tools[ $slug ] ) ) {
				continue;
			}
			list( $label, $icon, $line ) = $tools[ $slug ];
			echo '<a class="tvm-imp-card" href="' . esc_url( admin_url( 'tools.php?page=' . $slug ) ) . '"><i class="ti ' . esc_attr( $icon ) . '"></i><b>' . esc_html( $label ) . '</b><small>' . esc_html( $line ) . '</small></a>';
		}
		echo '</div>';
	}
	echo '</div></div>';
}

add_action(
	'admin_enqueue_scripts',
	function () {
		$page = sanitize_key( $_GET['page'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'tawhed-import' !== $page && ! isset( tawhed_import_tools()[ $page ] ) ) {
			return;
		}
		tawhed_enqueue_admin_base();
		wp_add_inline_style(
			'tawhed-admin',
			// One panel: the hub link on top, then three equal columns (one per group) with their tools one under the other,
				// so nothing wraps raggedly at any width (0.6.8, the owner found the free-flowing pills disorderly).
				'.tvm-imp-tabs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0;margin:6px 0 18px;background:#fff;border:.5px solid var(--p-line, #E7E0D0);border-radius:16px;overflow:hidden}'
				. '.tvm-imp-tabs a{display:flex;align-items:center;gap:8px;padding:6px 10px;border-radius:10px;color:#4B5563;font:600 13px Cairo,sans-serif;text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.tvm-imp-tabs a:hover{background:var(--p-sand, #F7F3EA);color:var(--burgundy, #7A1F1F)}.tvm-imp-tabs a.on{background:var(--green, #1F6B45);color:#fff}.tvm-imp-tabs i{font-size:17px;flex:none}'
				. '.tvm-imp-tabs a.hub{grid-column:1/-1;border-radius:0;padding:10px 16px;border-bottom:.5px solid var(--p-sand, #EFE9DC);font-weight:700;color:var(--burgundy, #7A1F1F)}.tvm-imp-tabs a.hub i{color:var(--gold, #C9A24A)}.tvm-imp-tabs a.hub.on{background:var(--green, #1F6B45);color:#fff}.tvm-imp-tabs a.hub.on i{color:#fff}'
				. '.tvm-imp-tabs .grp{display:grid;align-content:start;gap:2px;padding:10px 10px 12px;border-inline-start:.5px solid var(--p-sand, #EFE9DC)}.tvm-imp-tabs .grp:nth-child(2){border-inline-start:0}.tvm-imp-tabs .grp em{font:700 11.5px Cairo,sans-serif;font-style:normal;color:var(--gold-d, #8A6D2B);padding:0 10px 4px}.tvm-imp-tabs .grp>div{display:grid;gap:2px}.tvm-imp-tabs .grp>div>a{min-width:0}'
				. '@media(max-width:782px){.tvm-imp-tabs{display:flex;gap:6px;overflow-x:auto;padding:8px;scrollbar-width:none}.tvm-imp-tabs::-webkit-scrollbar{display:none}.tvm-imp-tabs .grp,.tvm-imp-tabs .grp>div{display:contents}.tvm-imp-tabs .grp em{display:none}.tvm-imp-tabs a.hub,.tvm-imp-tabs .grp>div>a{flex:none;white-space:nowrap;border-radius:999px;padding:7px 14px;border:.5px solid #E7E0D0}.tvm-imp-tabs a.hub{order:-2}.tvm-imp-tabs .grp>div>a.on{order:-1}.tvm-imp-tabs .grp>div>a:not(.on){display:none}.tvm-imp-tabs:has(.hub.on){display:none}}'
				. '.tvm-imp-h{display:flex;align-items:center;gap:8px;margin:22px 0 10px;font:700 15px Cairo,sans-serif;color:var(--burgundy, #7A1F1F)}.tvm-imp-h i{color:var(--gold, #C9A24A);font-size:20px}.tve-head+.tvm-imp-h{margin-top:6px}'
			. '.tvm-imp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px}.tvm-imp-card{display:grid;align-content:start;gap:6px;padding:16px;border-radius:14px;border:.5px solid var(--p-line, #E7E0D0);background:#fff;color:#1F2328;text-decoration:none}.tvm-imp-card:hover{border-color:var(--gold, #C9A24A)}.tvm-imp-card i{font-size:26px;color:var(--gold, #C9A24A)}.tvm-imp-card b{font:700 15px Cairo,sans-serif}.tvm-imp-card small{color:#4B5563;font:400 12.5px/1.7 Cairo,sans-serif}'
			. '.tve [hidden]{display:none!important}'
			. '.oc-stats{display:flex;flex-wrap:wrap;gap:8px}.oc-stats span{padding:6px 12px;border-radius:10px;background:var(--p-sand, #F7F3EA);font:600 13px Cairo,sans-serif;color:#4B5563}.oc-stats b{color:#1F2328;margin-inline-end:4px}'
			. '.oc-acts{display:grid;gap:0}.oc-act{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 0;border-bottom:.5px solid var(--p-sand, #EFE9DC)}.oc-act:last-of-type{border-bottom:0}.oc-act>div{display:grid;gap:4px;min-width:0}.oc-act b{font:700 14.5px Cairo,sans-serif;display:inline-flex;align-items:center;gap:6px}.oc-act b i{color:var(--gold, #C9A24A);font-size:18px}.oc-act.danger b i{color:#B3261E}.oc-act small{color:#4B5563;font:400 12.5px/1.8 Cairo,sans-serif}.oc-act small a{color:var(--green, #1F6B45)}.oc-act .tve-btn{flex:none}@media(max-width:700px){.oc-act{flex-direction:column;align-items:stretch}}'
		);
	}
);
