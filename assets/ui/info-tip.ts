export function initInfoTips(): void {
  const triggers = Array.from(document.querySelectorAll<HTMLButtonElement>('[data-info-tip-trigger]'));
  if (triggers.length === 0) {
    return;
  }

  const closeAll = (exceptTrigger?: HTMLButtonElement): void => {
    for (const trigger of triggers) {
      if (trigger === exceptTrigger) {
        continue;
      }
      const popoverId = trigger.getAttribute('aria-controls');
      const popover = popoverId ? document.getElementById(popoverId) : null;
      trigger.setAttribute('aria-expanded', 'false');
      if (popover) {
        popover.hidden = true;
      }
    }
  };

  for (const trigger of triggers) {
    const popoverId = trigger.getAttribute('aria-controls');
    const popover = popoverId ? document.getElementById(popoverId) : null;
    if (!popover) {
      continue;
    }

    trigger.addEventListener('click', (event: MouseEvent) => {
      event.stopPropagation();
      const willOpen = popover.hidden;
      closeAll(trigger);
      popover.hidden = !willOpen;
      trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
  }

  document.addEventListener('click', () => {
    closeAll();
  });

  document.addEventListener('keydown', (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
      closeAll();
    }
  });
}
