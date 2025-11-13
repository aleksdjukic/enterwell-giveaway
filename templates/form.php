<?php if (!defined('ABSPATH')) exit; ?>

<div class="ewc-wrap">
  <h1 class="ewc-title">Prijava na Enterwell nagradnu igru!</h1>
  <p class="ewc-subtitle">
    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.
  </p>

  <div class="ewc-sticker">
    <img src="<?php echo esc_url( EWC_URL . 'public/images/image-sticker.png' ); ?>" alt="I love Enterwell">
  </div>

<form id="ewc-form" class="ewc-card" enctype="multipart/form-data" novalidate>
    <div class="ewc-grid">
      <div class="ewc-left">
        <div class="ewc-drop-wrap">
          <div class="ewc-drop" id="ewc-drop" tabindex="0" aria-label="Otpremi datoteku">
            <input type="file" id="ewc-file" name="file" class="ewc-file" aria-hidden="true" />
            <div class="ewc-drop-inner">
              <div class="ewc-drop-center">
                <div class="ewc-cloud" aria-hidden="true"></div>
                <p class="ewc-upload-label" aria-live="polite"></p>
                <p class="ewc-drop-text">Povuci i ispusti datoteku kako bi započeo prijenos</p>
                <p class="ewc-drop-link">ili <span>pretraži računalo.</span></p>
              </div>
              <small>PODRŽANI FORMATI <br>pdf, png, jpg</small>
            </div>

          </div>
          <div class="ewc-drop-error-text" aria-live="polite"></div>
        </div>

        <label class="field field--receipt">
          <input type="text" name="receipt" placeholder="Broj računa*" required />
        </label>
      </div>

      <div class="ewc-right">
        <label class="field field--floating"><span>Ime*</span><input type="text" name="first_name" required></label>
        <label class="field field--floating"><span>Prezime*</span><input type="text" name="last_name" required><div class="ewc-required-hint">*Obavezno</div></label>
        <label class="field"><input type="text" name="address" placeholder="Adresa*" required/></label>
        <label class="field"><input type="text" name="street_no" placeholder="Kućni broj*" required/></label>
        <label class="field field--floating"><input type="text" name="city" placeholder="Mjesto*" required></label>
        <label class="field"><input type="text" name="zip" placeholder="Poštanski broj*" required/></label>
        <label class="field field--floating">
          <span>Država*</span>
          <div class="ewc-select">
            <select name="country" id="ewc-country" required>
              <option value="hr" data-flag="<?php echo esc_url( EWC_URL . 'public/images/flag-HR.svg' ); ?>">Hrvatska</option>
              <option value="si" data-flag="<?php echo esc_url( EWC_URL . 'public/images/flag-HR.svg' ); ?>">Slovenija</option>
              <option value="ba" data-flag="<?php echo esc_url( EWC_URL . 'public/images/flag-HR.svg' ); ?>">Bosna i Hercegovina</option>
              <option value="rs" data-flag="<?php echo esc_url( EWC_URL . 'public/images/flag-HR.svg' ); ?>">Srbija</option>
              <option value="me" data-flag="<?php echo esc_url( EWC_URL . 'public/images/flag-HR.svg' ); ?>">Crna Gora</option>
            </select>
          </div>
        </label>
        <label class="field"><input type="tel" name="phone" placeholder="Kontakt telefon*" required /></label>
        <label class="field"><input type="email" name="email" placeholder="E-mail*" required /></label>
      </div>

    </div>

    <input type="hidden" name="action" value="ewc_submit" />
    <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('ewc_submit')); ?>" />
    <input type="hidden" name="recaptcha_token" id="ewc-rc" />

    <button type="submit" class="ewc-btn">Pošalji</button>
  </form>
</div>
