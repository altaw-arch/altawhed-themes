/* «التواصل والاستشارات»: the social links (an empty one is hidden) and what «أرسل استشارتك» opens.
   Out of «الرئيسية والقائمة» (owner, 27 Dec 2026). Its part of the option tawhed_site, via tawhed/v1/settings/site. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	// Not chosen yet: the same choice as tawhed_ask_mode() on the server.
	const modeOf = s => D.askOff && !['form', 'bot', 'link'].includes(s.ask_mode) ? 'off' : ['form', 'bot', 'link'].includes(s.ask_mode) ? s.ask_mode : s.ask_url && s.ask_url !== (s.ask_bot || '') ? 'link' : s.ask_bot ? 'bot' : 'form';
	const part = s => ({ social: Object.assign({}, s.social), ask_mode: modeOf(s), ask_bot: s.ask_bot || '', ask_url: s.ask_url || '' });
	let st = part(D.site), saved = JSON.stringify(st);
	const isDirty = () => JSON.stringify(st) !== saved;

	root.innerHTML = `
	<div class="tve-head">
		<h1><i class="ti ti-share"></i> التواصل والاستشارات</h1><span class="tve-status" id="ctDirty"></span>
		<div class="acts">
			<a class="tve-btn" href="${esc(D.home)}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i>عرض الموقع</a>
			<button class="tve-btn pri" id="ctSave"><i class="ti ti-device-floppy"></i>حفظ</button>
		</div>
	</div>
	<div id="tveNotice"></div>
	<div class="tvm-split even">
		<section class="tve-card">
			<h2><i class="ti ti-world"></i>روابط التواصل</h2>
			<div class="tve-body">
				<p class="hint">تظهر في الفوتر. الرابط الفارغ لا تظهر أيقونته.</p>
				<div class="tvm-social">${Object.entries(D.social).map(([key, [label, ti]]) => `
					<label class="tvm-soc"><i class="ti ${esc(ti)}" aria-hidden="true"></i><span>${esc(label)}</span><input type="url" dir="ltr" data-soc="${esc(key)}" placeholder="https://..."></label>`).join('')}</div>
			</div>
		</section>
		<section class="tve-card">
			<h2><i class="ti ti-message-question"></i>«أرسل استشارتك»</h2>
			<div class="tve-body">
				<p class="hint">ما يفتحه الزر للزائر.</p>
				<div class="tvm-seg" role="radiogroup" aria-label="ما يفتحه زر أرسل استشارتك">
					${D.askOff ? '<label><input type="radio" name="ctAsk" value="off"> مخفي</label>' : ''}<label><input type="radio" name="ctAsk" value="bot"> بوت تليجرام</label>
					<label><input type="radio" name="ctAsk" value="form"> نموذج الموقع</label>
					<label><input type="radio" name="ctAsk" value="link"> رابط آخر</label>
				</div>
				<label class="f" data-askf="bot" style="margin-top:10px">رابط بوت الاستشارات<input type="url" dir="ltr" id="ctBot" placeholder="https://t.me/...bot"></label>
				<p class="hint" data-askf="form" style="margin-top:10px">تصل الأسئلة إلى لوحة التحكم، ويصلك بكل سؤال بريد.</p>
				<label class="f" data-askf="link" style="margin-top:10px">الرابط (واتساب، نموذج خارجي…)<input type="url" dir="ltr" id="ctUrl" placeholder="https://..."></label>
			</div>
		</section>
	</div>`;

	function dirty() { const d = isDirty(); $('#ctDirty').textContent = d ? 'تعديلات غير محفوظة' : ''; $('#ctDirty').classList.toggle('tvm-warn', d); }
	function paintAsk() {
		root.querySelectorAll('[name=ctAsk]').forEach(r => { r.checked = r.value === st.ask_mode; });
		root.querySelectorAll('[data-askf]').forEach(el => { el.style.display = el.dataset.askf === st.ask_mode ? '' : 'none'; });
	}
	function paint() {
		root.querySelectorAll('[data-soc]').forEach(i => { i.value = st.social[i.dataset.soc] || ''; });
		$('#ctBot').value = st.ask_bot; $('#ctUrl').value = st.ask_url;
		paintAsk(); dirty();
	}
	root.addEventListener('input', e => {
		const t = e.target;
		if (t.dataset.soc) st.social[t.dataset.soc] = t.value.trim();
		else if (t.id === 'ctBot') st.ask_bot = t.value.trim();
		else if (t.id === 'ctUrl') st.ask_url = t.value.trim();
		else if (t.name === 'ctAsk') { st.ask_mode = t.value; paintAsk(); }
		else return;
		t.classList.remove('bad'); dirty();
	});
	$('#ctSave').addEventListener('click', async () => {
		const badSoc = Object.entries(st.social).filter(([, v]) => v && !/^https?:\/\/\S+\.\S+/i.test(v)).map(([k]) => k);
		const badBot = st.ask_mode === 'bot' && !/^https:\/\/\S+\.\S+/i.test(st.ask_bot), badUrl = st.ask_mode === 'link' && !/^(https?:\/\/\S+\.\S+|\/\S*)$/i.test(st.ask_url);
		root.querySelectorAll('[data-soc]').forEach(i => i.classList.toggle('bad', badSoc.includes(i.dataset.soc)));
		$('#ctBot').classList.toggle('bad', badBot); $('#ctUrl').classList.toggle('bad', badUrl);
		const why = [badSoc.length ? 'روابط التواصل يجب أن تبدأ بـ https://' : '', badBot ? 'ضع رابط بوت الاستشارات، ويبدأ بـ https://t.me/' : '', badUrl ? 'رابط «أرسل استشارتك» يجب أن يبدأ بـ https://' : ''].filter(Boolean);
		$('#tveNotice').innerHTML = why.length ? `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>${why.join('. ')}</div>` : '';
		if (why.length) return;
		const btn = $('#ctSave'); btn.disabled = true;
		try {
			st = part(await api({ path: '/tawhed/v1/settings/site', method: 'POST', data: st })); saved = JSON.stringify(st);
			paint(); M.toast('حُفظت الإعدادات');
		} catch (err) { $('#tveNotice').innerHTML = `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>تعذّر الحفظ: ${esc(err.message || '')}</div>`; }
		btn.disabled = false;
	});
	window.addEventListener('beforeunload', e => { if (isDirty()) { e.preventDefault(); e.returnValue = ''; } });
	paint();
})();
