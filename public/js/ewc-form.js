(function () {
  /* =========================================
     BASIC DOM HELPERS & EARLY EXIT
     ========================================= */

  const $ = (s, el = document) => el.querySelector(s);
  const form = $('#ewc-form');
  if (!form) return;

  /* =========================================
     CORE DOM REFERENCES
     ========================================= */

  const drop = $('#ewc-drop');
  const fileInput = $('#ewc-file');
  const msg = $('.ewc-message');
  const countrySelect = $('#ewc-country');
  const cloud = $('.ewc-cloud');
  const uploadLabel = $('.ewc-upload-label');
  const dropErrorText = $('.ewc-drop-error-text');
  const formCard = document.querySelector('.ewc-card');

  /* =========================================
     CONFIG (ALLOWED TYPES, MAX SIZE, RECAPTCHA)
     ========================================= */

  const allowed = (window.EWC && EWC.allowed) || [
    'image/jpeg',
    'image/png',
    'image/webp',
    'application/pdf',
    'image/heic',
    'image/heif'
  ];

  const maxSize = (window.EWC && EWC.maxSize) || 5 * 1024 * 1024;

  const siteKey =
    (window.EWC && EWC.siteKey) ||
    (document.querySelector('meta[name="recaptcha-sitekey"]') || {}).content ||
    null;

  /* =========================================
     UI HELPERS: UPLOAD STATE & CLOUD ICON
     ========================================= */

  function setUploadState(state, label) {
    if (!drop || !cloud) return;

    drop.classList.remove('ok', 'error');

    if (uploadLabel) uploadLabel.textContent = '';
    if (dropErrorText) dropErrorText.textContent = '';

    // reset cloud state each time
    setCloud();

    if (state === 'ok') {
      drop.classList.add('ok');
      if (uploadLabel) uploadLabel.textContent = label || '';
      setCloud('uploaded');
    } else if (state === 'error') {
      drop.classList.add('error');
      if (uploadLabel) uploadLabel.textContent = 'Prijenos nije uspio';
      if (dropErrorText) dropErrorText.textContent = '* Format nije podržan';
      setCloud('error');
    }
    // any other state (reset) → keep default icon and no text
  }

  // Cloud visual states (normal / uploaded / error)
  function setCloud(state) {
    if (!cloud) return;

    cloud.classList.remove('ewc-cloud--uploaded', 'ewc-cloud--error');

    if (state === 'uploaded') {
      cloud.classList.add('ewc-cloud--uploaded');
    } else if (state === 'error') {
      cloud.classList.add('ewc-cloud--error');
    }
  }

  /* =========================================
     GLOBAL MESSAGE (TOP NOTIFICATION)
     ========================================= */

  function setMessage(text, ok) {
    if (!msg) return;

    msg.textContent = text || '';
    msg.className = 'ewc-message' + (text ? (ok ? ' ok' : ' err') : '');
  }

  /* =========================================
     FRONTEND VALIDATION (REQUIRED + EMAIL)
     ========================================= */

  const requiredInputs = Array.from(
    form.querySelectorAll('input[required], select[required], textarea[required]')
  );

  function getFieldWrapper(input) {
    return input.closest('.field') || input.closest('label');
  }

  function clearFieldError(input) {
    const wrap = getFieldWrapper(input);
    if (!wrap) return;

    wrap.classList.remove('field-error');
    input.classList.remove('error');

    const msgEl = wrap.querySelector('.ewc-error-text');
    if (msgEl) msgEl.remove();
  }

  function showFieldError(input, text) {
    const wrap = getFieldWrapper(input);
    if (!wrap) return;
    if (wrap.classList.contains('field-error')) return;

    wrap.classList.add('field-error');
    input.classList.add('error');

    const msgEl = document.createElement('div');
    msgEl.className = 'ewc-error-text';
    msgEl.textContent = text || '*Obavezna ispuna polja';
    wrap.appendChild(msgEl);
  }

  function validateField(input) {
    if (!input.hasAttribute('required')) return true;

    const value = (input.value || '').trim();

    if (!value) {
      showFieldError(input);
      return false;
    }

    // additional email validation
    if (input.type === 'email') {
      const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!re.test(value)) {
        showFieldError(input, 'Neispravan email');
        return false;
      }
    }

    clearFieldError(input);
    return true;
  }

  // Validate all required fields + scroll to first invalid
  function validateForm() {
    let ok = true;
    let firstInvalid = null;

    requiredInputs.forEach((input) => {
      if (!validateField(input)) {
        ok = false;
        if (!firstInvalid) firstInvalid = input;
      }
    });

    if (!ok && firstInvalid) {
      const wrap = getFieldWrapper(firstInvalid) || firstInvalid;
      wrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    return ok;
  }

  // Live cleanup / show errors while typing & on blur
  requiredInputs.forEach((input) => {
    input.addEventListener('input', () => {
      if ((input.value || '').trim() !== '') {
        clearFieldError(input);
      }
    });

    input.addEventListener('blur', () => {
      const val = (input.value || '').trim();

      if (val === '') {
        showFieldError(input);
      } else {
        clearFieldError(input);
      }
    });
  });

  /* =========================================
     DRAG & DROP UPLOAD LOGIC
     ========================================= */

  function handleFiles(files) {
    const f = files && files[0];
    if (!f) return;

    // reset global message
    setMessage('', true);

    if (!allowed.includes(f.type)) {
      setUploadState('error');
      setMessage('Nedozvoljen format datoteke.', false);
      return;
    }

    if (f.size > maxSize) {
      setUploadState('error');
      if (dropErrorText) {
        dropErrorText.textContent = '* Datoteka je prevelika (maks. 5 MB)';
      }
      setMessage('Datoteka je prevelika (maks. 5 MB).', false);
      return;
    }

    // all good → set file into real input
    const dt = new DataTransfer();
    dt.items.add(f);
    fileInput.files = dt.files;

    setUploadState('ok', f.name);
    setMessage('Datoteka spremna: ' + f.name, true);
  }

  // dragDepth: how many dragenter events are active (for nested events)
  let dragDepth = 0;
  let dragPrevState = null;

  if (drop && fileInput) {
    drop.addEventListener('click', () => fileInput.click());

    drop.addEventListener('dragenter', (e) => {
      e.preventDefault();

      // store previous state only on first dragenter
      if (dragDepth === 0) {
        dragPrevState = {
          classes: drop.className,
          label: uploadLabel ? uploadLabel.textContent : '',
          dropErr: dropErrorText ? dropErrorText.textContent : '',
          globalMsg: msg ? msg.textContent : ''
        };

        // reset upload state + global message while hovering
        setUploadState();
        setMessage('', true);
      }

      dragDepth++;
      drop.classList.add('hover');

      if (formCard) formCard.classList.add('drag-hover');
      const wrap = document.querySelector('.ewc-wrap');
      if (wrap) wrap.classList.add('drag-hover');
    });

    drop.addEventListener('dragover', (e) => {
      e.preventDefault();
    });

    drop.addEventListener('dragleave', (e) => {
      e.preventDefault();
      dragDepth = Math.max(0, dragDepth - 1);

      if (dragDepth === 0) {
        drop.classList.remove('hover');

        if (formCard) formCard.classList.remove('drag-hover');
        const wrap = document.querySelector('.ewc-wrap');
        if (wrap) wrap.classList.remove('drag-hover');

        // no more drag → restore previous visual state
        if (dragPrevState) {
          drop.className = dragPrevState.classes;

          if (uploadLabel) uploadLabel.textContent = dragPrevState.label;
          if (dropErrorText) dropErrorText.textContent = dragPrevState.dropErr;

          if (msg) {
            const wasOk = dragPrevState.classes.split(' ').includes('ok');
            setMessage(dragPrevState.globalMsg, wasOk);
          }

          dragPrevState = null;
        }
      }
    });

    drop.addEventListener('drop', (e) => {
      e.preventDefault();
      dragDepth = 0;

      drop.classList.remove('hover');

      if (formCard) formCard.classList.remove('drag-hover');
      const wrap = document.querySelector('.ewc-wrap');
      if (wrap) wrap.classList.remove('drag-hover');

      // dropping → we don't restore old state, we handle new file
      dragPrevState = null;

      handleFiles(e.dataTransfer.files);
    });

    fileInput.addEventListener('change', (e) => {
      handleFiles(e.target.files);
    });
  }

  /* =========================================
     RECAPTCHA V3 HELPER
     ========================================= */

  async function getRecaptchaToken() {
    if (!siteKey || !window.grecaptcha) return '';

    return new Promise((resolve) => {
      grecaptcha.ready(function () {
        grecaptcha
          .execute(siteKey, { action: 'submit' })
          .then(resolve)
          .catch(() => resolve(''));
      });
    });
  }

  /* =========================================
     SUCCESS / ERROR FULL-STATE RENDER
     ========================================= */

  function renderState(type) {
    const isOk = type === 'success';
    const baseUrl = (window.EWC && EWC.baseUrl) || '';

    const iconUrl = isOk
      ? `${baseUrl}public/images/icon-success-1.png`
      : `${baseUrl}public/images/icon-success.png`;

    const html = isOk
      ? `
        <div class="ewc-state ok">
          <div class="ewc-wrapper">
            <img class="ewc-state-img" src="${iconUrl}" alt="Uspješna prijava" />
            <div class="ewc-content">
              <h1>Uspješna prijava</h1>
              <p>Dok čekaš mail potvrde, vrati se i pročitaj zadnji korak na putu do nagrade.</p>
              <button type="button" class="ewc-btn" id="ewc-new">OK</button>
            </div>
          </div>
        </div>`
      : `
        <div class="ewc-state err">
          <div class="ewc-wrapper">
            <img class="ewc-state-img" src="${iconUrl}" alt="Neuspješna prijava" />
            <div class="ewc-content">
              <h1>Neuspješna prijava</h1>
              <p>Došlo je do greške u komunikaciji. Provjeri svoju internetsku vezu i pokušaj ponovo.</p>
              <button type="button" class="ewc-btn" id="ewc-back">Pokušaj ponovo</button>
            </div>
          </div>
        </div>`;

    form.innerHTML = html;

    const card = document.querySelector('.ewc-card');
    if (card) card.classList.add('no-divider');

    const btn = $('#ewc-new') || $('#ewc-back');

    if (btn) {
      btn.addEventListener('click', () => window.location.reload());
    }
  }

  /* =========================================
     COUNTRY SELECT + FLAG BACKGROUND
     ========================================= */

  if (countrySelect) {
    const applyFlag = () => {
      const opt = countrySelect.options[countrySelect.selectedIndex];
      const flagUrl = opt && opt.dataset.flag;

      if (flagUrl) {
        countrySelect.style.backgroundImage = `url(${flagUrl})`;
      } else {
        countrySelect.style.backgroundImage = 'none';
      }
    };

    countrySelect.addEventListener('change', applyFlag);
    applyFlag();
  }

  /* =========================================
     SUBMIT HANDLER (AJAX + ERROR HANDLING)
     ========================================= */

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    // front-end validation before AJAX
    if (!validateForm()) {
      setMessage('Molimo ispuni obavezna polja.', false);
      return;
    }

    setMessage('Slanje...', true);

    // lock submit button (optional UX improvement)
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.classList.add('is-loading');
    }

    const fd = new FormData(form);

    // reCAPTCHA token
    const rcField = document.getElementById('ewc-rc');

    if (rcField && siteKey && window.grecaptcha) {
      const token = await getRecaptchaToken();
      fd.set('recaptcha_token', token);
    }

    try {
      const ajaxUrl =
        (window.EWC && EWC.ajax) ||
        form.getAttribute('action') ||
        '';

      if (!ajaxUrl) {
        setMessage('Ajax URL nije definisan.', false);
        return;
      }

      const res = await fetch(ajaxUrl, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
      });

      const data = await res.json().catch(() => ({}));

      // backend validation / error response
      if (!data || data.ok === false) {
        if (data && data.errors) {
          Object.entries(data.errors).forEach(([name, message]) => {
            const input = form.querySelector(`[name="${name}"]`);

            if (name === 'file') {
              setUploadState('error');
              if (dropErrorText) {
                dropErrorText.textContent = message || '* Format nije podržan';
              }
            }

            if (input) showFieldError(input, message);
          });

          setMessage('Molimo ispravi označena polja.', false);
        } else {
          setMessage(data.message || 'Došlo je do greške. Pokušaj ponovo.', false);
        }

        return;
      }

      // everything OK → show success screen
      renderState('success');
    } catch (err) {
      console.error(err);
      renderState('error');
    } finally {
      // re-enable submit if form is still present (no success state render)
      if (submitBtn && form.contains(submitBtn)) {
        submitBtn.disabled = false;
        submitBtn.classList.remove('is-loading');
      }
    }
  });
})();
