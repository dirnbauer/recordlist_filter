import { html, LitElement, nothing } from 'lit';
import '@typo3/backend/element/icon-element.js';
import { topLevelModuleImport } from '@typo3/backend/utility/top-level-module-import.js';
import labels from '~labels/recordlist_filter.messages';

// The label bundle is cached by the browser for a year. A text added by an update is missing there until it is reloaded,
// and a missing key must not take the whole editor down.
export const t = (key, args) => {
  try {
    return labels.get(key, args);
  } catch {
    return key;
  }
};

export const icon = (identifier) => html`<typo3-backend-icon identifier=${identifier} size="small"></typo3-backend-icon>`;

const operatorLabel = (operator) => t(`operator.${operator}`);
const conditionLabel = (condition) => t(`condition.${condition.toLowerCase()}`);

// 1-based, dotted position of a node in the tree, for the names read out by assistive technology.
const position = (path) => path.split('.').map((index) => Number(index) + 1).join('.');

const childPath = (path, index) => (path === '' ? String(index) : `${path}.${index}`);

let pickerCounter = 0;

// A select for the field of a rule that can be searched: the list narrows down while typing, by label and, with `show-names`, by field name.
class RecordlistFilterFieldPicker extends LitElement {
  static properties = {
    groups: { type: Array },
    value: { type: String },
    showNames: { type: Boolean, attribute: 'show-names' },
    open: { state: true },
    query: { state: true },
    active: { state: true },
  };

  constructor() {
    super();
    this.groups = [];
    this.open = false;
    this.query = '';
    this.active = -1;
    this.uid = `recordlist-filter-picker-${++pickerCounter}`;
  }

  createRenderRoot() {
    return this;
  }

  get fields() {
    return this.groups.flatMap((group) => group.fields);
  }

  get current() {
    return this.fields.find((field) => field.id === this.value);
  }

  optionLabel(field) {
    // System fields carry their name in the label already
    return this.showNames && !field.label.endsWith(`(${field.id})`) ? `${field.label} (${field.id})` : field.label;
  }

  get matches() {
    const query = this.query.trim().toLowerCase();
    const matching = (field) => query === ''
      || field.label.toLowerCase().includes(query)
      || (this.showNames && field.id.toLowerCase().includes(query));
    return this.groups
      .map((group) => ({ label: group.label, fields: group.fields.filter(matching) }))
      .filter((group) => group.fields.length > 0);
  }

  get visible() {
    return this.matches.flatMap((group) => group.fields);
  }

  openList() {
    if (!this.open) {
      this.query = '';
      this.open = true;
      this.active = Math.max(0, this.visible.findIndex((field) => field.id === this.value));
    }
  }

  closeList() {
    this.open = false;
    this.query = '';
  }

  choose(field) {
    this.closeList();
    if (field.id !== this.value) {
      this.dispatchEvent(new CustomEvent('field-change', { detail: { value: field.id } }));
    }
  }

  onInput(e) {
    this.query = e.target.value;
    this.open = true;
    this.active = this.visible.length > 0 ? 0 : -1;
  }

  onKeydown(e) {
    const count = this.visible.length;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      if (!this.open) {
        this.openList();
      } else if (count > 0) {
        this.active = (this.active + (e.key === 'ArrowDown' ? 1 : -1) + count) % count;
      }
    } else if (e.key === 'Enter' && this.open) {
      // Enter must not apply the filter while a field is being picked
      e.preventDefault();
      if (this.active >= 0) {
        this.choose(this.visible[this.active]);
      }
    } else if (e.key === 'Escape' && this.open) {
      e.preventDefault();
      e.stopPropagation();
      this.closeList();
    }
  }

  updated() {
    if (this.open && this.active >= 0) {
      this.querySelector(`#${this.uid}-option-${this.active}`)?.scrollIntoView({ block: 'nearest' });
    }
  }

  render() {
    const current = this.current;
    const matches = this.open ? this.matches : [];
    const count = this.visible.length;
    let index = -1;
    return html`<input type="text" class="form-select form-select-sm recordlist-filter-picker-input" role="combobox" autocomplete="off"
        aria-autocomplete="list" aria-label=${t('aria.field')} aria-expanded=${this.open ? 'true' : 'false'} aria-controls=${`${this.uid}-list`}
        aria-activedescendant=${this.open && this.active >= 0 ? `${this.uid}-option-${this.active}` : nothing}
        placeholder=${current ? this.optionLabel(current) : ''} .value=${this.open ? this.query : (current ? this.optionLabel(current) : '')}
        @focus=${() => this.openList()} @click=${() => this.openList()} @blur=${() => this.closeList()}
        @input=${(e) => this.onInput(e)} @keydown=${(e) => this.onKeydown(e)}>
      ${this.open ? html`<ul class="recordlist-filter-picker-list" id=${`${this.uid}-list`} role="listbox" aria-label=${t('aria.field')}>
        ${matches.length === 0 ? html`<li class="recordlist-filter-picker-empty" role="presentation">${t('picker.noMatch')}</li>` : nothing}
        ${matches.map((group) => html`<li class="recordlist-filter-picker-group" role="presentation">${group.label}</li>
          ${group.fields.map((field) => {
    index += 1;
    const position = index;
    return html`<li id=${`${this.uid}-option-${position}`} role="option" aria-selected=${field.id === this.value ? 'true' : 'false'}
              class=${`recordlist-filter-picker-option${position === this.active ? ' active' : ''}`}
              @mousedown=${(e) => { e.preventDefault(); this.choose(field); }}>${this.optionLabel(field)}</li>`;
  })}`)}
      </ul>
      <span class="visually-hidden" role="status" aria-live="polite">${this.open ? t('picker.results', { count }) : ''}</span>` : nothing}`;
  }
}

if (!customElements.get('recordlist-filter-field-picker')) {
  customElements.define('recordlist-filter-field-picker', RecordlistFilterFieldPicker);
}

const PREMIUM_DISMISSED_KEY = 'recordlist-filter.premium-dismissed-until';
const PREMIUM_DISMISS_DAYS = 14;

// The hint comes back after two weeks. Without a usable storage it is shown every time.
const premiumDismissed = () => {
  try {
    return Number(window.localStorage.getItem(PREMIUM_DISMISSED_KEY)) > Date.now();
  } catch {
    return false;
  }
};

const emptyGroup = () => ({ condition: 'AND', not: false, rules: [] });

export class RecordlistFilterEditor extends LitElement {
  static properties = {
    table: { type: String },
    tableLabel: { type: String, attribute: 'table-label' },
    compact: { type: Boolean },
    standalone: { type: Boolean },
    sheet: { type: Boolean },
    sheetUrl: { type: String, attribute: 'sheet-url' },
    hasRecords: { type: Boolean, attribute: 'has-records' },
    noMatch: { state: true },
    announcement: { state: true },
    showNames: { type: Boolean, attribute: 'show-names' },
    premiumHidden: { state: true },
    premiumUrl: { type: String, attribute: 'premium-url' },
    saveUrl: { type: String, attribute: 'save-url' },
    open: { state: true },
    fields: { type: Array },
    rules: { type: Object },
    tree: { state: true },
  };

  createRenderRoot() {
    return this;
  }

  connectedCallback() {
    super.connectedCallback();
    this.premiumHidden = premiumDismissed();
    this.tree = this.rules?.rules ? structuredClone(this.rules) : emptyGroup();
    this.touched = new WeakSet();
    this.touchAll(this.tree);
    this.normalizeBooleans(this.tree);
    this.open = this.sheet || (!this.compact && window.location.hash === '#open-filter') ? 'filter' : null;
    if (this.sheetUrl && !this.sheet && !this.compact && !this.placedInHeading) {
      this.placedInHeading = true;
      this.placeInHeading();
    }
    if (this.compact && !this.placed) {
      this.placed = true;
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => this.placeInTable(), { once: true });
      } else {
        this.placeInTable();
      }
    }
  }

  // The list has no extension point for the buttons of the table heading, so the button moves next to them.
  // Without that table on this page (the filter leaves nothing) it stays where it is.
  placeInHeading() {
    const place = () => {
      const actions = document.querySelector(`table[data-table="${CSS.escape(this.table)}"]`)
        ?.closest('.recordlist')?.querySelector('.recordlist-heading-actions');
      actions?.insertBefore(this, actions.querySelector('[data-recordlist-action="download"]') ?? actions.firstChild);
    };
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', place, { once: true });
    } else {
      place();
    }
  }

  // The list has no extension point for the table heading, so the notice moves below its heading.
  // Without that table on this page the filter is not relevant here.
  placeInTable() {
    if (!this.rules?.rules?.length) {
      this.hidden = true;
      return;
    }
    const table = document.querySelector(`table[data-table="${CSS.escape(this.table)}"]`);
    if (!table) {
      // The list renders no table if the filter leaves nothing; without records the filter is not relevant here.
      if (this.hasRecords) {
        this.noMatch = true;
      } else {
        this.hidden = true;
      }
      return;
    }
    table.closest('.recordlist')?.querySelector('.recordlist-heading')?.after(this);
  }

  // A checkbox rule used to be saved with an empty value for "no".
  normalizeBooleans(node) {
    node.rules?.forEach((child) => {
      if (child.rules) {
        this.normalizeBooleans(child);
      } else if (this.fields.find((f) => f.id === child.field)?.type === 'boolean' && !['0', '1'].includes(child.value)) {
        child.value = '0';
      }
    });
  }

  // New rules on a checkbox field start with "yes".
  defaultValue(field) {
    if (field.type === 'color') {
      return '#000000';
    }
    return field.type === 'boolean' ? this.booleanChoices(field)[0].value : '';
  }

  // The stored value is the one of the column. A checkbox that is shown the other way round has "yes" at 0.
  booleanChoices(field) {
    const label = (value, fallback) => field.options.find((option) => option.value === value)?.label ?? t(fallback);
    return [
      { value: field.inverted ? '0' : '1', label: label('1', 'operator.yes') },
      { value: field.inverted ? '1' : '0', label: label('0', 'operator.no') },
    ];
  }

  touchAll(node) {
    node.rules?.forEach((child) => (child.rules ? this.touchAll(child) : this.touched.add(child)));
  }

  touch(rule) {
    this.touched.add(rule);
    this.requestUpdate();
  }

  isMissingValue(rule, field) {
    return this.touched.has(rule)
      && field.type !== 'boolean'
      && !['is_empty', 'is_not_empty'].includes(rule.operator)
      && (rule.value ?? '') === '';
  }

  // Moves the focus once the new markup is rendered, so that keyboard users do not lose their place.
  updated() {
    if (this.focusRequest) {
      this.querySelector(this.focusRequest)?.focus();
      this.focusRequest = null;
    }
  }

  // Read out by the live region; a changing invisible suffix lets the same message be announced twice in a row.
  announce(message) {
    this.announceToggle = !this.announceToggle;
    this.announcement = message + (this.announceToggle ? '\u00a0' : '');
  }

  addRule(group, path) {
    const field = this.fields[0];
    group.rules.push({ field: field.id, operator: field.operators[0], value: this.defaultValue(field) });
    const newPath = childPath(path, group.rules.length - 1);
    this.focusRequest = `.recordlist-filter-rule[data-path="${newPath}"] input`;
    this.announce(t('announce.ruleAdded', { position: position(newPath) }));
    this.requestUpdate();
  }

  addGroup(group, path) {
    group.rules.push(emptyGroup());
    const newPath = childPath(path, group.rules.length - 1);
    this.focusRequest = `.recordlist-filter-group[data-path="${newPath}"] select`;
    this.announce(t('announce.groupAdded', { position: position(newPath) }));
    this.requestUpdate();
  }

  remove(group, index, path) {
    const removedGroup = Boolean(group.rules[index].rules);
    group.rules.splice(index, 1);
    this.focusRequest = `.recordlist-filter-group[data-path="${path}"] > .recordlist-filter-group-header [data-action="add-rule"]`;
    this.announce(t(removedGroup ? 'announce.groupRemoved' : 'announce.ruleRemoved'));
    this.requestUpdate();
  }

  // The value of a rule is a record, a number of them, or nothing, depending on the operator: it does not carry over.
  changeOperator(rule, operator) {
    const kind = (name) => (name.startsWith('count_') ? 'count' : ['is_empty', 'is_not_empty'].includes(name) ? 'none' : 'value');
    if (kind(rule.operator) !== kind(operator)) {
      rule.value = '';
      this.touched.delete(rule);
    }
    rule.operator = operator;
    this.requestUpdate();
  }

  // Keeps what still makes sense for the new field: the operator if it knows it, the value if both fields take the same kind of input.
  changeField(rule, id) {
    const previous = this.fields.find((f) => f.id === rule.field);
    const next = this.fields.find((f) => f.id === id);
    const sameInput = previous && previous.type === next.type
      && (next.type !== 'date' || previous.format === next.format)
      && (!['select', 'relation'].includes(next.type) || JSON.stringify(previous.options) === JSON.stringify(next.options));
    rule.field = id;
    if (!next.operators.includes(rule.operator)) {
      rule.operator = next.operators[0];
    }
    if (!sameInput) {
      rule.value = this.defaultValue(next);
      this.touched.delete(rule);
    }
    this.requestUpdate();
  }

  dismissPremium() {
    try {
      window.localStorage.setItem(PREMIUM_DISMISSED_KEY, String(Date.now() + PREMIUM_DISMISS_DAYS * 24 * 3600 * 1000));
    } catch {
      // The hint is only hidden until the editor is opened again
    }
    this.premiumHidden = true;
  }

  async save(tree, keepOpen = false) {
    const body = new FormData();
    body.set('table', this.table);
    body.set('rules', JSON.stringify(tree));
    this.extendSaveBody(body);
    const response = await fetch(this.saveUrl, { method: 'POST', body });
    if (response.ok) {
      if (this.sheet) {
        this.applied();
      } else if (keepOpen) {
        window.location.hash = 'open-filter';
      } else {
        window.history.replaceState(null, '', window.location.pathname + window.location.search);
      }
      if (!this.sheet) {
        window.location.reload();
      }
    }
  }

  // Hooks for an add-on that subclasses the editor
  extendSaveBody() {}

  noticeTitle() {
    return t('notice.temporary');
  }

  renderActiveNote() {
    return nothing;
  }

  renderExtraToggle() {
    return nothing;
  }

  renderExtraPanel() {
    return nothing;
  }

  // In the sheet the list is behind the frame: the sheet closes and the list reloads.
  applied() {
    document.dispatchEvent(new CustomEvent('recordlist-filter:applied'));
  }

  async openSheet(button) {
    const { openFilterSheet } = await topLevelModuleImport('@georgringer/recordlist-filter/filter-sheet.js');
    openFilterSheet(this.sheetUrl, this.table, button);
  }

  // A rule or a group, even an empty one, is something to save.
  get hasContent() {
    return this.tree.rules.length > 0;
  }

  renderValue(rule, field, path) {
    if (['is_empty', 'is_not_empty'].includes(rule.operator)) {
      return nothing;
    }
    if (field.type === 'boolean') {
      return nothing;
    }
    const isCount = rule.operator.startsWith('count_');
    const missing = this.isMissingValue(rule, field);
    const invalid = missing ? ' is-invalid' : '';
    const describedBy = missing ? `recordlist-filter-hint-${path}` : nothing;
    if (!isCount && (field.type === 'select' || field.type === 'relation')) {
      return html`<select class=${`form-select form-select-sm${invalid}`} aria-label=${t('aria.value')} aria-invalid=${missing ? 'true' : nothing} aria-describedby=${describedBy} @change=${(e) => { rule.value = e.target.value; this.requestUpdate(); }} @blur=${() => this.touch(rule)}>
        <option value=""></option>
        ${field.options.map((option) => html`<option value=${option.value} ?selected=${rule.value === option.value}>${'\u00a0\u00a0\u00a0'.repeat(option.level)}${option.label}</option>`)}
      </select>`;
    }
    const type = isCount ? 'number' : field.type === 'date'
      ? { date: 'date', time: 'time', timesec: 'time' }[field.format] ?? 'datetime-local'
      : { number: 'number', color: 'color' }[field.type] ?? 'text';
    const step = isCount || (field.type === 'date' && ['timesec', 'datetimesec'].includes(field.format)) ? '1' : nothing;
    return html`<input type=${type} step=${step} min=${isCount ? '0' : nothing} aria-label=${t('aria.value')} aria-invalid=${missing ? 'true' : nothing} aria-describedby=${describedBy} class=${`form-control form-control-sm${invalid}`} .value=${rule.value} @input=${(e) => { rule.value = e.target.value; this.requestUpdate(); }} @blur=${() => this.touch(rule)}>`;
  }

  // The fields by the tab of the form they are under, in the order of the form. Fields without a tab and the
  // system fields come as groups of their own, the system fields last.
  fieldGroups() {
    const groups = new Map();
    for (const field of this.fields.filter((f) => f.group !== 'system')) {
      const label = field.tab ?? t('group.fields');
      groups.set(label, [...(groups.get(label) ?? []), field]);
    }
    const system = this.fields.filter((f) => f.group === 'system');
    return [
      ...[...groups].map(([label, fields]) => ({ label, fields })),
      ...(system.length > 0 ? [{ label: t('group.system'), fields: system }] : []),
    ];
  }

  renderRule(group, rule, index, groupPath) {
    const path = childPath(groupPath, index);
    const field = this.fields.find((f) => f.id === rule.field);
    if (!field || !field.operators.includes(rule.operator)) {
      return html`<div class="recordlist-filter-rule recordlist-filter-row" role="group" aria-label=${t('aria.rule', { position: position(path) })} data-path=${path}>
        <span class="text-warning">${icon('actions-exclamation-triangle')} ${t('rule.unavailable', { field: rule.field, operator: rule.operator, value: rule.value })}</span>
        <button type="button" class="btn btn-default btn-sm" title=${t('button.removeRule')} aria-label=${t('aria.removeRule', { position: position(path) })} @click=${() => this.remove(group, index, groupPath)}>${icon('actions-delete')}</button>
      </div>`;
    }
    return html`<div class="recordlist-filter-rule" role="group" aria-label=${t('aria.rule', { position: position(path) })} data-path=${path}><div class="recordlist-filter-row">
      <recordlist-filter-field-picker .groups=${this.fieldGroups()} .value=${rule.field} ?show-names=${this.showNames} @field-change=${(e) => this.changeField(rule, e.detail.value)}></recordlist-filter-field-picker>
      ${field.type === 'boolean'
        ? html`<select class="form-select form-select-sm w-auto" aria-label=${t('aria.operator')} @change=${(e) => { rule.operator = 'equal'; rule.value = e.target.value; this.requestUpdate(); }}>
          ${this.booleanChoices(field).map((choice) => html`<option value=${choice.value} ?selected=${rule.value === choice.value}>${choice.label}</option>`)}
        </select>`
        : html`<select class="form-select form-select-sm w-auto" aria-label=${t('aria.operator')} @change=${(e) => this.changeOperator(rule, e.target.value)}>
          ${field.operators.map((o) => html`<option value=${o} ?selected=${o === rule.operator}>${operatorLabel(o)}</option>`)}
        </select>`}
      ${this.renderValue(rule, field, path)}
      <button type="button" class="btn btn-default btn-sm" title=${t('button.removeRule')} aria-label=${t('aria.removeRule', { position: position(path) })} @click=${() => this.remove(group, index, groupPath)}>${icon('actions-delete')}</button>
    </div>${this.isMissingValue(rule, field) ? html`<div class="recordlist-filter-hint text-danger small" id=${`recordlist-filter-hint-${path}`}>${t('rule.noValue')}</div>` : nothing}</div>`;
  }

  renderGroup(group, parent = null, index = 0, path = '', parentPath = '') {
    return html`<div class="recordlist-filter-group" role="group" aria-label=${parent ? t('aria.group', { position: position(path) }) : t('aria.rootGroup')} data-path=${path}>
      <div class="recordlist-filter-row recordlist-filter-group-header">
        <select class="form-select form-select-sm w-auto" aria-label=${t('aria.condition')} @change=${(e) => { group.condition = e.target.value; this.requestUpdate(); }}>
          <option value="AND" ?selected=${group.condition === 'AND'}>${conditionLabel('AND')}</option>
          <option value="OR" ?selected=${group.condition === 'OR'}>${conditionLabel('OR')}</option>
        </select>
        <label class="form-check form-switch mb-0">
          <input type="checkbox" role="switch" class="form-check-input" .checked=${group.not} @change=${(e) => { group.not = e.target.checked; this.requestUpdate(); }}>
          <span class="form-check-label">${t('group.negate')}</span>
        </label>
        <div class="btn-group">
          <button type="button" class="btn btn-default btn-sm" data-action="add-rule" aria-label=${t('aria.addRule')} @click=${() => this.addRule(group, path)}>${icon('actions-plus')} ${t('button.rule')}</button>
          <button type="button" class="btn btn-default btn-sm" data-action="add-group" aria-label=${t('aria.addGroup')} @click=${() => this.addGroup(group, path)}>${icon('actions-plus')} ${t('button.group')}</button>
        </div>
        ${parent ? html`<button type="button" class="btn btn-default btn-sm" title=${t('button.removeGroup')} aria-label=${t('aria.removeGroup', { position: position(path) })} @click=${() => this.remove(parent, index, parentPath)}>${icon('actions-delete')}</button>` : nothing}
      </div>
      ${group.rules.length === 0
        ? html`<div class="callout callout-info callout-sm">
          <div class="callout-content"><div class="callout-body">${parent ? t('group.empty') : t('group.noRules')}</div></div>
        </div>`
        : html`<div class="recordlist-filter-children">${group.rules.map((child, i) => html`${i > 0 ? html`<div class="recordlist-filter-separator" aria-hidden="true"><span>${conditionLabel(group.condition)}</span></div>` : nothing}${child.rules
        ? this.renderGroup(child, group, i, childPath(path, i), path)
        : this.renderRule(group, child, i, path)}`)}</div>`}
    </div>`;
  }

  describe(node, top = true) {
    if (node.rules) {
      const parts = node.rules.map((child) => this.describe(child, false)).filter(Boolean);
      if (parts.length === 0) {
        return '';
      }
      const text = parts.join(` ${conditionLabel(node.condition)} `);
      return node.not ? `${conditionLabel('NOT')} (${text})` : (parts.length > 1 && !top ? `(${text})` : text);
    }
    const field = this.fields.find((f) => f.id === node.field);
    if (!field || !field.operators.includes(node.operator)) {
      return t('summary.ignoredField', { field: node.field });
    }
    if (field.type === 'boolean') {
      return `${field.label} ${this.booleanChoices(field).find((choice) => choice.value === node.value)?.label ?? ''}`;
    }
    const operator = operatorLabel(node.operator);
    if (['is_empty', 'is_not_empty'].includes(node.operator)) {
      return `${field.label} ${operator}`;
    }
    if (field.type !== 'boolean' && (node.value ?? '') === '') {
      return t('summary.ignoredNoValue', { field: field.label, operator });
    }
    const value = node.operator.startsWith('count_') ? node.value : field.options.find((option) => option.value === node.value)?.label ?? node.value;
    return `${field.label} ${operator} "${value}"`;
  }

  // Number of rules that take effect: known field and operator, and a value where one is needed.
  countRules(node) {
    if (node.rules) {
      return node.rules.reduce((sum, child) => sum + this.countRules(child), 0);
    }
    const field = this.fields.find((f) => f.id === node.field);
    return field && field.operators.includes(node.operator)
      && (['is_empty', 'is_not_empty'].includes(node.operator) || field.type === 'boolean' || (node.value ?? '') !== '') ? 1 : 0;
  }

  editUrl() {
    const url = new URL(window.location.href);
    url.searchParams.set('table', this.table);
    url.hash = 'open-filter';
    return url.toString();
  }

  firstUpdated() {
    if (this.open) {
      this.scrollIntoView({ block: 'start' });
    }
  }

  toggle(panel) {
    this.open = this.open === panel ? null : panel;
  }

  renderRules(summary) {
    return html`<fieldset class="recordlist-filter-fieldset">
    <legend>${t('legend.title')}</legend>
    ${summary ? this.renderActiveNote() : nothing}
    <div class="visually-hidden" role="status" aria-live="polite" aria-atomic="true">${this.announcement ?? ''}</div>
    ${this.renderGroup(this.tree)}
  </fieldset>`;
  }

  renderToggle(panel, controls, label, badge, iconIdentifier = 'actions-filter', badgeClass = 'success') {
    return html`<button type="button" class="btn btn-default btn-sm recordlist-filter-toggle-button" aria-expanded=${this.open === panel ? 'true' : 'false'} aria-controls=${controls} @click=${(e) => (panel === 'filter' && this.sheetUrl ? this.openSheet(e.currentTarget) : this.toggle(panel))}>${icon(iconIdentifier)} ${label}${badge ? html` <span class=${`badge badge-${badgeClass}`}>${badge}</span>` : nothing} <span class="recordlist-filter-chevron">${icon('actions-chevron-down')}</span></button>`;
  }

  render() {
    const summary = this.rules?.rules ? this.describe(this.rules) : '';
    const count = this.rules?.rules ? this.countRules(this.rules) : 0;
    if (this.compact) {
      return html`<div class=${`alert ${this.noMatch ? 'alert-warning' : 'alert-info'} recordlist-filter-notice`}>
        <span>${this.noMatch ? t('notice.noMatch', { table: this.tableLabel }) : t('notice.active')} <strong title=${summary || nothing}>${this.noticeTitle()}</strong></span>
        <a href=${this.editUrl()} @click=${(e) => { if (this.sheetUrl) { e.preventDefault(); this.openSheet(e.currentTarget); } }}>${t('link.edit')}</a>
        <button type="button" class="btn btn-default btn-sm" @click=${() => this.save({})}>${icon('actions-close')} ${t('button.clear')}</button>
      </div>`;
    }
    // Inside a form of the page: the rules go along with it as a field, the page has its own button to send it
    if (this.standalone) {
      return html`<div class="recordlist-filter recordlist-filter-standalone">
        <div class="recordlist-filter-panel">
          ${this.renderRules(summary)}
          <input type="hidden" name="rules" .value=${JSON.stringify(this.tree)}>
        </div>
      </div>`;
    }
    // The filter and the way to clear it are in the sheet: the list only has the button
    if (this.sheetUrl && !this.sheet) {
      return html`<button type="button" class="btn btn-default btn-sm" title=${summary || nothing} @click=${(e) => this.openSheet(e.currentTarget)}>${icon('actions-filter')} ${t('summary.label')}${count > 0 ? html` <span class="badge badge-success">${t('badge.active')}</span>` : nothing}</button>`;
    }
    const filterId = `recordlist-filter-panel-${this.table}`;
    return html`<div class="recordlist-filter">
      ${this.sheet ? nothing : html`<div class="recordlist-filter-toggle">
        <span class="btn-group">
          ${this.renderToggle('filter', filterId, t('summary.label'), count > 0 ? t('badge.active') : '')}
          ${this.renderExtraToggle()}
          ${summary ? html`<button type="button" class="btn btn-default btn-sm" @click=${() => this.save({})}>${icon('actions-close')} ${t('button.clear')}</button>` : nothing}
        </span>
        ${summary ? html`<span class="visually-hidden">${summary}</span>` : nothing}
      </div>`}
      <form @submit=${(e) => { e.preventDefault(); this.save(this.tree, true); }}>
        <div class="recordlist-filter-panel" id=${filterId} ?hidden=${!this.sheet && this.open !== 'filter'}>
          ${this.renderRules(summary)}
          <label class="form-check recordlist-filter-option">
            <input type="checkbox" class="form-check-input" .checked=${!!this.tree.overview} @change=${(e) => { this.tree.overview = e.target.checked; this.requestUpdate(); }}>
            <span class="form-check-label">${t('option.overview')}</span>
          </label>
          <div class="recordlist-filter-actions">
            <button type="submit" class="btn btn-primary btn-sm" ?disabled=${!this.hasContent && !summary} title=${this.hasContent || summary ? nothing : t('hint.needsRule')}>${icon('actions-check')} ${t('button.apply')}</button>
            ${this.sheet && summary ? html`<button type="button" class="btn btn-default btn-sm" @click=${() => this.save({})}>${icon('actions-close')} ${t('button.clear')}</button>` : nothing}
          </div>
          ${this.premiumUrl && !this.premiumHidden ? html`<div class="alert alert-info recordlist-filter-premium" role="note">
            <div class="recordlist-filter-premium-header">
              <strong>${t('premium.title')}</strong>
              <button type="button" class="btn btn-default btn-sm" aria-label=${t('premium.dismiss')} title=${t('premium.dismiss')} @click=${() => this.dismissPremium()}>${icon('actions-close')}</button>
            </div>
            <p>${t('premium.hint')} <a href=${this.premiumUrl} target="_blank" rel="noopener">${t('premium.link')}</a></p>
          </div>` : nothing}
        </div>
        ${this.renderExtraPanel()}
      </form>
    </div>`;
  }
}

// In the list of all tables only the button: it is added to the heading of every table that is listed, the sheet loads the fields.
export class RecordlistFilterTriggers extends HTMLElement {
  connectedCallback() {
    this.hidden = true;
    const place = () => {
      const tables = new Set();
      document.querySelectorAll('table[data-table]').forEach((table) => {
        const name = table.dataset.table;
        const actions = table.closest('.recordlist')?.querySelector('.recordlist-heading-actions');
        if (tables.has(name) || !actions) {
          return;
        }
        tables.add(name);
        const trigger = document.createElement('recordlist-filter-editor');
        trigger.setAttribute('table', name);
        trigger.setAttribute('sheet-url', this.getAttribute('sheet-url').replace('__TABLE__', encodeURIComponent(name)));
        trigger.fields = [];
        actions.insertBefore(trigger, actions.querySelector('[data-recordlist-action="download"]') ?? actions.firstChild);
      });
    };
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', place, { once: true });
    } else {
      place();
    }
  }
}
