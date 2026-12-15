/* «الوسائط»: the screen (the library itself is assets/admin/media.js). */
(function () {
	const root = document.getElementById('baraem-screen');
	if (!root || !window.BaraemMedia) return;
	root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-photo"></i> الوسائط</h1></div>
	<p class="hint">صور الموقع حسب مكان استعمالها، وملفاته حسب نوعها. الملفات الكبيرة جدًا (الصوت والفيديو الطويل) تُرفع من «الملفات».</p>
	<section class="tve-card"><div class="tve-body" id="tvxHost"></div></section>`;
	BaraemMedia.mount(root.querySelector('#tvxHost'), {});
})();
