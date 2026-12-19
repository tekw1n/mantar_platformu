// Turkish anatomy panel: part list, info text (aria-live), isolate / clear / wireframe / reset. Text only via textContent.
const IDLE = 'Bir anatomik parçayı sahnede tıklayarak veya listeden seçerek kayıtlı morfolojik açıklamasını görün.';
const NO_DATA = 'Bu tür için kayıtlı morfolojik bilgi bulunmuyor.';
const NO_LABELS = 'Bu GLB modelinde anatomik parça etiketi bulunmuyor; parça seçimi kullanılamıyor.';

export function bindUi({ partsData, procedural, api, signal }) {
  const $ = (id) => document.getElementById(id);
  const info = $('morph3d-info');
  const list = document.querySelector('.anatomy__list');
  const buttons = [...document.querySelectorAll('.anatomy__btn')];
  const isoBtn = $('morph3d-isolate'), clearBtn = $('morph3d-clear'), wireBtn = $('morph3d-wire'), resetBtn = $('morph3d-reset');
  const byId = new Map(partsData.map((p) => [p.id, p]));
  const on = (el, ev, fn) => el.addEventListener(ev, fn, { signal });

  function say(title, text, defaults = []) {
    info.replaceChildren();
    if (title) {
      const h = document.createElement('h3');
      h.textContent = title;
      info.appendChild(h);
    }
    const p = document.createElement('p');
    p.textContent = text;
    info.appendChild(p);
    if (procedural && defaults.length) {
      const note = document.createElement('p');
      note.className = 'anatomy__note';
      note.textContent = `Kayıtta belirtilmemiş, temsili çizildi: ${defaults.join(', ')}.`;
      info.appendChild(note);
    }
  }

  function setIsolate(v) {
    isoBtn.setAttribute('aria-pressed', String(v));
    api.setIsolate(v);
  }

  function setSelected(id) {
    buttons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.part === id)));
    isoBtn.disabled = clearBtn.disabled = !id;
    if (!id) {
      if (isoBtn.getAttribute('aria-pressed') === 'true') setIsolate(false);
      say('', IDLE);
      return;
    }
    const p = byId.get(id);
    say(p ? p.label : id, (p && p.text) || NO_DATA, p?.defaults);
  }

  function setHover(id) {
    buttons.forEach((b) => b.classList.toggle('is-hover', b.dataset.part === id));
  }

  if (api.size === 0) { // nothing is labelled: no fake parts
    if (list) list.hidden = true;
    isoBtn.disabled = clearBtn.disabled = true;
    say('', NO_LABELS);
  } else {
    buttons.forEach((b) => {
      if (!api.hasPart(b.dataset.part)) b.closest('li').hidden = true;
      on(b, 'click', () => api.select(b.dataset.part === api.getSelected() ? null : b.dataset.part));
    });
    setSelected(null);
  }
  on(isoBtn, 'click', () => setIsolate(isoBtn.getAttribute('aria-pressed') !== 'true'));
  on(clearBtn, 'click', () => api.select(null));
  on(wireBtn, 'click', () => {
    const v = wireBtn.getAttribute('aria-pressed') !== 'true';
    wireBtn.setAttribute('aria-pressed', String(v));
    api.setWireframe(v);
  });
  on(resetBtn, 'click', () => api.resetView());
  on(document, 'keydown', (e) => { if (e.key === 'Escape' && api.getSelected()) api.select(null); });

  return { setSelected, setHover };
}
