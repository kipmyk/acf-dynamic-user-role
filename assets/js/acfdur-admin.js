/**
 * ACF: Dynamic User Role — Vanilla ES6+ Controller
 *
 * Dynamically updates role-based ACF/SCF field groups on user-new.php,
 * user-edit.php, and profile.php without reloading the page or mutating
 * user roles / default_role before form submission.
 */
(function () {
	'use strict';

	if (typeof window.acfdurConfig !== 'object' || window.acfdurConfig === null) {
		return;
	}

	const config = window.acfdurConfig;
	let activeController = null;

	/**
	 * Collect currently selected role slugs from WordPress core's select#role
	 * and popular multi-role plugins (Members, User Role Editor).
	 *
	 * @return {string[]}
	 */
	function collectSelectedRoles() {
		const roles = new Set();

		const primarySelect = document.querySelector('select#role');
		if (primarySelect && primarySelect.value) {
			roles.add(primarySelect.value.trim());
		}

		// Members plugin multi-role checkboxes.
		const membersBoxes = document.querySelectorAll('input[name="members_user_roles[]"]:checked');
		membersBoxes.forEach((box) => {
			if (box.value) {
				roles.add(box.value.trim());
			}
		});

		// User Role Editor additional role checkboxes.
		const ureBoxes = document.querySelectorAll('input[name="ure_other_roles[]"]:checked');
		ureBoxes.forEach((box) => {
			if (box.value) {
				roles.add(box.value.trim());
			}
		});

		return Array.from(roles).filter(Boolean);
	}

	/**
	 * Snapshot current ACF input values inside the container so fields that
	 * remain visible across role switches preserve unsaved edits.
	 *
	 * @param {HTMLElement} container
	 * @return {Map<string, any>}
	 */
	function snapshotAcfValues(container) {
		const values = new Map();
		const inputs = container.querySelectorAll('input[name^="acf["], textarea[name^="acf["], select[name^="acf["]');

		inputs.forEach((el) => {
			if (!el.name || el.type === 'hidden') {
				return;
			}
			if (el.type === 'checkbox' || el.type === 'radio') {
				const key = `${el.name}::${el.value}`;
				values.set(key, el.checked);
			} else if (el.tagName === 'SELECT' && el.multiple) {
				values.set(
					el.name,
					Array.from(el.selectedOptions).map((opt) => opt.value)
				);
			} else {
				values.set(el.name, el.value);
			}
		});

		return values;
	}

	/**
	 * Restore previously typed ACF input values when matching fields persist.
	 *
	 * @param {HTMLElement} container
	 * @param {Map<string, any>} snapshot
	 */
	function restoreAcfValues(container, snapshot) {
		if (!snapshot || snapshot.size === 0) {
			return;
		}

		const inputs = container.querySelectorAll('input[name^="acf["], textarea[name^="acf["], select[name^="acf["]');
		inputs.forEach((el) => {
			if (!el.name || el.type === 'hidden') {
				return;
			}
			if (el.type === 'checkbox' || el.type === 'radio') {
				const key = `${el.name}::${el.value}`;
				if (snapshot.has(key)) {
					el.checked = Boolean(snapshot.get(key));
				}
			} else if (el.tagName === 'SELECT' && el.multiple && snapshot.has(el.name)) {
				const selected = snapshot.get(el.name);
				if (Array.isArray(selected)) {
					Array.from(el.options).forEach((opt) => {
						opt.selected = selected.includes(opt.value);
					});
				}
			} else if (snapshot.has(el.name)) {
				const saved = snapshot.get(el.name);
				if (typeof saved === 'string' && saved !== '' && el.value === '') {
					el.value = saved;
				}
			}
		});
	}

	/**
	 * Update the accessible live-region status message.
	 *
	 * @param {HTMLElement|null} statusEl
	 * @param {string} message
	 * @param {string} state - 'loading' | 'success' | 'error' | 'idle'
	 */
	function setStatus(statusEl, message, state) {
		if (!statusEl) {
			return;
		}
		statusEl.textContent = message || '';
		statusEl.className = 'acfdur-status';
		if (state && state !== 'idle') {
			statusEl.classList.add(`is-${state}`);
		}
	}

	/**
	 * Notify ACF/SCF to tear down existing JS field instances before DOM replacement.
	 *
	 * @param {HTMLElement} container
	 */
	function teardownAcfFields(container) {
		if (typeof window.acf === 'object' && window.acf !== null && typeof window.acf.doAction === 'function') {
			const target = typeof window.jQuery === 'function' ? window.jQuery(container) : container;
			window.acf.doAction('remove', target);
		}
	}

	/**
	 * Re-initialize ACF/SCF JavaScript fields inside the updated container.
	 *
	 * @param {HTMLElement} container
	 */
	function reinitializeAcfFields(container) {
		if (typeof window.acf === 'object' && window.acf !== null && typeof window.acf.doAction === 'function') {
			const target = typeof window.jQuery === 'function' ? window.jQuery(container) : container;
			window.acf.doAction('append', target);
		}
	}

	/**
	 * Fetch and render matching ACF field groups for the currently selected role(s).
	 *
	 * @param {HTMLElement} container
	 * @param {HTMLElement|null} statusEl
	 */
	async function refreshRoleFields(container, statusEl) {
		if (activeController) {
			activeController.abort();
		}
		const controller = new AbortController();
		activeController = controller;

		const roles = collectSelectedRoles();
		const snapshot = snapshotAcfValues(container);

		container.classList.add('is-loading');
		container.setAttribute('aria-busy', 'true');
		setStatus(statusEl, config.i18n && config.i18n.loading ? config.i18n.loading : '', 'loading');

		const body = new URLSearchParams();
		body.append('action', config.action);
		body.append('nonce', config.nonce);
		body.append('view', config.view);
		body.append('user_id', String(config.userId || 0));
		roles.forEach((role) => {
			body.append('roles[]', role);
		});

		try {
			const response = await fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
				},
				body: body.toString(),
				signal: controller.signal,
			});

			const payload = await response.json();

			if (!response.ok || !payload || !payload.success || !payload.data) {
				const errMsg =
					payload && payload.data && payload.data.message
						? payload.data.message
						: config.i18n && config.i18n.error
						? config.i18n.error
						: '';
				setStatus(statusEl, errMsg, 'error');
				return;
			}

			teardownAcfFields(container);
			container.innerHTML = payload.data.html || '';
			restoreAcfValues(container, snapshot);
			reinitializeAcfFields(container);

			setStatus(statusEl, payload.data.message || '', 'success');
		} catch (err) {
			if (err && err.name === 'AbortError') {
				return;
			}
			setStatus(statusEl, config.i18n && config.i18n.error ? config.i18n.error : '', 'error');
		} finally {
			if (activeController === controller) {
				container.classList.remove('is-loading');
				container.setAttribute('aria-busy', 'false');
			}
		}
	}

	/**
	 * Bind event listeners once DOM is ready.
	 */
	function init() {
		const container = document.getElementById('acfdur-fields-container');
		if (!container) {
			return;
		}

		const statusEl = document.getElementById('acfdur-status');
		const triggerSelectors = 'select#role, input[name="members_user_roles[]"], input[name="ure_other_roles[]"]';

		document.addEventListener('change', (event) => {
			const target = event.target;
			if (!target || typeof target.matches !== 'function') {
				return;
			}
			if (target.matches(triggerSelectors)) {
				refreshRoleFields(container, statusEl);
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
