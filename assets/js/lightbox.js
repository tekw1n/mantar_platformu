(function () {
  'use strict';
  // Put data-lightbox on <a href="full.jpg"><img alt="..."></a> (or on an <img>). Optional data-caption.
  // Without JS the link simply opens the image.
  var overlay = null, img, caption, closeBtn, opener = null;

  function build() {
    overlay = document.createElement('div');
    overlay.className = 'lightbox';
    overlay.hidden = true;
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'Fotoğraf önizleme');
    overlay.innerHTML =
      '<figure class="lightbox__figure"><img class="lightbox__img" alt="">' +
      '<figcaption class="lightbox__caption"></figcaption></figure>' +
      '<button type="button" class="lightbox__close" aria-label="Önizlemeyi kapat">&times;</button>';
    img = overlay.querySelector('.lightbox__img');
    caption = overlay.querySelector('.lightbox__caption');
    closeBtn = overlay.querySelector('.lightbox__close');
    document.body.appendChild(overlay);

    closeBtn.addEventListener('click', close);
    // Only the dim backdrop closes; clicks on the photo or caption do not.
    overlay.addEventListener('click', function (e) { if (e.target === overlay) close(); });
  }

  function open(trigger) {
    var thumb = trigger.tagName === 'IMG' ? trigger : trigger.querySelector('img');
    var src = trigger.getAttribute('href') || (thumb && (thumb.currentSrc || thumb.src));
    if (!src) return;
    var text = trigger.getAttribute('data-caption') || (thumb && thumb.alt) || '';

    if (!overlay) build();
    opener = trigger;
    img.src = src;
    img.alt = ''; // the visible caption already names the photo
    caption.textContent = text;
    caption.hidden = text === '';
    overlay.setAttribute('aria-label', text || 'Fotoğraf önizleme');
    overlay.hidden = false;
    document.body.classList.add('lightbox-open');
    closeBtn.focus();
  }

  function close() {
    if (!overlay || overlay.hidden) return;
    overlay.hidden = true;
    img.removeAttribute('src');
    document.body.classList.remove('lightbox-open');
    if (opener && opener.focus) opener.focus();
    opener = null;
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var t = e.target.closest ? e.target.closest('[data-lightbox]') : null;
    if (!t) return;
    e.preventDefault();
    open(t);
  });

  document.addEventListener('keydown', function (e) {
    if (!overlay || overlay.hidden) return;
    if (e.key === 'Escape') { e.preventDefault(); close(); }
    // The close button is the only focusable control: keep focus trapped on it.
    else if (e.key === 'Tab') { e.preventDefault(); closeBtn.focus(); }
  });
})();
