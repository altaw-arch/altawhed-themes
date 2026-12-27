<?php
/**
 * «تنظيم آلي»: one place for every import and tidying tool (one entry in the dashboard's menu).
 * (Ported from the Altawhed theme, with the tools Baraem uses.)
 * The hub page lists them as cards; each tool's page starts with the same row of tabs (baraem_import_tabs()).
 */

defined( 'ABSPATH' ) || exit;

/** The tools, in order: page slug => [label, icon, one line]. */
function baraem_import_tools() {
	return array(
		'baraem-importer'     => array( 'النقل من الموقع القديم', 'ti-cloud-download', 'نقل حلقات الموقع (مقالاته وتصنيفاته) إلى الأقسام والمسلسلات الجديدة.' ),
		'baraem-import-excel' => array( 'من ملف Excel', 'ti-file-spreadsheet', 'قائمة حلقات وروابط في ملف xlsx أو csv، تُراجَع ثم تُنشر.' ),
		'baraem-safe-names'   => array( 'أسماء آمنة للملفات', 'ti-forms', 'أسماء لاتينية لملفات مجلد قبل رفعه بـ FTP، وتبقى العناوين عربية.' ),
		'baraem-import-folder' => array( 'من مجلد', 'ti-folder-down', 'ملفات مجلد من «الملفات» أو حساب FTP تصير مواد.' ),
		'baraem-fix-drafts'   => array( 'مراجعة المسودات', 'ti-file-check', 'ما حُفظ مسودة في النقل وله قاعدة واضحة يُنقل إلى قسمه ويُنشر.' ),
		'baraem-duplicates'   => array( 'فحص المواد المكررة', 'ti-copy', 'النسخ المكررة في كل قسم: نفس الشيخ ونفس المدة أو الحجم (صوت مع صوت، وفيديو مع فيديو)، وتُنقل الزائدة إلى المحذوفات.' ),
		'baraem-durations'    => array( 'إكمال المدد', 'ti-clock-play', 'مدة كل صوت وفيديو بلا مدة، تُقرأ في المتصفح.' ),
		'baraem-images'       => array( 'تخفيف الصور', 'ti-photo-down', 'نسخة خفيفة (WebP) من كل صورة يعرضها الموقع، دون المساس بالأصل.' ),
		'baraem-old-content'  => array( 'المحتوى القديم', 'ti-archive', 'منشورات الموقع القديم بعد نقلها: تُخفى أو تُعاد أو تُحذف بضغطة.' ),
	);
}

/** The tools in three groups (0.6.8, the owner asked for more order): title, icon, slugs. */
function baraem_import_groups() {
	return array(
		array( 'جلب المواد', 'ti-download', array( 'baraem-importer', 'baraem-import-excel', 'baraem-safe-names', 'baraem-import-folder' ) ),
		array( 'مراجعة وتصحيح', 'ti-checklist', array( 'baraem-fix-drafts', 'baraem-old-content', 'baraem-duplicates' ) ),
		array( 'إكمال وتحسين', 'ti-sparkles', array( 'baraem-durations', 'baraem-images' ) ),
	);
}

/** The tabs at the top of each tool's page: the hub link, then one box per group. */
function baraem_import_tabs( $current ) {
	$tools = baraem_import_tools();
	$out   = '<nav class="tvm-imp-tabs" dir="rtl" aria-label="أدوات التنظيم الآلي"><a class="hub' . ( 'baraem-import' === $current ? ' on' : '' ) . '" href="' . esc_url( admin_url( 'tools.php?page=baraem-import' ) ) . '"><i class="ti ti-layout-grid"></i>تنظيم آلي</a>';
	foreach ( baraem_import_groups() as list( $title, , $slugs ) ) {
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
		add_management_page( 'تنظيم آلي', 'تنظيم آلي', 'manage_options', 'baraem-import', 'baraem_import_hub_render' );
	},
	5
);

function baraem_import_hub_render() {
	echo '<div class="wrap"><div class="tve" dir="rtl">' . baraem_import_tabs( 'baraem-import' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
	echo '<div class="tve-head"><h1><i class="ti ti-wand"></i> تنظيم آلي</h1></div>';
	$tools = baraem_import_tools();
	foreach ( baraem_import_groups() as list( $title, $gicon, $slugs ) ) {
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
		if ( 'baraem-import' !== $page && ! isset( baraem_import_tools()[ $page ] ) ) {
			return;
		}
		baraem_enqueue_admin_base();
		wp_add_inline_style(
			'baraem-admin',
			// One panel: the hub link on top, then three equal columns (one per group) with their tools one under the other,
				// so nothing wraps raggedly at any width (0.6.8, the owner found the free-flowing pills disorderly).
				'.tvm-imp-tabs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0;margin:6px 0 18px;background:#fff;border:.5px solid #EFE3C2;border-radius:16px;overflow:hidden}'
				. '.tvm-imp-tabs a{display:flex;align-items:center;gap:8px;padding:6px 10px;border-radius:10px;color:#6B6690;font:600 13px "Baloo Bhaijaan 2",Cairo,sans-serif;text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.tvm-imp-tabs a:hover{background:#FFF4D9;color:#E2457A}.tvm-imp-tabs a.on{background:#2B2A6E;color:#fff}.tvm-imp-tabs i{font-size:17px;flex:none}'
				. '.tvm-imp-tabs a.hub{grid-column:1/-1;border-radius:0;padding:10px 16px;border-bottom:.5px solid #F6EDD3;font-weight:700;color:#E2457A}.tvm-imp-tabs a.hub i{color:#E0A800}.tvm-imp-tabs a.hub.on{background:#2B2A6E;color:#fff}.tvm-imp-tabs a.hub.on i{color:#fff}'
				. '.tvm-imp-tabs .grp{display:grid;align-content:start;gap:2px;padding:10px 10px 12px;border-inline-start:.5px solid #F6EDD3}.tvm-imp-tabs .grp:nth-child(2){border-inline-start:0}.tvm-imp-tabs .grp em{font:700 11.5px "Baloo Bhaijaan 2",Cairo,sans-serif;font-style:normal;color:#6B6690;padding:0 10px 4px}.tvm-imp-tabs .grp>div{display:grid;gap:2px}.tvm-imp-tabs .grp>div>a{min-width:0}'
				. '@media(max-width:782px){.tvm-imp-tabs{display:flex;gap:6px;overflow-x:auto;padding:8px;scrollbar-width:none}.tvm-imp-tabs::-webkit-scrollbar{display:none}.tvm-imp-tabs .grp,.tvm-imp-tabs .grp>div{display:contents}.tvm-imp-tabs .grp em{display:none}.tvm-imp-tabs a.hub,.tvm-imp-tabs .grp>div>a{flex:none;white-space:nowrap;border-radius:999px;padding:7px 14px;border:.5px solid #EFE3C2}.tvm-imp-tabs a.hub{order:-2}.tvm-imp-tabs .grp>div>a.on{order:-1}.tvm-imp-tabs .grp>div>a:not(.on){display:none}.tvm-imp-tabs:has(.hub.on){display:none}}'
				. '.tvm-imp-h{display:flex;align-items:center;gap:8px;margin:22px 0 10px;font:700 15px "Baloo Bhaijaan 2",Cairo,sans-serif;color:#E2457A}.tvm-imp-h i{color:#E0A800;font-size:20px}.tve-head+.tvm-imp-h{margin-top:6px}'
			. '.tvm-imp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px}.tvm-imp-card{display:grid;align-content:start;gap:6px;padding:16px;border-radius:14px;border:.5px solid #EFE3C2;background:#fff;color:#2B2A6E;text-decoration:none}.tvm-imp-card:hover{border-color:#E0A800}.tvm-imp-card i{font-size:26px;color:#E0A800}.tvm-imp-card b{font:700 15px "Baloo Bhaijaan 2",Cairo,sans-serif}.tvm-imp-card small{color:#6B6690;font:400 12.5px/1.7 "Baloo Bhaijaan 2",Cairo,sans-serif}'
			. '.tve [hidden]{display:none!important}'
			. '.oc-stats{display:flex;flex-wrap:wrap;gap:8px}.oc-stats span{padding:6px 12px;border-radius:10px;background:#FFF4D9;font:600 13px "Baloo Bhaijaan 2",Cairo,sans-serif;color:#6B6690}.oc-stats b{color:#2B2A6E;margin-inline-end:4px}'
			. '.oc-acts{display:grid;gap:0}.oc-act{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 0;border-bottom:.5px solid #F6EDD3}.oc-act:last-of-type{border-bottom:0}.oc-act>div{display:grid;gap:4px;min-width:0}.oc-act b{font:700 14.5px "Baloo Bhaijaan 2",Cairo,sans-serif;display:inline-flex;align-items:center;gap:6px}.oc-act b i{color:#E0A800;font-size:18px}.oc-act.danger b i{color:#E04646}.oc-act small{color:#6B6690;font:400 12.5px/1.8 "Baloo Bhaijaan 2",Cairo,sans-serif}.oc-act small a{color:#2B2A6E}.oc-act .tve-btn{flex:none}@media(max-width:700px){.oc-act{flex-direction:column;align-items:stretch}}'
		);
	}
);
