/* «الرجوع إلى الشكل السابق»: copies the items added with this theme as ordinary WordPress posts (inc/admin/revert.php),
   a few at a time, until none is left. Nothing is deleted. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	let counts = D.counts, running = false;
	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-arrow-back-up"></i> الرجوع إلى الشكل السابق</h1></div>
	<div id="tveNotice"></div>
	<section class="tve-card"><div class="tve-body">
		<p>إن قررت ترك هذا القالب والعودة إلى قالب ووردبريس عادي، شغّل هذه الأداة <b>قبل</b> تغيير القالب.
		تنسخ كل مادة أُضيفت بهذا القالب (مرئيات، صوتيات، تلاوات، كتب، استشارات، أعداد المجلة، مقالات) إلى <b>مقالة ووردبريس عادية</b> بالشكل الذي كانت عليه مواد الموقع:
		الفيديو أو الصوت داخل النص، وملف PDF رابطًا، والسؤال ثم الجواب، والصورة نفسها، والتصنيفات (تصنيفات الموقع القديم نفسها متى عُرفت من ربط الاستيراد)، والتاريخ.</p>
		<p class="hint"><i class="ti ti-shield-check"></i> لا يُحذف شيء أبدًا: لا المقالات القديمة ولا مواد القالب. والمادة المنسوخة لا تُنسخ مرة ثانية، فيمكن تشغيل الأداة أكثر من مرة.</p>
		<div class="tvm-revert-n" id="rvCounts"></div>
		<label class="tve-toggle"><input type="checkbox" id="rvAll"> انسخ أيضًا المواد المستوردة من الموقع القديم (فقط إذا لم تعد مقالاتها الأصلية موجودة، كأن نُقل الموقع إلى استضافة جديدة)</label>
		<div class="tve-row"><button class="tve-btn pri" id="rvRun"><i class="ti ti-copy"></i>انسخها مقالاتٍ عادية</button><button class="tve-btn" id="rvStop" disabled><i class="ti ti-player-stop"></i>إيقاف</button></div>
		<p class="hint" id="rvProg"></p>
		<ul class="tve-att" id="rvLog"></ul>
	</div></section>`;
	const paint = () => {
		$('#rvCounts').innerHTML = `<b>${counts.new}</b> مادة أُضيفت بهذا القالب تنتظر النسخ · <b>${counts.imported}</b> مادة مستوردة (أصلها موجود) · <b>${counts.done}</b> نُسخت`;
	};
	paint();
	// The old posts hidden by «المحتوى القديم»: changing the theme shows the hidden ones again by itself, but those in
	// the trash stay there.
	api({ path: '/tawhed/v1/old-content' }).then(o => {
		if (o && (o.hidden || o.trashed)) $('#tveNotice').innerHTML = `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i><div>المحتوى القديم: <b>${o.hidden}</b> مسودة و<b>${o.trashed}</b> في السلة. تغيير القالب يُظهر المسودات تلقائيًا، أما ما في السلة فأعِده من <a href="tools.php?page=tawhed-old-content">«المحتوى القديم»</a> قبل تغيير القالب.</div></div>`;
	}).catch(() => {});
	let stop = false;
	$('#rvStop').onclick = () => { stop = true; };
	$('#rvRun').onclick = async () => {
		if (running) return; running = true; stop = false;
		$('#rvRun').disabled = true; $('#rvStop').disabled = false;
		let n = 0, left = 0;
		try {
			for (;;) {
				const r = await api({ path: '/tawhed/v1/revert/run', method: 'POST', data: { all: $('#rvAll').checked } });
				counts = r.counts; left = r.left; paint();
				r.done.forEach(d => { if (!d.error) n++; $('#rvLog').insertAdjacentHTML('afterbegin', `<li><i class="ti ${d.error ? 'ti-alert-circle' : 'ti-circle-check'}"></i>${esc(d.title)}${d.error ? ' — ' + esc(d.error) : d.link ? ` <a href="${esc(d.link)}" target="_blank">المقالة</a>` : ''}</li>`); });
				$('#rvProg').textContent = `نُسخت ${n} · بقي ${r.left}`;
				if (!r.left || !r.done.length || stop || r.done.every(d => d.error)) break; // a batch where all fail: stop, never loop
			}
			$('#rvProg').textContent += stop ? ' — أُوقف.' : left ? ` — توقف، وبقي ${left} لم تُنسخ (سببها في السجل). لا تغيّر القالب الآن.` : ' — انتهى. يمكنك الآن تغيير القالب، وستظهر المواد مقالاتٍ عادية.';
		} catch (e) {
			$('#tveNotice').innerHTML = `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>تعذّر: ${esc(e.message || '')}</div>`;
		}
		running = false; $('#rvRun').disabled = false; $('#rvStop').disabled = true;
	};
})();
