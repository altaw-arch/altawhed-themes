<?php
/* Ported from the approved prototype page consultation.html by port.js. Edit the prototype and re-run the port, or edit here and keep both in step. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<?php get_template_part( 'parts/consult' ); ?>
<?php
add_action(
	'wp_footer',
	function () {
		echo '<script data-tp>window.TAWHED_CURRENT = ' . wp_json_encode( (string) get_queried_object_id(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ";</script>\n";
		?>
<script data-tp>(() => {

const $ = id => document.getElementById(id);
const ID = window.TAWHED_CURRENT;
const toast = t => { const el = $('toast'); el.textContent = t; el.classList.add('show'); clearTimeout(el._t); el._t = setTimeout(() => el.classList.remove('show'), 1800); };


// Text size, remembered for the visitor.
let fs = parseInt(localStorage.getItem('tawhed-fs') || '17', 10);
const applyFs = () => { document.documentElement.style.setProperty('--fs', fs + 'px'); localStorage.setItem('tawhed-fs', fs); };
applyFs();
$('fsUp').onclick = () => { fs = Math.min(24, fs + 1); applyFs(); };
$('fsDown').onclick = () => { fs = Math.max(14, fs - 1); applyFs(); };


$('copyBtn').onclick = async () => {
  const q = (document.querySelector('.q p') || { innerText: '' }).innerText, a = $('answerBody').innerText.replace(/في النموذج:.*\n?/, '');
  try { await navigator.clipboard.writeText((window.TawhedPlain || (s => s))(`${document.querySelector('h1').innerText}\n\nالسؤال:\n${q}\n\nالجواب:\n${a}\n\n${location.href}`)); toast('تم نسخ الاستشارة'); } catch (_) { toast('تعذّر النسخ'); }
};

const saved = () => JSON.parse(localStorage.getItem('tawhed-saved') || '[]');
const paintSave = () => { const on = saved().includes(ID); $('saveBtn').classList.toggle('on', on); $('saveBtn').innerHTML = `<i class="ti ${on ? 'ti-bookmark-filled' : 'ti-bookmark'}"></i>`; $('saveBtn').dataset.tip = on ? 'محفوظة في المفضلة' : 'حفظ في المفضلة'; };
$('saveBtn').onclick = () => { const s = saved(); const i = s.indexOf(ID); i < 0 ? s.push(ID) : s.splice(i, 1); localStorage.setItem('tawhed-saved', JSON.stringify(s)); paintSave(); toast(i < 0 ? 'حُفظت في المفضلة' : 'أُزيلت من المفضلة'); };
paintSave();

$('printBtn').onclick = () => print();

$('helpful').querySelectorAll('button').forEach(b => b.onclick = () => {
  $('helpful').innerHTML = `<span class="thanks"><i class="ti ti-heart"></i> جزاك الله خيرًا على ملاحظتك</span>`;
});



})();</script>
<script data-tp>(window.TawhedNav ? TawhedNav.once : (k, f) => f())('nav-drag', () => {
(n => { if (!n) return; let d = false, mv = false, sx = 0, sl = 0;
  n.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse' || e.button) return; d = true; mv = false; sx = e.clientX; sl = n.scrollLeft; n.classList.add('drag'); });
  addEventListener('pointermove', e => { if (!d) return; const dx = e.clientX - sx; if (Math.abs(dx) > 4) mv = true; n.scrollLeft = sl - dx; });
  addEventListener('pointerup', () => { d = false; n.classList.remove('drag'); }); addEventListener('pointercancel', () => { d = false; n.classList.remove('drag'); });
  n.addEventListener('click', e => { if (mv) { e.preventDefault(); e.stopPropagation(); } }, true);
})(document.getElementById('nav'));
});</script>
		<?php
	},
	99 // after the shared scripts (wp_print_footer_scripts runs at 20)
);
get_footer();
