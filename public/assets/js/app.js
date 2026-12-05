/* Interactions only (theme, menu, dropdowns, modals, filters, toasts). All content is rendered by Blade. */
const qs = (s, r = document) => r.querySelector(s),
      qsa = (s, r = document) => [...r.querySelectorAll(s)];

const root = document.documentElement;

function theme(t) {
  root.dataset.theme = t;
  qs('#themeBtn').textContent = t === 'dark' ? '☀' : '☾';
  try { localStorage.setItem('fp-theme', t) } catch (e) {}
}

function toast(m) {
  const e = document.createElement('div');
  e.className = 'toast';
  e.textContent = m;
  qs('#toasts').append(e);
  setTimeout(() => e.remove(), 2800);
}

let saved = 'dark';
try { saved = localStorage.getItem('fp-theme') || 'dark' } catch (e) {}
theme(saved);

qs('#themeBtn').onclick = () => theme(root.dataset.theme === 'dark' ? 'light' : 'dark');
qs('#menuBtn').onclick = () => { qs('#sidebar').classList.toggle('open'); qs('#scrim').classList.toggle('open') };
qs('#scrim').onclick = () => qs('#menuBtn').click();

const rows = f => qsa('.view tbody tr, .view .prod').forEach(r => r.style.display = f(r) ? '' : 'none');
qs('#search').oninput = e => rows(r => r.textContent.toLowerCase().includes(e.target.value.toLowerCase()));

document.addEventListener('click', e => {
  const c = s => e.target.closest(s);
  let x;
  if (!c('.dd')) qsa('.dd-menu').forEach(m => m.classList.remove('open'));
  if (x = c('[data-dd]')) {
    const m = x.nextElementSibling, o = m.classList.contains('open');
    qsa('.dd-menu').forEach(d => d.classList.remove('open'));
    m.classList.toggle('open', !o);
  }
  else if (x = c('[data-open]')) qs('#' + x.dataset.open).classList.add('open');
  else if (c('[data-close]') || e.target.classList.contains('modal-bg')) qsa('.modal-bg').forEach(m => m.classList.remove('open'));
  else if (x = c('[data-pay]')) { qsa('[data-pay]').forEach(l => l.classList.remove('on')); x.classList.add('on') }
  else if (x = c('[data-chips] .chip')) {
    qsa('.chip', x.parentNode).forEach(l => l.classList.remove('on'));
    x.classList.add('on');
    const v = x.textContent.trim();
    qsa('tbody tr', qs(x.parentNode.dataset.chips)).forEach(r => r.style.display = v === 'الكل' || r.dataset.status === v ? '' : 'none');
  }
  else if (c('[data-clear-notif]')) { e.preventDefault(); qs('#notifDot')?.remove(); toast('تم مسح الإشعارات') }
  if (x = c('[data-toast]')) { toast(x.dataset.toast); qsa('.modal-bg').forEach(m => m.classList.remove('open')) }
});

document.addEventListener('change', e => {
  const f = e.target.dataset.filter;
  if (f) qsa('tbody tr', qs(f)).forEach(r => r.style.display = !e.target.value || r.dataset.status === e.target.value ? '' : 'none');
});

document.addEventListener('input', e => {
  const g = e.target.dataset.filterItems;
  if (g) qsa('.prod', qs(g)).forEach(p => p.style.display = p.textContent.includes(e.target.value) ? '' : 'none');
});

addEventListener('keydown', e => {
  if (e.key === 'Escape') qsa('.modal-bg').forEach(m => m.classList.remove('open'));
});
