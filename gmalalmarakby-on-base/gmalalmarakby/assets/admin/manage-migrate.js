/* «نقل المحتوى القديم»: what the original theme left on the site, moved to the new sections in place, a batch at a time,
   and taken back the same way. POST tawhed/v1/migrate { dir: go | back, after } (inc/gm/migrate.php). */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	const num = n => Number(n || 0).toLocaleString('en-US');
	let S = D.state, busy = false, stop = false;

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-archive"></i> نقل المحتوى القديم</h1>
		<div class="acts">
			<button class="tve-btn" id="mgBack" hidden><i class="ti ti-arrow-back-up"></i>تراجع عن النقل</button>
			<button class="tve-btn" id="mgStop" hidden><i class="ti ti-player-pause"></i>إيقاف مؤقت</button>
			<button class="tve-btn pri" id="mgGo" hidden><i class="ti ti-transfer"></i>نقل الآن</button>
		</div></div>
	<div id="tveNotice"></div>
	<section class="tve-card"><h2><i class="ti ti-list-check"></i>ما في الموقع</h2><div class="tve-body" id="mgBody"></div></section>
	<section class="tve-card"><h2><i class="ti ti-info-circle"></i>ماذا يحدث عند النقل</h2><div class="tve-body">
		<p class="hint">تنتقل المواد في مكانها إلى أقسام القالب الجديدة لتُدار من محرراته: يبقى لكل مادة رقمها وعنوانها ونصها وصورتها وتاريخها وكاتبها وعدد مشاهداتها، وتبقى حالتها (منشورة أو مسودة). السلاسل تنتقل بترتيب حلقاتها، والمواضيع تصير تصنيفات. الروابط القديمة تحوّل الزائر إلى الجديدة.</p>
		<p class="hint">لا يُحذف شيء، ويمكن الإيقاف والإكمال في أي وقت، والتراجع عن النقل كله. التراجع يعيد المواد إلى أقسامها السابقة بتعديلاتك على الحقول المشتركة؛ وما أضفته من مواد جديدة يبقى في الأقسام الجديدة. خذ نسخة احتياطية قبل البدء.</p>
	</div></section>`;

	function paint() {
		const rows = S.rows.filter(r => r.left || r.moved);
		$('#mgBody').innerHTML = rows.length ? `
			<div class="tvm-tw" style="overflow-x:auto"><table class="tvm-table" style="width:100%;border-collapse:collapse">
				<thead><tr>${['القسم', 'بانتظار النقل', 'منشور منها', 'بلا رابط ملف', 'نُقل'].map(h => `<th style="text-align:start;padding:8px 10px;border-bottom:1px solid var(--line);font-size:13px">${h}</th>`).join('')}</tr></thead>
				<tbody>${rows.map(r => `<tr>${[`<i class="ti ${esc(r.ti)}"></i> ${esc(r.label)}`, num(r.left), num(r.publish), r.nolink ? `<b class="tvm-warn">${num(r.nolink)}</b>` : '0', num(r.moved)].map(c => `<td style="padding:8px 10px;border-bottom:1px solid var(--line)">${c}</td>`).join('')}</tr>`).join('')}</tbody>
			</table></div>
			<p class="hint" style="margin-top:10px">${S.left ? `بانتظار النقل: ${num(S.left)} مادة، فيها ${num(S.series)} سلسلة و${num(S.topics)} موضوع. هذا عدٌّ فقط، لم يتغير شيء.` : `اكتمل النقل: ${num(S.moved)} مادة في الأقسام الجديدة.`}</p>
			<div id="mgProg" hidden><progress max="1" value="0" style="width:100%;height:12px"></progress><p class="hint" id="mgMsg" role="status"></p></div>` : '<p class="hint">لا محتوى سابق في هذا الموقع.</p>';
		$('#mgGo').hidden = busy || !S.left; $('#mgBack').hidden = busy || !S.moved; $('#mgStop').hidden = !busy;
		$('#mgGo').innerHTML = `<i class="ti ti-transfer"></i>${S.moved ? 'إكمال النقل' : 'نقل الآن'}`;
	}
	const notice = (t, bad) => { $('#tveNotice').innerHTML = t ? `<div class="tve-notice${bad ? ' bad' : ''}"><i class="ti ti-${bad ? 'alert-circle' : 'circle-check'}"></i>${esc(t)}</div>` : ''; };

	async function run(dir) {
		busy = true; stop = false; notice('');
		const total = dir === 'go' ? S.left : S.moved, failed = [];
		let after = 0, done = 0, tries = 0;
		const show = () => { const p = $('#mgProg'); if (!p) return; p.hidden = false; p.querySelector('progress').value = total ? done / total : 1; $('#mgMsg').textContent = `${dir === 'go' ? 'نُقل' : 'أُعيد'} ${num(done)} من ${num(total)}…`; };
		paint(); show();
		while (!stop) {
			let r;
			try { r = await api({ path: '/tawhed/v1/migrate', method: 'POST', data: { dir, after } }); tries = 0; }
			catch (e) {
				// A connection cut: tried again from the same place (an item is never moved twice).
				if (++tries <= 3 && !(e.data && [401, 403].includes(e.data.status))) { await new Promise(ok => setTimeout(ok, 2500 * tries)); continue; }
				busy = false; paint(); notice(`توقف: ${e.message || 'انقطع الاتصال'}. أكمل من حيث توقف بالزر نفسه.`, true); return;
			}
			done += r.n; after = r.last; failed.push(...r.failed); S = r.state;
			paint(); show();
			if (!r.more) break;
		}
		busy = false; paint();
		if (failed.length) notice(`تعذّر نقل ${num(failed.length)} مادة (أرقامها: ${failed.slice(0, 20).join('، ')}). بقيت كما كانت.`, true);
		else notice(stop ? 'أُوقف مؤقتًا. أكمل متى شئت.' : dir === 'go' ? `اكتمل النقل: ${num(done)} مادة.` : `اكتمل التراجع: ${num(done)} مادة عادت إلى أقسامها السابقة.`);
	}
	$('#mgStop').onclick = () => { stop = true; $('#mgStop').hidden = true; };
	$('#mgGo').onclick = async () => {
		if (await M.confirmBox({ title: 'نقل المحتوى القديم', html: `<p>تُنقل ${num(S.left)} مادة إلى الأقسام الجديدة. لا يُحذف شيء، ويمكنك التراجع.</p>`, ok: 'نقل' })) run('go');
	};
	$('#mgBack').onclick = async () => {
		if (await M.confirmBox({ title: 'التراجع عن النقل', html: `<p>تعود ${num(S.moved)} مادة إلى أقسامها السابقة، وتعود روابطها السابقة.</p>`, ok: 'تراجع', danger: true })) run('back');
	};
	addEventListener('beforeunload', e => { if (busy) { e.preventDefault(); e.returnValue = ''; } });
	paint();
})();
