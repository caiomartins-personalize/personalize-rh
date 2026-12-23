document.addEventListener('click', (event) => {
  const button = event.target.closest('[data-add-line]');
  if (!button) return;

  const table = document.querySelector(button.dataset.addLine);
  const template = document.querySelector('#line-template');
  if (!table || !template) return;

  const clone = template.content.cloneNode(true);
  table.querySelector('tbody').appendChild(clone);
});

document.addEventListener('click', (event) => {
  const button = event.target.closest('[data-abono-toggle]');
  if (!button) return;
  document.querySelector(`[data-abono-row="${button.dataset.abonoToggle}"]`)?.classList.toggle('hidden');
});

function fillEpiRow(select) {
  const option = select.options[select.selectedIndex];
  const row = select.closest('tr');
  if (!row || !option || !option.value) return;
  row.querySelector('[name="item_name[]"]').value = option.dataset.name || '';
  row.querySelector('[name="ca[]"]').value = option.dataset.ca || '';
  row.querySelector('[name="validity_months[]"]').value = option.dataset.validity || '';
  row.querySelector('[name="size_option[]"]').value = option.dataset.size || '';
  const indefinite = row.querySelector('[name="indefinite_validity[]"]');
  if (indefinite) indefinite.checked = !option.dataset.validity;
}

function reindexEpiRows() {
  document.querySelectorAll('.epi-lines tbody tr').forEach((row, index) => {
    const checkbox = row.querySelector('[data-indefinite-validity]');
    if (checkbox) checkbox.value = String(index);
  });
}

document.addEventListener('click', (event) => {
  const add = event.target.closest('[data-add-epi]');
  if (!add) return;
  const table = document.querySelector('.epi-lines');
  const template = document.querySelector('#epi-line-template');
  if (!table || !template) return;
  table.querySelector('tbody').appendChild(template.content.cloneNode(true));
  reindexEpiRows();
});

document.addEventListener('change', (event) => {
  const select = event.target.closest('[data-epi-select]');
  if (select) fillEpiRow(select);
});

document.addEventListener('click', (event) => {
  if (event.target.closest('[data-remove-row]')) {
    setTimeout(reindexEpiRows, 0);
  }
});

reindexEpiRows();

document.addEventListener('click', (event) => {
  const button = event.target.closest('[data-remove-row]');
  if (button) {
    button.closest('tr')?.remove();
  }
});

const mobileMenuButton = document.querySelector('[data-mobile-menu-open]');
if (mobileMenuButton) {
  const menu = document.getElementById(mobileMenuButton.getAttribute('aria-controls'));
  const closeButton = menu.querySelector('[data-mobile-menu-close]');
  const backdrop = document.querySelector('[data-menu-backdrop]');
  const shell = document.querySelector('.app-shell');
  const mobile = window.matchMedia('(max-width: 900px)');
  const setMenu = (open, restoreFocus = true) => {
    document.body.classList.toggle('mobile-menu-open', open);
    mobileMenuButton.setAttribute('aria-expanded', String(open));
    backdrop.hidden = !open;
    shell.inert = open;
    if (open) closeButton.focus();
    else if (restoreFocus && mobile.matches) mobileMenuButton.focus();
  };
  mobileMenuButton.addEventListener('click', () => setMenu(true));
  closeButton.addEventListener('click', () => setMenu(false));
  backdrop.addEventListener('click', () => setMenu(false));
  mobile.addEventListener('change', () => setMenu(false, false));
  menu.addEventListener('click', (event) => {
    if (mobile.matches && event.target.closest('a[href]')) setMenu(false, false);
  });
  document.addEventListener('keydown', (event) => {
    if (mobileMenuButton.getAttribute('aria-expanded') !== 'true') return;
    if (event.key === 'Escape') setMenu(false);
    if (event.key === 'Tab') {
      const targets = [...menu.querySelectorAll('button, summary, a[href]')].filter((element) => element.getClientRects().length);
      const first = targets[0];
      const last = targets[targets.length - 1];
      if ((event.shiftKey && document.activeElement === first) || (!event.shiftKey && document.activeElement === last)) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
      }
    }
  });
}

document.querySelectorAll('[data-nav-section]').forEach((section) => {
  const key = `sidebar-section-${section.dataset.navSection}`;
  const saved = localStorage.getItem(key);
  const hasActiveLink = Boolean(section.querySelector('a.active'));

  if (saved === 'open') {
    section.open = true;
  }
  if (saved === 'closed' && !hasActiveLink) {
    section.open = false;
  }

  section.addEventListener('toggle', () => {
    localStorage.setItem(key, section.open ? 'open' : 'closed');
  });
});

function openPointEdit(key) {
  document.querySelector(`[data-point-view="${key}"]`)?.classList.add('hidden');
  document.querySelector(`[data-point-form="${key}"]`)?.classList.remove('hidden');
  document.querySelector(`[data-edit-day="${key}"]`)?.classList.add('hidden');
  document.querySelector(`[data-save-day="${key}"]`)?.classList.remove('hidden');
  document.querySelector(`[data-cancel-day="${key}"]`)?.classList.remove('hidden');
}

function cancelPointEdit(key) {
  document.querySelector(`[data-point-view="${key}"]`)?.classList.remove('hidden');
  document.querySelector(`[data-point-form="${key}"]`)?.classList.add('hidden');
  document.querySelector(`[data-edit-day="${key}"]`)?.classList.remove('hidden');
  document.querySelector(`[data-save-day="${key}"]`)?.classList.add('hidden');
  document.querySelector(`[data-cancel-day="${key}"]`)?.classList.add('hidden');
}

document.addEventListener('click', (event) => {
  const edit = event.target.closest('[data-edit-day]');
  if (edit) {
    openPointEdit(edit.dataset.editDay);
  }

  const cancel = event.target.closest('[data-cancel-day]');
  if (cancel) {
    cancelPointEdit(cancel.dataset.cancelDay);
  }
});

document.addEventListener('click', (event) => {
  const add = event.target.closest('[data-add-time]');
  if (add) {
    const list = add.closest('form')?.querySelector('[data-time-list]');
    if (!list) return;
    const row = document.createElement('div');
    row.className = 'time-input-row';
    row.innerHTML = '<input type="time" name="times[]"><button class="icon-button danger-soft" type="button" data-remove-time title="Remover batida">\u00d7</button>';
    list.appendChild(row);
  }

  const remove = event.target.closest('[data-remove-time]');
  if (remove) {
    const list = remove.closest('[data-time-list]');
    const rows = list?.querySelectorAll('.time-input-row') ?? [];
    if (rows.length <= 1) {
      const input = remove.closest('.time-input-row')?.querySelector('input');
      if (input) input.value = '';
      return;
    }
    remove.closest('.time-input-row')?.remove();
  }
});

function normalizeText(value) {
  return String(value || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '');
}

function toIsoDate(date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function parseIsoDate(value) {
  if (!value) return null;
  const parts = String(value).split('-').map(Number);
  if (parts.length !== 3 || parts.some(Number.isNaN)) return null;
  return new Date(parts[0], parts[1] - 1, parts[2]);
}

function formatDateBr(value) {
  const date = value instanceof Date ? value : parseIsoDate(value);
  return date
    ? new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(date)
    : '--/--/----';
}

function startOfMonth(date) {
  return new Date(date.getFullYear(), date.getMonth(), 1);
}

function endOfMonth(date) {
  return new Date(date.getFullYear(), date.getMonth() + 1, 0);
}

function addMonths(date, amount) {
  return new Date(date.getFullYear(), date.getMonth() + amount, 1);
}

function sameMonth(dateA, dateB) {
  return dateA.getFullYear() === dateB.getFullYear() && dateA.getMonth() === dateB.getMonth();
}

function startOfWeek(date) {
  const copy = new Date(date);
  copy.setDate(copy.getDate() - copy.getDay());
  copy.setHours(0, 0, 0, 0);
  return copy;
}

function endOfWeek(date) {
  const copy = startOfWeek(date);
  copy.setDate(copy.getDate() + 6);
  return copy;
}

document.querySelectorAll('[data-combobox]').forEach((combobox) => {
  const input = combobox.querySelector('[data-combobox-input]');
  const valueField = combobox.querySelector('[data-combobox-value]');
  const list = combobox.querySelector('[data-combobox-list]');
  const options = Array.from(combobox.querySelectorAll('[data-combobox-option]'));
  if (!input || !valueField || !list || !options.length) return;

  function closeList() {
    list.classList.add('hidden');
  }

  function openList() {
    list.classList.remove('hidden');
  }

  function selectOption(option) {
    valueField.value = option.dataset.value || '';
    input.value = option.dataset.label || '';
    closeList();
  }

  function filterOptions() {
    const query = normalizeText(input.value);
    let visibleCount = 0;
    options.forEach((option) => {
      const match = !query || normalizeText(option.dataset.search || '').includes(query);
      option.classList.toggle('hidden', !match);
      if (match) visibleCount += 1;
    });
    list.classList.toggle('hidden', visibleCount === 0);
  }

  input.addEventListener('focus', () => {
    openList();
    filterOptions();
  });

  input.addEventListener('input', () => {
    valueField.value = '';
    openList();
    filterOptions();
  });

  input.addEventListener('blur', () => {
    window.setTimeout(() => {
      const exact = options.find((option) => normalizeText(option.dataset.label || '') === normalizeText(input.value));
      if (exact) {
        selectOption(exact);
      } else if (!valueField.value) {
        input.value = '';
      }
      closeList();
    }, 120);
  });

  options.forEach((option) => {
    option.addEventListener('click', () => selectOption(option));
  });
});

document.querySelectorAll('[data-segmented-control]').forEach((control) => {
  const form = control.closest('form');
  const radios = Array.from(control.querySelectorAll('input[type="radio"][name="filter_mode"]'));
  if (!form || !radios.length) return;

  function syncMode() {
    const active = radios.find((radio) => radio.checked)?.value || 'competence';
    form.querySelectorAll('[data-mode-panel]').forEach((panel) => {
      panel.classList.toggle('hidden', panel.getAttribute('data-mode-panel') !== active);
    });
  }

  radios.forEach((radio) => radio.addEventListener('change', syncMode));
  syncMode();
});

document.querySelectorAll('select[data-schedule-type]').forEach((select) => {
  const form = select.closest('form');
  const twelveByThirtySix = form?.querySelector('[data-schedule-12x36]');
  const weekly = form?.querySelector('[data-schedule-weekly]');
  if (!form || !twelveByThirtySix || !weekly) return;

  function syncScheduleType() {
    const isTwelveByThirtySix = select.value === 'doze_por_trinta_e_seis';
    twelveByThirtySix.classList.toggle('hidden', !isTwelveByThirtySix);
    weekly.classList.toggle('hidden', isTwelveByThirtySix);
  }

  select.addEventListener('change', syncScheduleType);
  syncScheduleType();
});

document.querySelectorAll('[data-employee-schedule]').forEach((select) => {
  const form = select.closest('form');
  const startDateField = form?.querySelector('[data-schedule-start-date]');
  if (!form || !startDateField) return;

  function syncScheduleStartDate() {
    const selected = select.options[select.selectedIndex];
    const isTwelveByThirtySix = selected?.dataset.scheduleType === 'doze_por_trinta_e_seis';
    startDateField.classList.toggle('hidden', !isTwelveByThirtySix);
    const input = startDateField.querySelector('input');
    if (input) input.required = isTwelveByThirtySix;
  }

  select.addEventListener('change', syncScheduleStartDate);
  syncScheduleStartDate();
});

document.querySelectorAll('[data-range-picker]').forEach((picker) => {
  const startField = picker.querySelector('[data-range-start]');
  const endField = picker.querySelector('[data-range-end]');
  const trigger = picker.querySelector('[data-range-trigger]');
  const label = picker.querySelector('[data-range-label]');
  const popover = picker.querySelector('[data-range-popover]');
  const startText = picker.querySelector('[data-range-start-text]');
  const endText = picker.querySelector('[data-range-end-text]');
  const startCalendar = picker.querySelector('[data-range-calendar="start"]');
  const endCalendar = picker.querySelector('[data-range-calendar="end"]');
  const startLabel = picker.querySelector('[data-range-month-label="start"]');
  const endLabel = picker.querySelector('[data-range-month-label="end"]');
  if (!startField || !endField || !trigger || !label || !popover || !startCalendar || !endCalendar || !startLabel || !endLabel) return;

  let appliedStart = parseIsoDate(startField.value) || new Date();
  let appliedEnd = parseIsoDate(endField.value) || new Date();
  let draftStart = new Date(appliedStart);
  let draftEnd = new Date(appliedEnd);
  let startViewMonth = startOfMonth(appliedStart);
  let endViewMonth = startOfMonth(appliedEnd);

  function syncViewMonths() {
    if (endViewMonth < startViewMonth) {
      endViewMonth = startOfMonth(startViewMonth);
    }
    if (startViewMonth > endViewMonth) {
      startViewMonth = startOfMonth(endViewMonth);
    }
  }

  function syncLabel() {
    label.textContent = `${formatDateBr(startField.value)} até ${formatDateBr(endField.value)}`;
  }

  function syncPreview() {
    if (startText) startText.textContent = formatDateBr(draftStart);
    if (endText) endText.textContent = formatDateBr(draftEnd);
  }

  function inRange(date) {
    return draftStart && draftEnd && date >= draftStart && date <= draftEnd;
  }

  function renderMonth(target, targetLabel, monthDate, side) {
    targetLabel.textContent = new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric' }).format(monthDate);
    target.innerHTML = '';

    const firstDay = startOfMonth(monthDate);
    const gridStart = new Date(firstDay);
    gridStart.setDate(firstDay.getDate() - firstDay.getDay());

    for (let index = 0; index < 42; index += 1) {
      const day = new Date(gridStart);
      day.setDate(gridStart.getDate() + index);
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'calendar-day';
      button.textContent = String(day.getDate());
      button.dataset.rangeDay = toIsoDate(day);
      button.dataset.rangeSide = side;

      if (day.getMonth() !== monthDate.getMonth()) {
        button.classList.add('is-muted');
      }
      if (toIsoDate(day) === toIsoDate(new Date())) {
        button.classList.add('is-today');
      }
      if (draftStart && toIsoDate(day) === toIsoDate(draftStart)) {
        button.classList.add('is-selected');
      }
      if (draftEnd && toIsoDate(day) === toIsoDate(draftEnd)) {
        button.classList.add('is-selected');
      }
      if (inRange(day)) {
        button.classList.add('is-range');
      }

      target.appendChild(button);
    }
  }

  function renderCalendars() {
    syncViewMonths();
    syncPreview();
    renderMonth(startCalendar, startLabel, startViewMonth, 'start');
    renderMonth(endCalendar, endLabel, endViewMonth, 'end');
  }

  function applyPreset(preset) {
    const today = new Date();
    if (preset === 'today') {
      draftStart = new Date(today);
      draftEnd = new Date(today);
    }
    if (preset === 'week') {
      draftStart = startOfWeek(today);
      draftEnd = endOfWeek(today);
    }
    if (preset === 'month') {
      draftStart = startOfMonth(today);
      draftEnd = endOfMonth(today);
    }
    if (preset === 'last-month') {
      const previous = addMonths(today, -1);
      draftStart = startOfMonth(previous);
      draftEnd = endOfMonth(previous);
    }
    if (preset === '30d') {
      draftEnd = new Date(today);
      draftStart = new Date(today);
      draftStart.setDate(draftStart.getDate() - 29);
    }
    startViewMonth = startOfMonth(draftStart);
    endViewMonth = startOfMonth(draftEnd);
    if (sameMonth(startViewMonth, endViewMonth) && draftStart.getTime() !== draftEnd.getTime()) {
      endViewMonth = startOfMonth(draftEnd);
    }
    renderCalendars();
  }

  function openPopover() {
    appliedStart = parseIsoDate(startField.value) || new Date();
    appliedEnd = parseIsoDate(endField.value) || appliedStart;
    draftStart = new Date(appliedStart);
    draftEnd = new Date(appliedEnd);
    startViewMonth = startOfMonth(draftStart);
    endViewMonth = startOfMonth(draftEnd);
    if (endViewMonth < startViewMonth) {
      endViewMonth = startOfMonth(startViewMonth);
    }
    renderCalendars();
    popover.classList.remove('hidden');
  }

  function closePopover() {
    popover.classList.add('hidden');
  }

  function applyRange() {
    startField.value = toIsoDate(draftStart);
    endField.value = toIsoDate(draftEnd || draftStart);
    syncLabel();
    closePopover();
  }

  trigger.addEventListener('click', (event) => {
    event.preventDefault();
    event.stopPropagation();
    if (popover.classList.contains('hidden')) {
      openPopover();
    } else {
      closePopover();
    }
  });

  popover.addEventListener('click', (event) => {
    event.stopPropagation();

    const dayButton = event.target.closest('[data-range-day]');
    if (dayButton) {
      event.preventDefault();
      const selectedDay = parseIsoDate(dayButton.dataset.rangeDay);
      const selectedSide = dayButton.dataset.rangeSide || 'start';
      if (!selectedDay) return;

      if (selectedSide === 'start') {
        draftStart = selectedDay;
        if (draftEnd < draftStart) {
          draftEnd = new Date(draftStart);
        }
      } else {
        draftEnd = selectedDay;
        if (draftEnd < draftStart) {
          draftStart = new Date(draftEnd);
        }
      }
      renderCalendars();
      return;
    }

    const startShiftButton = event.target.closest('[data-range-shift-start]');
    if (startShiftButton) {
      event.preventDefault();
      startViewMonth = addMonths(startViewMonth, Number(startShiftButton.dataset.rangeShiftStart || 0));
      renderCalendars();
      return;
    }

    const endShiftButton = event.target.closest('[data-range-shift-end]');
    if (endShiftButton) {
      event.preventDefault();
      endViewMonth = addMonths(endViewMonth, Number(endShiftButton.dataset.rangeShiftEnd || 0));
      renderCalendars();
      return;
    }

    const presetButton = event.target.closest('[data-range-preset]');
    if (presetButton) {
      event.preventDefault();
      applyPreset(presetButton.dataset.rangePreset || '');
      return;
    }

    if (event.target.closest('[data-range-close]') || event.target.closest('[data-range-cancel]')) {
      event.preventDefault();
      closePopover();
      return;
    }

    if (event.target.closest('[data-range-apply]')) {
      event.preventDefault();
      applyRange();
    }
  });

  document.addEventListener('click', (event) => {
    if (!picker.contains(event.target)) {
      closePopover();
    }
  });

  syncLabel();
});

function parseMonthValue(value) {
  const match = String(value || '').match(/^(\d{4})-(\d{2})$/);
  if (!match) return null;
  const year = Number(match[1]);
  const month = Number(match[2]);
  if (Number.isNaN(year) || Number.isNaN(month) || month < 1 || month > 12) return null;
  return { year, month };
}

function formatMonthLabel(value) {
  const parsed = parseMonthValue(value);
  if (!parsed) return 'Selecione a competência';
  return new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric' })
    .format(new Date(parsed.year, parsed.month - 1, 1));
}

document.querySelectorAll('[data-month-picker]').forEach((picker) => {
  const valueField = picker.querySelector('[data-month-value]');
  const trigger = picker.querySelector('[data-month-trigger]');
  const label = picker.querySelector('[data-month-label]');
  const popover = picker.querySelector('[data-month-popover]');
  const yearLabel = picker.querySelector('[data-month-year-label]');
  const monthGrid = picker.querySelector('[data-month-grid]');
  if (!valueField || !trigger || !label || !popover || !yearLabel || !monthGrid) return;

  const monthNames = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
  const today = new Date();
  const todayValue = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`;

  let selected = parseMonthValue(valueField.value);
  let viewYear = selected?.year ?? today.getFullYear();

  function syncLabel() {
    label.textContent = formatMonthLabel(valueField.value);
  }

  function renderMonths() {
    monthGrid.innerHTML = '';
    yearLabel.textContent = String(viewYear);

    monthNames.forEach((monthName, index) => {
      const monthNumber = index + 1;
      const monthValue = `${viewYear}-${String(monthNumber).padStart(2, '0')}`;
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'month-option';
      button.textContent = monthName;
      button.dataset.monthOption = monthValue;

      if (monthValue === todayValue) {
        button.classList.add('is-current');
      }
      if (valueField.value === monthValue) {
        button.classList.add('is-selected');
      }

      monthGrid.appendChild(button);
    });
  }

  function openPopover() {
    selected = parseMonthValue(valueField.value);
    viewYear = selected?.year ?? today.getFullYear();
    renderMonths();
    popover.classList.remove('hidden');
  }

  function closePopover() {
    popover.classList.add('hidden');
  }

  function setMonthValue(monthValue) {
    valueField.value = monthValue;
    syncLabel();
    closePopover();
  }

  trigger.addEventListener('click', (event) => {
    event.preventDefault();
    event.stopPropagation();
    if (popover.classList.contains('hidden')) {
      openPopover();
    } else {
      closePopover();
    }
  });

  popover.addEventListener('click', (event) => {
    event.stopPropagation();

    const shiftButton = event.target.closest('[data-month-year-shift]');
    if (shiftButton) {
      event.preventDefault();
      viewYear += Number(shiftButton.dataset.monthYearShift || 0);
      renderMonths();
      return;
    }

    const monthButton = event.target.closest('[data-month-option]');
    if (monthButton) {
      event.preventDefault();
      setMonthValue(monthButton.dataset.monthOption || '');
      return;
    }

    if (event.target.closest('[data-month-current]')) {
      event.preventDefault();
      setMonthValue(todayValue);
      return;
    }

    if (event.target.closest('[data-month-clear]')) {
      event.preventDefault();
      valueField.value = '';
      syncLabel();
      closePopover();
      return;
    }

    if (event.target.closest('[data-month-close]')) {
      event.preventDefault();
      closePopover();
    }
  });

  document.addEventListener('click', (event) => {
    if (!picker.contains(event.target)) {
      closePopover();
    }
  });

  syncLabel();
});
