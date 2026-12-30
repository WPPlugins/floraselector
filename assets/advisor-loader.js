/* FloraSelector 2.1.11: shared page shell, private per-visit hydration. */
(function () {
  'use strict';
  let ready = false, loading = false, shell = null;
  const callbacks = [];
  const messages = {
    en: ['FloraSelector could not be loaded.', 'Retry'],
    nl: ['FloraSelector kon niet worden geladen.', 'Opnieuw proberen'],
    de: ['FloraSelector konnte nicht geladen werden.', 'Erneut versuchen'],
    fr: ['Impossible de charger FloraSelector.', 'Réessayer'],
    sv: ['FloraSelector kunde inte laddas.', 'Försök igen'],
    nb: ['FloraSelector kunne ikke lastes.', 'Prøv igjen'],
    da: ['FloraSelector kunne ikke indlæses.', 'Prøv igen'],
    es: ['No se pudo cargar FloraSelector.', 'Reintentar'],
    fi: ['FloraSelectoria ei voitu ladata.', 'Yritä uudelleen'],
    pt: ['Não foi possível carregar o FloraSelector.', 'Tentar novamente'],
    it: ['Impossibile caricare FloraSelector.', 'Riprova']
  };
  function invoke(fn) {
    try { fn(); } catch (error) { console.error('FloraSelector: initialization failed', error); }
  }
  window.tbpaOnAdvisorReady = function (fn) {
    if (ready) Promise.resolve().then(function () { invoke(fn); });
    else callbacks.push(fn);
  };
  async function request(action) {
    const url = new URL(shell.dataset.ajaxUrl, window.location.href);
    if (url.origin !== window.location.origin) throw new Error('FloraSelector AJAX must be same-origin');
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    const timeout = controller ? setTimeout(function () { controller.abort(); }, 30000) : null;
    try {
      const response = await fetch(url.href, {
        method: 'POST', credentials: 'same-origin', mode: 'same-origin', cache: 'no-store', redirect: 'error',
        headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'Accept': 'application/json', 'X-FloraSelector-Request': '1'},
        body: new URLSearchParams({action: action, tbpa_page_language: shell.dataset.pageLanguage || 'en'}),
        ...(controller ? {signal: controller.signal} : {})
      });
      if (!response.ok) throw new Error('FloraSelector HTTP ' + response.status);
      const result = await response.json();
      if (!result || result.success !== true || !result.data) throw new Error('Invalid FloraSelector response');
      return result.data;
    } finally { if (timeout !== null) clearTimeout(timeout); }
  }
  window.tbpaLoadAdvisorCatalogue = async function () {
    const d = await request('tbpa_advisor_catalogue');
    if (!window.TBPA_DATA || d.language !== window.TBPA_DATA.language || d.licensePlan !== window.TBPA_DATA.licensePlan)
      throw new Error('FloraSelector configuration changed; reload the page.');
    if (!Array.isArray(d.plants) || !d.plants.some(p => p && typeof p === 'object' && p.name))
      throw new Error('Empty or invalid FloraSelector catalogue');
    window.TBPA_DATA.approvedImages = d.approvedImages || {};
    return d.plants;
  };
  function failed(error) {
    console.error('FloraSelector: advisor loading failed', error);
    let lang = shell.dataset.pageLanguage || 'en';
    const match = document.cookie.match(/(?:^|;\s*)tbpa_frontend_lang=([^;]+)/);
    if (match) { try { lang = decodeURIComponent(match[1]); } catch (_) {} }
    const t = messages[lang] || messages.en;
    const status = document.createElement('p');
    status.setAttribute('role', 'alert');
    status.textContent = t[0];
    const retry = document.createElement('button');
    retry.type = 'button'; retry.textContent = t[1];
    retry.addEventListener('click', start);
    shell.replaceChildren(status, retry);
    shell.setAttribute('aria-busy', 'false');
  }
  async function start() {
    if (loading || ready || !shell) return;
    loading = true;
    shell.setAttribute('aria-busy', 'true');
    const status = document.createElement('p');
    status.className = 'tbpa-advisor-loading';
    status.setAttribute('role', 'status');
    status.textContent = 'FloraSelector…';
    shell.replaceChildren(status);
    try {
      const d = await request('tbpa_advisor_bootstrap');
      if (typeof d.html !== 'string' || !d.config || typeof d.config !== 'object' || !d.config.language || !d.config.licensePlan)
        throw new Error('Incomplete FloraSelector advisor');
      const template = document.createElement('template');
      template.innerHTML = d.html;
      if (!template.content.querySelector('[data-tbpa]')) throw new Error('Invalid FloraSelector advisor markup');
      window.TBPA_DATA = d.config;
      window.TBPA_DATA.pageLanguage = shell.dataset.pageLanguage || 'en';
      shell.replaceChildren(template.content);
      shell.setAttribute('aria-busy', 'false');
      ready = true;
      callbacks.splice(0).forEach(invoke);
      const app = shell.querySelector('[data-tbpa]');
      if (app) app.dispatchEvent(new CustomEvent('tbpa:advisor-ready', {bubbles:true}));
    } catch (error) { failed(error); }
    finally { loading = false; }
  }
  function findShell() {
    // The existing engine is a single-instance advisor. Do not fetch or
    // initialize multiple copies in reusable blocks/templates.
    const shells = document.querySelectorAll('[data-tbpa-shell]');
    shell = shells[0] || null;
    if (!shell) return;
    for (let i=1;i<shells.length;i++) {
      shells[i].hidden = true;
      shells[i].setAttribute('aria-busy','false');
    }
    start();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', findShell, {once:true});
  else findShell();
})();
