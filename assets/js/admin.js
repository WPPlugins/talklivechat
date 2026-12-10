(function () {
  'use strict';

  var cfg = window.talklivechatAdmin || {};
  var i18n = cfg.i18n || {};

  var keyInput    = document.getElementById('tlcSiteKey');
  var appUrlInput = document.getElementById('tlcAppUrl');
  var colorPicker = document.getElementById('tlcColorPicker');
  var colorText   = document.getElementById('tlcPrimaryColor');
  var modeSelect  = document.getElementById('tlcDisplayMode');
  var pageIdsWrap = document.getElementById('tlcPageIdsWrap');
  var verifyBtn   = document.getElementById('tlcVerifyBtn');
  var feedbackEl  = document.getElementById('tlcVerifyFeedback');
  var connNameEl  = document.getElementById('tlcConnectedName');
  var connDomEl   = document.getElementById('tlcConnectedDomain');

  function showFeedback(message, isSuccess) {
    if (!feedbackEl) return;
    feedbackEl.textContent = message;
    feedbackEl.className = 'tlc-wp-feedback ' + (isSuccess ? 'is-ok' : 'is-err');
    feedbackEl.style.display = 'block';
  }

  // Sync color picker <-> hex input
  if (colorPicker && colorText) {
    colorPicker.addEventListener('input', function () {
      colorText.value = colorPicker.value.toUpperCase();
    });
    colorText.addEventListener('input', function () {
      if (/^#[0-9a-fA-F]{6}$/.test(colorText.value.trim())) {
        colorPicker.value = colorText.value.trim();
      }
    });
  }

  // Toggle Page IDs visibility based on Display Mode
  if (modeSelect && pageIdsWrap) {
    modeSelect.addEventListener('change', function () {
      var show = modeSelect.value === 'exclude_ids' || modeSelect.value === 'include_ids';
      pageIdsWrap.style.display = show ? 'block' : 'none';
    });
  }

  // Smart paste: if user pastes full <script ... data-site="mlc_..."> snippet, extract key & color automatically
  if (keyInput) {
    keyInput.addEventListener('input', function () {
      var val = keyInput.value;
      var siteMatch = val.match(/data-site\s*=\s*["']([a-zA-Z0-9_-]{6,80})["']/i);
      if (siteMatch && siteMatch[1]) {
        keyInput.value = siteMatch[1];
        var colorMatch = val.match(/data-color\s*=\s*["'](#[0-9a-fA-F]{6})["']/i);
        if (colorMatch && colorMatch[1] && colorText && colorPicker) {
          colorText.value = colorMatch[1];
          colorPicker.value = colorMatch[1];
        }
        showFeedback(i18n.extracted || 'Site Key extracted from embed snippet!', true);
      }
    });
  }

  // Live AJAX verification against TalkLiveChat's /api/widget_config.php
  if (verifyBtn && keyInput) {
    verifyBtn.addEventListener('click', function () {
      var siteKey = keyInput.value.trim();
      if (!siteKey) {
        showFeedback(i18n.missingKey || 'Please enter your TalkLiveChat Site Key first.', false);
        keyInput.focus();
        return;
      }

      verifyBtn.disabled = true;
      verifyBtn.textContent = i18n.verifying || 'Verifying...';

      var fd = new FormData();
      fd.append('action', 'talklivechat_verify_key');
      fd.append('nonce', cfg.nonce || '');
      fd.append('site_key', siteKey);
      fd.append('app_url', appUrlInput ? appUrlInput.value.trim() : '');

      fetch(cfg.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: fd
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (data && data.success && data.data) {
            keyInput.value = data.data.site_key || siteKey;
            if (data.data.color && colorText && colorPicker && /^#[0-9a-fA-F]{6}$/.test(data.data.color)) {
              colorText.value = data.data.color;
              colorPicker.value = data.data.color;
            }
            if (connNameEl) connNameEl.value = data.data.name || '';
            if (connDomEl)  connDomEl.value  = data.data.domain || '';
            showFeedback(data.data.message || 'Connected!', true);
          } else {
            var errMsg = (data && data.data && data.data.message) ? data.data.message : (i18n.netError || 'Verification failed.');
            showFeedback(errMsg, false);
          }
        })
        .catch(function () {
          showFeedback(i18n.netError || 'Network error while verifying Site Key.', false);
        })
        .finally(function () {
          verifyBtn.disabled = false;
          verifyBtn.textContent = i18n.verifyBtn || 'Verify Site Key';
        });
    });
  }
})();
