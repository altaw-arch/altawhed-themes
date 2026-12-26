/* «المحتوى القديم» (inc/admin/old-content.php): the old site's posts hidden, brought back or deleted at one click.
   Long jobs (trash, restore, delete) run as small batches until none is left. */
(function () {
	const D = window.TAWHED_OLD, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	let c = D.counts, busy = false;

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-archive"></i> المحتوى القديم</h1></div>
	<div id="ocNotice"></div>
	<section class="tve-card"><div class="tve-body">
		<p>منشورات الموقع القديم بعد نقلها إلى أقسامه الجديدة: تُخفى، أو تُعاد، أو تُحذف، بضغطة واحدة.
		وكل رابط قديم لمنشور نُقل يقود زائره إلى مادته الجديدة، حتى بعد الحذف.</p>
		<div class="oc-stats" id="ocStats"></div>
	</div></section>
	<section class="tve-card"><div class="tve-body oc-acts">
		<div class="oc-act">
			<div><b><i class="ti ti-eye-off"></i> تحويل الكل إلى مسودات</b><small>يختفي المحتوى القديم من الموقع، وتُحفظ حالة كل منشور ليعود كما كان.</small></div>
			<button type="button" class="tve-btn pri" id="ocHide"><i class="ti ti-eye-off"></i>حوّلها إلى مسودات</button>
		</div>
		<div class="oc-act">
			<div><b><i class="ti ti-restore"></i> إعادة الكل كما كان</b><small>كل منشور أخفته هذه الأداة أو نقلته إلى السلة يعود إلى حالته الأصلية بالضبط.</small></div>
			<button type="button" class="tve-btn" id="ocRestore"><i class="ti ti-restore"></i>أعِدها</button>
		</div>
		<div class="oc-act">
			<div><b><i class="ti ti-trash"></i> نقل المسودات إلى السلة</b><small id="ocTrashLine"></small></div>
			<button type="button" class="tve-btn" id="ocTrash"><i class="ti ti-trash"></i>انقلها إلى السلة</button>
		</div>
		<div class="oc-act danger">
			<div><b><i class="ti ti-trash-x"></i> حذف نهائي الآن</b><small id="ocPurgeLine"></small></div>
			<button type="button" class="tve-btn tvm-danger" id="ocPurge"><i class="ti ti-trash-x"></i>احذفها نهائيًا</button>
		</div>
		<p class="hint" id="ocProg" aria-live="polite"></p>
	</div></section>`;

	const notice = (html, kind = 'ok') => { $('#ocNotice').innerHTML = html ? `<div class="tve-notice ${kind}"><i class="ti ${kind === 'bad' ? 'ti-alert-circle' : 'ti-info-circle'}"></i><div>${html}</div></div>` : ''; };

	const paint = () => {
		$('#ocStats').innerHTML = `
			<span><b>${c.visible}</b> ظاهر في الموقع</span>
			<span><b>${c.hidden}</b> مسودة بهذه الأداة</span>
			<span><b>${c.trashed}</b> في السلة</span>
			<span><b>${c.linked}</b> له مادة جديدة يقود إليها رابطه</span>`;
		$('#ocTrashLine').innerHTML = `يمكن استرجاعها من السلة، ويحذفها ووردبريس نفسه نهائيًا بعد <b>${c.trashDays}</b> يومًا.`;
		$('#ocPurgeLine').innerHTML = c.importDrafts
			? `معطّل: في المسودات <b>${c.importDrafts}</b> مادة منقولة لم تُراجع بعد، وأدوات المراجعة تحتاج منشوراتها القديمة. <a href="${esc(D.drafts)}">راجعها أولًا</a>.`
			: 'ما في السلة من المحتوى القديم يُحذف ولا يمكن استرجاعه. والروابط القديمة تبقى تقود إلى المواد الجديدة.';
		$('#ocHide').disabled = busy || !c.visible;
		$('#ocRestore').disabled = busy || !(c.hidden + c.trashed);
		$('#ocTrash').disabled = busy || !c.hidden;
		$('#ocPurge').disabled = busy || !c.trashed || c.importDrafts > 0;
	};
	paint();

	// One action, repeated until the server says nothing is left.
	async function run(act, label) {
		busy = true; paint(); notice('');
		let n = 0, left = 0;
		try {
			for (;;) {
				const r = await api({ path: '/tawhed/v1/old-content/' + act, method: 'POST' });
				c = r.counts; n += r.done; left = r.left; paint();
				$('#ocProg').textContent = `${label}: ${n}` + (r.left ? ` · بقي ${r.left}` : '');
				if (!r.left || !r.done) break;
			}
			if (left) { notice(`توقف وبقي ${left} لم يتغير. أعد المحاولة.`, 'bad'); busy = false; paint(); return; }
			$('#ocProg').textContent = act === 'restore' ? `انتهى: الظاهر في الموقع الآن ${c.visible} منشورًا.` : `${label}: ${n} — انتهى.`;
			M.toast('تم');
		} catch (e) {
			notice('تعذّر: ' + esc(e.message || ''), 'bad');
		}
		busy = false; paint();
	}

	$('#ocHide').onclick = async () => {
		const warn = c.importDone ? '' : '<p><b>لم يُسجَّل انتهاء النقل من الموقع القديم.</b> أداة النقل تقرأ المنشورات الظاهرة فقط، فإن بقي شيء لم يُنقل فانقله أولًا (أو أعِد المحتوى قبل النقل).</p>';
		if (await M.confirmBox({ title: 'تحويل المحتوى القديم إلى مسودات', icon: 'ti-eye-off', ok: 'حوّلها', html: `${warn}<p>سيختفي <b>${c.visible}</b> منشورًا قديمًا من الموقع، ويقود رابط كل منشور نُقل إلى مادته الجديدة. ويمكن إعادتها كلها بزر «أعِدها».</p>` })) run('hide', 'حُوِّل');
	};
	$('#ocRestore').onclick = async () => {
		if (await M.confirmBox({ title: 'إعادة المحتوى القديم', icon: 'ti-restore', ok: 'أعِدها', html: `<p>يعود <b>${c.hidden + c.trashed}</b> منشورًا إلى حالته الأصلية (المنشور منشورًا، والخاص خاصًا).</p>` })) run('restore', 'أُعيد');
	};
	$('#ocTrash').onclick = async () => {
		if (await M.confirmBox({ title: 'نقل المحتوى القديم إلى السلة', icon: 'ti-trash', ok: 'انقلها', html: `<p>تُنقل <b>${c.hidden}</b> مسودة قديمة إلى سلة ووردبريس. يمكن استرجاعها بزر «أعِدها» خلال ${c.trashDays} يومًا، ثم يحذفها ووردبريس نهائيًا.</p>` })) run('trash', 'نُقل');
	};
	$('#ocPurge').onclick = async () => {
		if (await M.confirmBox({ title: 'حذف المحتوى القديم نهائيًا', danger: true, ok: 'احذفها نهائيًا', html: `<p>يُحذف <b>${c.trashed}</b> منشورًا قديمًا من السلة <b>حذفًا لا رجعة فيه</b>. الصور والملفات لا تُحذف، لأن المواد الجديدة تستعملها.</p><p>وتتوقف بعدها أدوات «تصحيح المشايخ» و«مراجعة المسودات» لهذه المواد، لأنها تقرأ المنشور القديم.</p>` })) run('purge', 'حُذف');
	};
})();
