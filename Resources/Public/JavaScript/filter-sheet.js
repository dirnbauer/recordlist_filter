import Modal, { Types, Sizes, Positions } from '@typo3/backend/modal.js';
import { topWindow } from '@typo3/core/utility/top-window.js';

const APPLIED = 'recordlist-filter:applied';
const CLOSED = 'recordlist-filter:closed';

/**
 * Opens the filter of a table in a sheet. Runs in the top window, because the content frame
 * that asks for it is reloaded once the filter is applied.
 */
export function openFilterSheet(url, table, focusTarget = null) {
  const modal = Modal.advanced({
    type: Types.iframe,
    title: '',
    content: url,
    size: Sizes.expand,
    position: Positions.sheet,
    hideHeader: true,
    resizeIdentifier: `recordlistFilter.${table}`,
  });
  let applied = false;
  const onMessage = (event) => {
    if (event.origin !== window.location.origin || event.source !== modal.querySelector('iframe')?.contentWindow) {
      return;
    }
    if (event.data?.actionName === APPLIED) {
      applied = true;
      modal.hideModal();
    } else if (event.data?.actionName === CLOSED) {
      modal.hideModal();
    }
  };
  topWindow.addEventListener('message', onMessage);
  modal.addEventListener('typo3-modal-hidden', () => {
    topWindow.removeEventListener('message', onMessage);
    if (applied) {
      // The filtered table is shown on its own, also when the filter was opened in the list of all tables
      const container = topWindow.TYPO3?.Backend?.ContentContainer;
      // getUrl() is the endpoint set last by setUrl(), not where the frame is now (paging, sorting, returnUrl)
      const target = new URL(container.get()?.location.href ?? container.getUrl(), window.location.origin);
      target.searchParams.set('table', table);
      container.setUrl(target.toString());
    } else {
      focusTarget?.focus();
    }
  });
  return modal;
}

/** Runs inside the sheet: wires the close button and the escape key, and tells the sheet when the filter was applied. */
export function initializeFrame() {
  const close = () => window.parent.postMessage({ actionName: CLOSED }, window.location.origin);
  document.querySelector('.t3js-recordlist-filter-close')?.addEventListener('click', close);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      e.preventDefault();
      close();
    }
  });
  document.addEventListener('recordlist-filter:applied', () => {
    window.parent.postMessage({ actionName: APPLIED }, window.location.origin);
  });
}

export default { initializeFrame };
