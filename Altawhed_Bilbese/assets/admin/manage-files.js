/* «الملفات»: the site's folders, as in an FTP program (assets/admin/files.js). */
(function () {
	const root = document.getElementById('tawhed-screen');
	if (!root || !window.TawhedFiles) return;
	const D = window.TAWHED_M || {};
	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-folders"></i> الملفات</h1></div>
	<p class="hint">مجلدات الموقع وحسابات FTP كما في برنامج FTP. اختر الحساب، وادخل المجلد، ثم ارفع ملفات أو مجلدًا كاملًا بأي حجم (وإن انقطع الاتصال فارفع الملف نفسه ليكمل من حيث توقف). بجانب كل ملف: استبدال بنسخة جديدة (يبقى الاسم والرابط)، وإعادة تسمية، ونقل، وحذف نهائي لا يُسترجع. ملفات الموقع تدخل مكتبة الوسائط أيضًا.${D.canAccounts ? ` <a href="${D.accountsUrl}">إدارة الحسابات</a>` : ''}</p>
	<section class="tve-card"><div class="tve-body" id="tvdHost"></div></section>
	<section class="tve-card"><div class="tve-body" id="tvfHost"></div></section>`;
	const br = TawhedFiles.browser(root.querySelector('#tvfHost'), { mode: 'manage' });
	window.TawhedDrop && TawhedDrop.attach(root.querySelector('#tvdHost'), br); // files-drop.js
})();
