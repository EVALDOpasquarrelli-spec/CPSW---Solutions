(() => {
  const picker = document.querySelector('[data-category-picker]');
  if (!picker) return;
  const boxes = [...picker.querySelectorAll('input[type="checkbox"]')];
  const summary = picker.querySelector('[data-category-summary]');
  const review = document.querySelector('[data-category-review]');
  if (!boxes.length) return;

  const labelOf = (box) => box.dataset.name || box.value;

  const validate = () => {
    // A primeira caixa carrega a mensagem; o formulário por etapas (app.js) usa checkValidity().
    boxes[0].setCustomValidity(boxes.some((b) => b.checked) ? '' : 'Selecione pelo menos uma categoria de serviço.');
  };

  const render = () => {
    const chosen = boxes.filter((b) => b.checked);
    if (summary) {
      summary.replaceChildren();
      const label = document.createElement('span');
      label.className = 'summary-label';
      label.textContent = chosen.length ? `Selecionadas (${chosen.length}):` : 'Ainda não escolheu nenhuma categoria.';
      summary.append(label);
      chosen.forEach((box) => {
        const chip = document.createElement('span');
        chip.className = 'category-chip';
        chip.append(document.createTextNode(labelOf(box)));
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.setAttribute('aria-label', `Remover ${labelOf(box)}`);
        remove.textContent = '×';
        remove.addEventListener('click', () => { box.checked = false; box.dispatchEvent(new Event('change', { bubbles: true })); box.focus({ preventScroll: true }); });
        chip.append(remove);
        summary.append(chip);
      });
    }
    if (review) review.textContent = chosen.length ? chosen.map(labelOf).join(' · ') : 'Nenhuma categoria selecionada';
    validate();
  };

  boxes.forEach((box) => box.addEventListener('change', render));
  render();
})();
