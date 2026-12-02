(() => {
  const toggle = document.querySelector('[data-menu-toggle]');
  const nav = document.querySelector('[data-main-nav]');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(open));
    });
  }

  document.querySelectorAll('[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm || 'Confirmar esta ação?')) event.preventDefault();
    });
  });

  const search = document.querySelector('[data-service-search]');
  const cards = [...document.querySelectorAll('[data-service-card]')];
  if (search && cards.length) {
    const count = document.querySelector('[data-service-count]');
    const empty = document.querySelector('[data-service-empty]');
    const normalize = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    search.addEventListener('input', () => {
      const term = normalize(search.value);
      let visible = 0;
      cards.forEach((card) => {
        const matches = normalize(card.dataset.serviceName || '').includes(term);
        card.hidden = !matches;
        if (matches) visible += 1;
      });
      if (count) count.textContent = `${visible} ${visible === 1 ? 'categoria disponível' : 'categorias disponíveis'}`;
      if (empty) empty.hidden = visible !== 0;
    });
    const requestedSearch = new URLSearchParams(window.location.search).get('pesquisa');
    if (requestedSearch) {
      search.value = requestedSearch;
      search.dispatchEvent(new Event('input'));
    }
  }

  const revealTargets = document.querySelectorAll([
    'main > section:not(.market-hero)',
    'main .section-head',
    'main .showcase-category-card',
    'main .journey-visual',
    'main .journey-copy',
    'main .journey-steps li',
    'main .service-card',
    'main .category-card',
    'main .provider-card',
    'main .dashboard-head',
    'main .stat-card',
    'main .panel-card',
    'main .form-card',
    'main .empty-state',
    'main .reference-box',
  ].join(','));
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  if (revealTargets.length && 'IntersectionObserver' in window && !reducedMotion.matches) {
    document.documentElement.classList.add('has-scroll-reveal');
    const revealObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.01, rootMargin: '0px 0px -48px 0px' });

    revealTargets.forEach((target) => {
      target.classList.add('scroll-reveal');
      revealObserver.observe(target);
    });

    document.addEventListener('focusin', (event) => {
      if (!(event.target instanceof Element)) return;
      const target = event.target.closest('.scroll-reveal');
      if (!target) return;
      target.classList.add('is-visible');
      revealObserver.unobserve(target);
    });
  }

  const form = document.querySelector('[data-multistep-form]');
  if (!form) return;

  const steps = [...form.querySelectorAll('[data-form-step]')];
  const progress = form.querySelector('[data-step-progress]');
  const meter = form.querySelector('[data-step-meter]');
  const label = form.querySelector('[data-step-label]');
  const indicators = [...form.querySelectorAll('[data-step-indicator]')];
  const controls = form.querySelector('[data-step-controls]');
  const back = form.querySelector('[data-step-back]');
  const next = form.querySelector('[data-step-next]');
  const submit = form.querySelector('button[type="submit"]');
  if (!steps.length || !progress || !controls || !back || !next || !submit) return;

  let activeStep = 0;
  form.classList.add('has-multistep');
  progress.hidden = false;
  controls.hidden = false;

  const showStep = (index, focus = true) => {
    activeStep = Math.max(0, Math.min(index, steps.length - 1));
    steps.forEach((step, stepIndex) => { step.hidden = stepIndex !== activeStep; });
    indicators.forEach((item, stepIndex) => {
      item.classList.toggle('is-current', stepIndex === activeStep);
      item.classList.toggle('is-complete', stepIndex < activeStep);
      if (stepIndex === activeStep) item.setAttribute('aria-current', 'step');
      else item.removeAttribute('aria-current');
    });
    meter.value = activeStep + 1;
    label.textContent = `Etapa ${activeStep + 1} de ${steps.length}`;
    back.hidden = activeStep === 0;
    next.hidden = activeStep === steps.length - 1;
    submit.hidden = activeStep !== steps.length - 1;
    if (focus) steps[activeStep].querySelector('.step-title')?.focus({ preventScroll: true });
  };

  const currentStepIsValid = () => {
    const inputs = [...steps[activeStep].querySelectorAll('input, select, textarea')];
    const invalid = inputs.find((input) => !input.checkValidity());
    if (!invalid) return true;
    invalid.reportValidity();
    invalid.focus();
    return false;
  };

  next.addEventListener('click', () => {
    if (currentStepIsValid()) showStep(activeStep + 1);
  });
  back.addEventListener('click', () => showStep(activeStep - 1));
  form.addEventListener('submit', (event) => {
    const invalid = [...form.querySelectorAll('input, select, textarea')].find((input) => !input.checkValidity());
    if (!invalid) return;
    event.preventDefault();
    const stepIndex = steps.findIndex((step) => step.contains(invalid));
    showStep(stepIndex < 0 ? activeStep : stepIndex);
    invalid.reportValidity();
    invalid.focus();
  });
  showStep(0, false);
})();
