/* The site's own text editor (owner's request, 11 Dec 2026: «not WordPress's editor»), for articles and answers.
   TawhedEditor.mount(textarea, { onChange(), pickImage(done(url)) }) → { get() → clean HTML, set(html), focus() }
   The textarea stays the form's value (hidden); the editor is a box written in place, right to left, with its toolbar:
   paragraph style, bold, italic, underline, strike-through, a colour of the site's, lists, quote, line, the four
   alignments, link, picture, clear formatting, undo / redo, the HTML itself, full screen, and the count of words.
   Pasted text (Word, other sites) and the saved text are cleaned to the few tags and styles the site shows. */
window.TawhedEditor = (function () {
	// Text colours: twelve ready ones (the site's first), and any other from the picker (owner's request, 11 Dec 2026).
	const COLORS = [['#7A1F1F', 'عنابي'], ['#1F6B45', 'أخضر'], ['#9A7420', 'ذهبي'], ['#1F2328', 'أسود'], ['#C0392B', 'أحمر'], ['#D35400', 'برتقالي'], ['#B7950B', 'أصفر داكن'], ['#117864', 'فيروزي'], ['#1F4E8C', 'أزرق'], ['#6C3483', 'بنفسجي'], ['#7B7D7D', 'رمادي'], ['#5D4037', 'بني']];
	// Honorifics the article's type (Amiri) draws (checked one by one: the others of U+FD40–FD4F are missing from it).
	// On the site, a copied text gets their words instead (sheikhs.js: TawhedPlain), for places that cannot show them.
	const SYMBOLS = [['ﷺ', 'صلى الله عليه وسلم'], ['ﷻ', 'جل جلاله'], ['ﷲ', 'لفظ الجلالة'], ['﷽', 'البسملة']];
	// Text sizes, relative to the text (they follow the reader's size buttons): font size n of the browser's command → em.
	const SIZES = [['', 'حجم عادي'], ['0.85em', 'صغير'], ['1.2em', 'كبير'], ['1.45em', 'كبير جدًا']];
	const FONT_SIZE = { 2: '0.85em', 5: '1.2em', 6: '1.45em' }, SIZE_CMD = { '': 3, '0.85em': 2, '1.2em': 5, '1.45em': 6 };
	const okSize = s => (SIZES.some(x => x[0] && x[0] === String(s || '').trim()) ? String(s).trim() : '');
	const BLOCKS = [['p', 'فقرة'], ['h2', 'عنوان رئيسي'], ['h3', 'عنوان فرعي'], ['h4', 'عنوان صغير'], ['blockquote', 'اقتباس']];
	const KEEP = { P: 1, H2: 1, H3: 1, H4: 1, STRONG: 1, EM: 1, U: 1, S: 1, UL: 1, OL: 1, LI: 1, BLOCKQUOTE: 1, HR: 1, A: 1, IMG: 1, BR: 1, TABLE: 1, THEAD: 1, TBODY: 1, TR: 1, TD: 1, TH: 1, SPAN: 1 };
	const RENAME = { B: 'STRONG', I: 'EM', STRIKE: 'S', DEL: 'S', DIV: 'P', H1: 'H2', H5: 'H4', H6: 'H4', FONT: 'SPAN' };
	const ALIGNED = { P: 1, H2: 1, H3: 1, H4: 1, LI: 1, TD: 1, TH: 1, BLOCKQUOTE: 1 };
	// Any plain colour (#rrggbb, #rgb, rgb() as the browser writes it, a few names); not black, the text's own colour.
	const NAMED = { red: '#ff0000', blue: '#0000ff', green: '#008000', maroon: '#800000', navy: '#000080', purple: '#800080', orange: '#ffa500', gray: '#808080', grey: '#808080', teal: '#008080', olive: '#808000', brown: '#a52a2a' };
	const okColor = c => {
		c = String(c || '').trim().toLowerCase();
		c = NAMED[c] || c;
		if (/^rgb/.test(c)) { const m = c.match(/\d+/g) || []; c = '#' + m.slice(0, 3).map(n => Math.min(255, +n).toString(16).padStart(2, '0')).join(''); }
		if (/^#[0-9a-f]{3}$/.test(c)) c = '#' + c.slice(1).split('').map(x => x + x).join('');
		return /^#[0-9a-f]{6}$/.test(c) && c !== '#000000' ? c : '';
	};
	const okUrl = u => /^(https?:\/\/|mailto:|\/|#)/i.test(String(u || '').trim());

	/* Only what the site shows: the tags above; text-align on blocks; a palette colour on a span; safe links and pictures. */
	function clean(html) {
		// An inert document: a pasted <img onerror> never runs while it is read (security review, 11 Dec 2026).
		const box = new DOMParser().parseFromString('<!DOCTYPE html><body><div></div>', 'text/html').body.firstChild;
		box.innerHTML = String(html || '');
		const walk = el => {
			for (const n of [...el.childNodes]) {
				if (n.nodeType === 8) { n.remove(); continue; } // comments (Word leaves many)
				if (n.nodeType !== 1) continue;
				let tag = RENAME[n.tagName] || n.tagName;
				if (/^(SCRIPT|STYLE|META|LINK|TITLE|XML|O:P|IFRAME|OBJECT|EMBED|FORM|INPUT|BUTTON|SELECT|TEXTAREA)$/.test(n.tagName)) { n.remove(); continue; }
				if (!KEEP[tag]) { walk(n); n.replaceWith(...n.childNodes); continue; } // unknown tag: its text stays
				let el2 = n;
				if (tag !== n.tagName) { el2 = document.createElement(tag); el2.append(...n.childNodes); for (const a of n.attributes) el2.setAttribute(a.name, a.value); n.replaceWith(el2); }
				const align = (el2.style && el2.style.textAlign) || el2.getAttribute('align') || '';
				const color = n.tagName === 'FONT' ? okColor(n.getAttribute('color')) : okColor(el2.style && el2.style.color);
				const size = n.tagName === 'FONT' ? (FONT_SIZE[n.getAttribute('size')] || '') : okSize(el2.style && el2.style.fontSize);
				const href = el2.getAttribute('href'), src = el2.getAttribute('src'), alt = el2.getAttribute('alt');
				for (const a of [...el2.attributes]) el2.removeAttribute(a.name);
				if (ALIGNED[tag] && /^(right|center|left|justify)$/.test(align) && align !== 'right') el2.style.textAlign = align;
				if (tag === 'A') { if (okUrl(href)) el2.setAttribute('href', href.trim()); else { walk(el2); el2.replaceWith(...el2.childNodes); continue; } }
				if (tag === 'IMG') { if (src && /^(https?:\/\/|\/)/i.test(src)) { el2.setAttribute('src', src); el2.setAttribute('alt', alt || ''); } else { el2.remove(); continue; } }
				if (tag === 'SPAN') { if (color) el2.style.color = color; if (size) el2.style.fontSize = size; if (!color && !size) { walk(el2); el2.replaceWith(...el2.childNodes); continue; } }
				walk(el2);
			}
		};
		walk(box);
		// Loose text and inline pieces at the top level go into paragraphs; empty paragraphs go.
		const out = document.createElement('div');
		let p = null;
		for (const n of [...box.childNodes]) {
			const block = n.nodeType === 1 && /^(P|H2|H3|H4|UL|OL|BLOCKQUOTE|HR|TABLE)$/.test(n.tagName);
			if (block) { p = null; out.appendChild(n); continue; }
			if (n.nodeType === 3 && !n.textContent.trim() && !p) continue;
			if (!p) { p = document.createElement('p'); out.appendChild(p); }
			p.appendChild(n);
		}
		out.querySelectorAll('p,h2,h3,h4,li').forEach(b => { if (!b.textContent.replace(/ /g, ' ').trim() && !b.querySelector('img,br')) b.remove(); });
		return out.innerHTML.replace(/&nbsp;/g, ' ').replace(/(<br>\s*)+<\/p>/g, '</p>').trim();
	}

	const css = `
.twe{border:1px solid var(--line,#E7E0D0);border-radius:12px;background:#fff;overflow:hidden;display:flex;flex-direction:column}
.twe:focus-within{border-color:var(--gold,#C9A24A);box-shadow:0 0 0 1px var(--gold,#C9A24A)}
.twe-bar{display:flex;flex-wrap:wrap;align-items:center;gap:2px;padding:6px 8px;background:#FBF8F1;border-bottom:1px solid var(--line,#E7E0D0);position:sticky;top:0;z-index:2}
.twe-bar button,.twe-bar select{all:unset;box-sizing:border-box;cursor:pointer;height:32px;min-width:32px;padding:0 6px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;gap:4px;font:600 13px Cairo,sans-serif;color:#3a3a3a}
.twe-bar button i{font-size:18px}
.twe-bar button:hover,.twe-bar select:hover{background:#EFE7D6}
.twe-bar button.on{background:#7A1F1F;color:#fff}
.twe-bar select[data-c="size"]{min-width:96px;margin-inline-start:4px}
.twe-bar select{padding:0 26px 0 10px;border:1px solid var(--line,#E7E0D0);background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%23777'/%3E%3C/svg%3E") no-repeat left 9px center;min-width:118px}
.twe-sep{width:1px;height:22px;background:var(--line,#E7E0D0);margin:0 4px}
.twe-pop{position:relative}
.twe-colors,.twe-syms{position:absolute;top:36px;right:0;display:none;flex-direction:column;gap:8px;padding:10px;background:#fff;border:1px solid var(--line,#E7E0D0);border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.14);z-index:5}
.twe-pop.open .twe-colors,.twe-pop.open .twe-syms{display:flex}
.twe-grid{display:grid;grid-template-columns:repeat(6,24px);gap:6px}
.twe-bar .twe-grid button{width:24px;height:24px;min-width:0;padding:0;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 1px rgba(0,0,0,.18)}
.twe-bar .twe-grid button:hover{transform:scale(1.15)}
.twe-more{display:flex;gap:6px;justify-content:space-between}
.twe-bar .twe-more label,.twe-bar .twe-more button{all:unset;box-sizing:border-box;cursor:pointer;display:inline-flex;align-items:center;gap:4px;padding:4px 8px;border-radius:8px;border:1px solid var(--line,#E7E0D0);font:600 12px Cairo,sans-serif;color:#555;position:relative;white-space:nowrap}
.twe-more input[type=color]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
.twe-bar .twe-colorbtn{position:relative;padding:0 6px 0 8px;gap:2px}
.twe-a{font:700 17px Cairo,sans-serif;line-height:1;padding-bottom:4px}
.twe-swatch{position:absolute;bottom:5px;right:8px;width:14px;height:4px;border-radius:2px}
.twe-syms{min-width:230px;gap:2px}
.twe-bar .twe-syms button{justify-content:flex-start;gap:10px;height:40px;padding:0 10px;width:100%}
.twe-syms b{font:400 26px/1 Amiri,serif;color:#7A1F1F;min-width:34px;text-align:center}
.twe-syms .bas b{font-size:20px;min-width:0}
.twe-bar .twe-symbtn b{font:400 22px/1 Amiri,serif}
.twe-area{min-height:clamp(420px,56vh,680px);max-height:clamp(420px,56vh,680px);overflow-y:auto;padding:16px 20px;outline:none;direction:rtl;text-align:right;font:400 18px/2 Amiri,'Noto Naskh Arabic',serif;color:#1F2328}
/* .twe .twe-area: above the dashboard's own rules (they made paragraphs small and lists bare) */
.twe .twe-area :is(p,li,blockquote,td,th,span,strong,em,u,s,a){font-family:inherit;font-size:inherit;line-height:inherit}
.twe .twe-area p{margin:0 0 .8em;color:inherit}
.twe .twe-area ul{list-style:disc}.twe .twe-area ol{list-style:decimal}.twe .twe-area li{display:list-item;margin:0 0 .3em}.twe-area h2,.twe-area h3,.twe-area h4{font-family:Cairo,sans-serif;color:#7A1F1F;line-height:1.6;margin:1em 0 .4em}
.twe-area h2{font-size:1.25em}.twe-area h3{font-size:1.1em}.twe-area h4{font-size:1em}
.twe-area blockquote{margin:0 0 .8em;padding:8px 14px;border-inline-start:4px solid #C9A24A;background:#FBF6EA;border-radius:8px}
.twe .twe-area ul,.twe .twe-area ol{padding-inline-start:1.6em;margin:0 0 .8em}
.twe-area img{max-width:100%;height:auto;border-radius:8px}
.twe-area a{color:#1F6B45;text-decoration:underline}
.twe-area table{border-collapse:collapse;margin:0 0 .8em}.twe-area td,.twe-area th{border:1px solid #E7E0D0;padding:6px 10px}
.twe-area:empty::before{content:attr(data-ph);color:#9a958c}
.twe-code{display:none;min-height:clamp(420px,56vh,680px);border:0;border-radius:0;padding:14px 16px;font:13px/1.7 Consolas,monospace;direction:ltr;text-align:left;resize:vertical;outline:none}
.twe.code .twe-area{display:none}.twe.code .twe-code{display:block}
.twe.code .twe-bar [data-c]:not([data-c="code"]):not([data-c="full"]),.twe.code .twe-bar select,.twe.code .twe-pop{opacity:.35;pointer-events:none}
.twe-foot{display:flex;justify-content:space-between;padding:5px 12px;border-top:1px solid var(--line,#E7E0D0);background:#FBF8F1;font:12px Cairo,sans-serif;color:#6b665e}
.twe.full{position:fixed;inset:12px;z-index:100050;box-shadow:0 20px 60px rgba(0,0,0,.35)}
.twe.full .twe-area,.twe.full .twe-code{min-height:0;max-height:none;flex:1}
.twe-link{position:absolute;z-index:6;display:none;gap:6px;align-items:center;padding:8px;background:#fff;border:1px solid var(--line,#E7E0D0);border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.14)}
.twe-link.open{display:flex}.twe-link input{width:260px;direction:ltr;border:1px solid var(--line,#E7E0D0);border-radius:8px;padding:6px 9px;font:13px Cairo,sans-serif}
.twe-link button{all:unset;cursor:pointer;padding:6px 12px;border-radius:8px;background:#1F6B45;color:#fff;font:600 13px Cairo,sans-serif}
`;
	let styled = false;

	function mount(ta, opt) {
		opt = opt || {};
		if (!styled) { const s = document.createElement('style'); s.textContent = css; document.head.appendChild(s); styled = true; }
		// An inert document: a pasted <img onerror> never runs while it is read (security review, 11 Dec 2026).
		const box = new DOMParser().parseFromString('<!DOCTYPE html><body><div></div>', 'text/html').body.firstChild;
		box.className = 'twe';
		box.innerHTML = `<div class="twe-bar" role="toolbar" aria-label="أدوات التحرير">
			<select data-c="block" title="نوع الفقرة">${BLOCKS.map(([v, l]) => `<option value="${v}">${l}</option>`).join('')}</select>
			<select data-c="size" title="حجم الخط">${SIZES.map(([v, l]) => `<option value="${v}">${l}</option>`).join('')}</select>
			<span class="twe-sep"></span>
			<button type="button" data-c="bold" title="عريض (Ctrl+B)"><i class="ti ti-bold"></i></button>
			<button type="button" data-c="italic" title="مائل (Ctrl+I)"><i class="ti ti-italic"></i></button>
			<button type="button" data-c="underline" title="تسطير (Ctrl+U)"><i class="ti ti-underline"></i></button>
			<button type="button" data-c="strikeThrough" title="يتوسطه خط"><i class="ti ti-strikethrough"></i></button>
			<span class="twe-pop"><button type="button" data-c="colors" class="twe-colorbtn" title="لون النص"><span class="twe-a">أ</span><span class="twe-swatch" style="background:#7A1F1F"></span><i class="ti ti-chevron-down" style="font-size:12px"></i></button><span class="twe-colors"><span class="twe-grid">${COLORS.map(([c, n]) => `<button type="button" data-color="${c}" title="${n}" style="background:${c}"></button>`).join('')}</span><span class="twe-more"><label title="اختيار أي لون"><i class="ti ti-color-picker"></i>لون آخر<input type="color" value="#7A1F1F"></label><button type="button" data-color="" title="إعادة لون النص الأصلي"><i class="ti ti-x"></i>بلا لون</button></span></span></span>
			<span class="twe-pop"><button type="button" data-c="symbols" class="twe-symbtn" title="رموز: صلى الله عليه وسلم، جل جلاله…"><b>&#xFDFA;</b><i class="ti ti-chevron-down" style="font-size:12px"></i></button><span class="twe-syms">${SYMBOLS.map(([s, n]) => `<button type="button" data-sym="${s}"${s === '﷽' ? ' class="bas"' : ''}><b>${s}</b>${n}</button>`).join('')}</span></span>
			<span class="twe-sep"></span>
			<button type="button" data-c="insertUnorderedList" title="قائمة نقطية"><i class="ti ti-list"></i></button>
			<button type="button" data-c="insertOrderedList" title="قائمة مرقمة"><i class="ti ti-list-numbers"></i></button>
			<button type="button" data-c="quote" title="اقتباس"><i class="ti ti-blockquote"></i></button>
			<button type="button" data-c="insertHorizontalRule" title="خط فاصل"><i class="ti ti-separator"></i></button>
			<span class="twe-sep"></span>
			<button type="button" data-c="justifyRight" title="محاذاة لليمين"><i class="ti ti-align-right"></i></button>
			<button type="button" data-c="justifyCenter" title="توسيط"><i class="ti ti-align-center"></i></button>
			<button type="button" data-c="justifyLeft" title="محاذاة لليسار"><i class="ti ti-align-left"></i></button>
			<button type="button" data-c="justifyFull" title="ضبط الطرفين"><i class="ti ti-align-justified"></i></button>
			<span class="twe-sep"></span>
			<button type="button" data-c="link" title="رابط"><i class="ti ti-link"></i></button>
			<button type="button" data-c="unlink" title="إزالة الرابط"><i class="ti ti-unlink"></i></button>
			${opt.pickImage ? '<button type="button" data-c="image" title="إدراج صورة من الوسائط"><i class="ti ti-photo-plus"></i></button>' : ''}
			<span class="twe-sep"></span>
			<button type="button" data-c="removeFormat" title="إزالة التنسيق"><i class="ti ti-clear-formatting"></i></button>
			<button type="button" data-c="undo" title="تراجع (Ctrl+Z)"><i class="ti ti-arrow-forward-up"></i></button>
			<button type="button" data-c="redo" title="إعادة (Ctrl+Y)"><i class="ti ti-arrow-back-up"></i></button>
			<span class="twe-sep"></span>
			<button type="button" data-c="code" title="عرض HTML"><i class="ti ti-code"></i></button>
			<button type="button" data-c="full" title="ملء الشاشة"><i class="ti ti-maximize"></i></button>
		</div>
		<div class="twe-area" contenteditable="true" dir="rtl" data-ph="اكتب النص هنا…"></div>
		<textarea class="twe-code" spellcheck="false" aria-label="HTML"></textarea>
		<div class="twe-link"><input type="url" placeholder="https://"><button type="button">إدراج</button></div>
		<div class="twe-foot"><span class="twe-count"></span><span>يُنظَّف النص الملصوق من وورد تلقائيًا</span></div>`;
		ta.style.display = 'none';
		ta.after(box);
		const area = box.querySelector('.twe-area'), code = box.querySelector('.twe-code'), bar = box.querySelector('.twe-bar');
		const sel = box.querySelector('[data-c="block"]'), linkBox = box.querySelector('.twe-link'), linkIn = linkBox.querySelector('input');
		const isCode = () => box.classList.contains('code');
		let saved = null;
		const keep = () => { const s = getSelection(); if (s.rangeCount && area.contains(s.anchorNode)) saved = s.getRangeAt(0).cloneRange(); };
		const back = () => { area.focus(); if (saved) { const s = getSelection(); s.removeAllRanges(); s.addRange(saved); } };
		const exec = (c, v) => { back(); document.execCommand('styleWithCSS', false, c === 'foreColor'); document.execCommand(c, false, v); changed(); };
		const count = () => { const n = (area.innerText || '').trim().split(/\s+/).filter(Boolean).length; box.querySelector('.twe-count').textContent = n + ' كلمة'; };
		const changed = () => { ta.value = get(); count(); paint(); opt.onChange && opt.onChange(); };
		const paint = () => {
			const s = getSelection();
			if (!s.rangeCount || !area.contains(s.anchorNode)) return;
			['bold', 'italic', 'underline', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList', 'justifyCenter', 'justifyLeft', 'justifyFull'].forEach(c => { const b = bar.querySelector(`[data-c="${c}"]`); if (b) b.classList.toggle('on', document.queryCommandState(c)); });
			let n = s.anchorNode; n = n && n.nodeType === 3 ? n.parentNode : n;
			const blk = n && n.closest ? n.closest('p,h2,h3,h4,blockquote') : null;
			sel.value = blk && area.contains(blk) ? blk.tagName.toLowerCase() : 'p';
			bar.querySelector('[data-c="quote"]').classList.toggle('on', sel.value === 'blockquote');
		};
		function get() { return clean(isCode() ? code.value : area.innerHTML); }
		function set(html) { area.innerHTML = clean(html); code.value = area.innerHTML; ta.value = area.innerHTML; count(); }

		document.addEventListener('selectionchange', () => { keep(); paint(); });
		area.addEventListener('input', changed);
		code.addEventListener('input', () => { ta.value = get(); opt.onChange && opt.onChange(); });
		area.addEventListener('keydown', e => {
			// Enter makes a paragraph, not a <div>.
			if (e.key === 'Enter' && !e.shiftKey) { document.execCommand('defaultParagraphSeparator', false, 'p'); }
		});
		area.addEventListener('paste', e => {
			const html = e.clipboardData.getData('text/html'), text = e.clipboardData.getData('text/plain');
			e.preventDefault();
			if (html) document.execCommand('insertHTML', false, clean(html));
			else document.execCommand('insertHTML', false, text.split(/\r?\n\s*\r?\n|\r?\n/).filter(t => t.trim()).map(t => '<p>' + t.replace(/[&<>]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c])) + '</p>').join(''));
			changed();
		});
		sel.addEventListener('change', () => exec('formatBlock', '<' + sel.value + '>'));
		const sizeSel = box.querySelector('[data-c="size"]');
		sizeSel.addEventListener('change', () => { exec('fontSize', SIZE_CMD[sizeSel.value] || 3); sizeSel.value = ''; });
		// A colour on the selection; the bar under «أ» shows the last one used. «بلا لون» gives the text its own colour back.
		const swatch = box.querySelector('.twe-swatch');
		const color = c => { if (c) { exec('foreColor', c); swatch.style.background = c; } else { back(); document.execCommand('styleWithCSS', false, true); document.execCommand('foreColor', false, '#000000'); changed(); } };
		box.querySelector('.twe-more input[type=color]').addEventListener('change', e => { closePops(); color(e.target.value); });
		const closePops = () => box.querySelectorAll('.twe-pop.open').forEach(p => p.classList.remove('open'));
		bar.addEventListener('mousedown', e => { if (e.target.closest('button')) e.preventDefault(); }); // the selection stays in the text
		bar.addEventListener('click', e => {
			const b = e.target.closest('button');
			if (!b) return;
			if (b.dataset.color !== undefined) { closePops(); color(b.dataset.color); return; }
			if (b.dataset.sym) { closePops(); exec('insertText', b.dataset.sym); return; }
			const c = b.dataset.c;
			if (c === 'colors' || c === 'symbols') {
				const p = b.closest('.twe-pop'), was = p.classList.contains('open');
				closePops();
				if (!was) {
					// Opened toward the side where it fits inside the editor (it went past the edge, owner's report).
					const panel = p.querySelector('.twe-colors,.twe-syms');
					panel.style.transform = ''; panel.style.left = 'auto'; panel.style.right = '0';
					p.classList.add('open');
					const br = box.getBoundingClientRect(), fits = () => { const r = panel.getBoundingClientRect(); return r.left >= br.left + 6 && r.right <= br.right - 6; };
					if (!fits()) { panel.style.right = 'auto'; panel.style.left = '0'; } // the other side
					if (!fits()) { // neither: pushed in from the left edge
						panel.style.left = 'auto'; panel.style.right = '0';
						panel.style.transform = `translateX(${Math.round(br.left + 6 - panel.getBoundingClientRect().left)}px)`;
					}
				}
				return;
			}
			if (c === 'quote') { exec('formatBlock', sel.value === 'blockquote' ? '<p>' : '<blockquote>'); return; }
			if (c === 'link') { keep(); const r = b.getBoundingClientRect(), br = box.getBoundingClientRect(); linkBox.style.top = (r.bottom - br.top + 6) + 'px'; linkBox.style.right = (br.right - r.right) + 'px'; const a = saved && (saved.startContainer.parentNode.closest ? saved.startContainer.parentNode.closest('a') : null); linkIn.value = a ? a.getAttribute('href') : ''; linkBox.classList.add('open'); linkIn.focus(); return; }
			if (c === 'image') { keep(); opt.pickImage(url => { if (url) exec('insertHTML', '<img src="' + String(url).replace(/"/g, '%22') + '" alt="">'); }); return; }
			if (c === 'code') {
				if (isCode()) { area.innerHTML = clean(code.value); box.classList.remove('code'); b.classList.remove('on'); }
				else { code.value = clean(area.innerHTML).replace(/<\/(p|h2|h3|h4|li|blockquote|ul|ol|table|tr)>/g, '</$1>\n'); box.classList.add('code'); b.classList.add('on'); }
				changed(); return;
			}
			if (c === 'full') { box.classList.toggle('full'); b.classList.toggle('on'); b.querySelector('i').className = 'ti ' + (box.classList.contains('full') ? 'ti-minimize' : 'ti-maximize'); return; }
			exec(c);
		});
		linkBox.querySelector('button').addEventListener('click', () => { const u = linkIn.value.trim(); linkBox.classList.remove('open'); if (!u) { exec('unlink'); return; } const bare = !okUrl(u) && /^[a-z0-9-]+(\.[a-z0-9-]+)+([\/?#]|$)/i.test(u); if (okUrl(u) || bare) exec('createLink', bare ? 'https://' + u : u); });
		linkIn.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); linkBox.querySelector('button').click(); } if (e.key === 'Escape') linkBox.classList.remove('open'); });
		document.addEventListener('mousedown', e => { if (!box.contains(e.target)) { linkBox.classList.remove('open'); box.querySelectorAll('.twe-pop.open').forEach(p => p.classList.remove('open')); } });
		addEventListener('keydown', e => { if (e.key === 'Escape' && box.classList.contains('full')) bar.querySelector('[data-c="full"]').click(); });
		set(ta.value);
		return { get, set, focus: () => area.focus(), el: box };
	}
	return { mount, clean };
})();
