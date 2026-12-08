(function () {
    'use strict';

    const prefix = 'smart_ai_category_classifier';
    const providerNames = [window.smart_ai_category_classifierAdmin && window.smart_ai_category_classifierAdmin.provider || 'openai'];
    const providers = Object.create(null);
    const rowsPerPage = 20;
    const logEntries = [];
    let ids = [];
    let current = 0;
    let currentPage = 1;
    let successCount = 0;
    let errorCount = 0;
    let totalLatency = 0;
    let latencySamples = 0;
    let startTime = 0;
    let active = false;
    let paused = false;
    let stopping = false;
    let pending = false;
    let testing = false;

    // Keep the existing labels if wp-i18n is not loaded on this screen.
    const __ = window.wp && window.wp.i18n && window.wp.i18n.__ || function (text) { return text; };

    function element(id) {
        return document.getElementById(id);
    }

    function control(suffix) {
        return element(prefix + '-' + suffix);
    }

    function text(node, value) {
        if (node) {
            node.textContent = value;
        }
    }

    function disabled(node, value) {
        if (node) {
            node.disabled = value;
        }
    }

    function bind(suffix, handler) {
        const node = control(suffix);
        if (node) {
            node.addEventListener('click', function (event) {
                event.preventDefault();
                handler();
            });
        }
    }

    function initBulkPage() {
        if (!control('start-bulk') && !control('test-ai')) {
            return;
        }
        bind('start-bulk', startBulkProcess);
        bind('pause-bulk', togglePause);
        bind('stop-bulk', stopBulkProcess);
        bind('reset-stats', confirmReset);
        bind('test-ai', testProviders);
        bind('prev-page', function () { changePage(-1); });
        bind('next-page', function () { changePage(1); });
        resetStatistics();
        updateControls();
    }

    function updateControls() {
        disabled(control('start-bulk'), active || testing);
        disabled(control('reset-stats'), active);
        disabled(control('test-ai'), active || testing);
        disabled(control('pause-bulk'), !active || stopping);
        disabled(control('stop-bulk'), !active || stopping);
        text(control('pause-bulk'), paused ? __('Reprendre', 'smartaicategory-ai-classifier') : __('Pause', 'smartaicategory-ai-classifier'));
    }

    function canRequest() {
        return typeof window.ajaxurl === 'string' && window.ajaxurl !== '' &&
            window.smart_ai_category_classifierAdmin && typeof window.smart_ai_category_classifierAdmin.nonce === 'string' &&
            window.smart_ai_category_classifierAdmin.nonce !== '' && window.jQuery && typeof window.jQuery.post === 'function';
    }

    function request(action, fields) {
        return window.jQuery.post(window.ajaxurl, Object.assign({}, fields, {
            action: prefix + '_' + action,
            nonce: window.smart_ai_category_classifierAdmin.nonce
        }), null, 'json');
    }

    function ajaxError() {
        return __('Erreur AJAX.', 'smartaicategory-ai-classifier');
    }

    function testProviders() {
        const status = control('provider-status');
        if (!status || active || testing) {
            return;
        }
        if (!canRequest()) {
            text(status, ajaxError());
            return;
        }
        testing = true;
        updateControls();
        text(status, __('Test en cours...', 'smartaicategory-ai-classifier'));
        request('test_providers', {}).done(function (response) {
            if (!response || response.success !== true || !response.data || typeof response.data !== 'object') {
                text(status, __('Erreur de test', 'smartaicategory-ai-classifier'));
                return;
            }
            const fragment = document.createDocumentFragment();
            Object.entries(response.data).forEach(function (entry) {
                const provider = entry[0];
                const result = entry[1] || {};
                const row = document.createElement('div');
                row.className = prefix + '-provider-result';
                const name = document.createElement('strong');
                text(name, provider);
                row.appendChild(name);
                row.appendChild(document.createElement('br'));
                row.appendChild(document.createTextNode(result.success ? __('✅ Connecté', 'smartaicategory-ai-classifier') : __('❌ Échec', 'smartaicategory-ai-classifier')));
                row.appendChild(document.createElement('br'));
                const message = document.createElement('small');
                text(message, typeof result.message === 'string' ? result.message : '');
                row.appendChild(message);
                row.appendChild(document.createElement('br'));
                const latency = document.createElement('small');
                const seconds = Number(result.latency);
                text(latency, __('Latence : %s s', 'smartaicategory-ai-classifier').replace('%s', Number.isFinite(seconds) && seconds >= 0 ? seconds : 0));
                row.appendChild(latency);
                fragment.appendChild(row);
            });
            text(status, '');
            status.appendChild(fragment);
        }).fail(function () {
            text(status, ajaxError());
        }).always(function () {
            testing = false;
            updateControls();
        });
    }

    function startBulkProcess() {
        if (active || testing) {
            return;
        }
        const limit = control('bulk-limit');
        const mode = document.querySelector('input[name="smart_ai_category_classifier_bulk_mode"]:checked');
        if (!limit || !mode || (typeof limit.checkValidity === 'function' && !limit.checkValidity())) {
            window.alert(__('Paramètres invalides.', 'smartaicategory-ai-classifier'));
            return;
        }
        if (!canRequest()) {
            window.alert(ajaxError());
            return;
        }
        resetStatistics();
        startTime = Date.now();
        active = true;
        pending = true;
        updateControls();
        const wrapper = control('bulk-progress-wrapper');
        if (wrapper) {
            wrapper.style.display = 'block';
        }
        text(control('bulk-progress-text'), __('Préparation…', 'smartaicategory-ai-classifier'));
        request('bulk_prepare', { limit: limit.value, mode: mode.value }).done(function (response) {
            pending = false;
            if (stopping) {
                finishStop();
                return;
            }
            if (!response || response.success !== true || !response.data || !Array.isArray(response.data.ids) || !response.data.ids.every(validId)) {
                preparationFailed(ajaxError());
                return;
            }
            ids = response.data.ids;
            if (!ids.length) {
                preparationFailed(__('Aucun article trouvé.', 'smartaicategory-ai-classifier'));
                return;
            }
            updateCounter();
            processNext();
        }).fail(function () {
            pending = false;
            if (stopping) {
                finishStop();
            } else {
                preparationFailed(ajaxError());
            }
        });
    }

    function validId(id) {
        return typeof id === 'number' ? Number.isSafeInteger(id) && id > 0 : typeof id === 'string' && /^[1-9][0-9]*$/.test(id);
    }

    function endRun(message) {
        active = paused = stopping = false;
        text(control('bulk-progress-text'), message);
        updateControls();
    }

    function preparationFailed(message) {
        endRun(message);
        window.alert(message);
    }

    function processNext() {
        if (!active || stopping || pending) {
            return;
        }
        if (current >= ids.length) {
            endRun(__('Terminé (%d articles)', 'smartaicategory-ai-classifier').replace('%d', ids.length));
            return;
        }
        if (paused) {
            return;
        }
        pending = true;
        const id = ids[current];
        request('bulk_process', { post_id: id }).done(function (response) {
            handleResponse(id, response);
        }).fail(function () {
            handleResponse(id, null);
        }).always(function () {
            pending = false;
            if (stopping) {
                finishStop();
            } else {
                processNext();
            }
        });
    }

    function handleResponse(id, response) {
        const success = !!response && response.success === true;
        const data = response && response.data || {};
        const seconds = parseFloat(data.duration);
        const duration = Number.isFinite(seconds) && seconds > 0 ? seconds : 0;
        const provider = typeof data.provider === 'string' ? data.provider.toLowerCase() : '';
        if (provider) {
            text(element('bulk-provider'), provider.toUpperCase());
        }
        if (providers[provider]) {
            const stats = providers[provider];
            stats.total++;
            stats[success ? 'success' : 'error']++;
            if (duration) {
                stats.latency += duration;
                stats.samples++;
            }
            updateProviderTable();
        }
        current++;
        if (success) {
            successCount++;
        } else {
            errorCount++;
        }
        if (duration) {
            totalLatency += duration;
            latencySamples++;
            text(element('bulk-latency-value'), (totalLatency / latencySamples).toFixed(2) + ' s');
        }
        logEntries.push({ id: id, success: success });
        currentPage = pageCount();
        updateStats();
        updateCounter();
        updateProgress();
        renderLogPage();
    }

    function updateProgress() {
        const percent = ids.length ? Math.round(current * 100 / ids.length) : 0;
        [element('bulk-progress-bar'), control('bulk-progress-bar')].forEach(function (bar) {
            if (bar) {
                bar.style.width = percent + '%';
            }
        });
        text(element('bulk-progress-text'), percent + ' %');
        text(control('bulk-progress-text'), current + ' / ' + ids.length + ' (' + percent + '%)');
        const elapsed = startTime ? (Date.now() - startTime) / 1000 : 0;
        text(element('bulk-rate-value'), (elapsed > 0 ? (current / elapsed).toFixed(2) : 0) + '/s');
        text(element('bulk-remaining-value'), (current ? Math.round((ids.length - current) * elapsed / current) : 0) + ' s');
    }

    function togglePause() {
        if (!active || stopping) {
            return;
        }
        paused = !paused;
        updateControls();
        if (!paused) {
            processNext();
        }
    }

    function stopBulkProcess() {
        if (!active || stopping || !window.confirm(__('Arrêter définitivement la reclassification ?', 'smartaicategory-ai-classifier'))) {
            return;
        }
        stopping = true;
        updateControls();
        if (pending) {
            // The server may already be processing this article. Drain that request before allowing another run.
            text(control('bulk-progress-text'), __('Arrêt en cours…', 'smartaicategory-ai-classifier'));
        } else {
            finishStop();
        }
    }

    function finishStop() {
        endRun(__('Traitement arrêté', 'smartaicategory-ai-classifier'));
    }

    function updateStats() {
        const processed = successCount + errorCount;
        text(element('bulk-success-rate'), (processed ? Math.round(successCount * 100 / processed) : 0) + ' %');
        text(element('bulk-success'), successCount);
        text(element('bulk-errors'), errorCount);
    }

    function updateCounter() {
        text(element('bulk-counter-value'), current + ' / ' + ids.length);
    }

    function updateProviderTable() {
        providerNames.forEach(function (name) {
            const p = providers[name];
            text(element(name + '-total'), p.total);
            text(element(name + '-success'), p.success);
            text(element(name + '-error'), p.error);
            text(element(name + '-rate'), p.total ? (p.success * 100 / p.total).toFixed(1) + '%' : '0%');
            text(element(name + '-latency'), p.samples ? (p.latency / p.samples).toFixed(2) + ' s' : '-');
        });
    }

    function confirmReset() {
        if (!active && window.confirm(__('Réinitialiser les statistiques ?', 'smartaicategory-ai-classifier'))) {
            resetStatistics();
        }
    }

    function resetStatistics() {
        current = successCount = errorCount = totalLatency = latencySamples = startTime = 0;
        ids = [];
        logEntries.length = 0;
        currentPage = 1;
        providerNames.forEach(function (name) {
            providers[name] = { total: 0, success: 0, error: 0, latency: 0, samples: 0 };
        });
        text(element('bulk-provider'), '-');
        text(element('bulk-latency-value'), '-');
        updateStats();
        updateCounter();
        updateProgress();
        updateProviderTable();
        renderLogPage();
    }

    function pageCount() {
        return Math.max(1, Math.ceil(logEntries.length / rowsPerPage));
    }

    function changePage(delta) {
        currentPage = Math.max(1, Math.min(pageCount(), currentPage + delta));
        renderLogPage();
    }

    function renderLogPage() {
        const tbody = control('log-table-body');
        if (!tbody) {
            return;
        }
        text(tbody, '');
        const start = (currentPage - 1) * rowsPerPage;
        logEntries.slice(start, start + rowsPerPage).forEach(function (entry, index) {
            const row = tbody.insertRow();
            text(row.insertCell(), start + index + 1);
            text(row.insertCell(), '#' + entry.id);
            text(row.insertCell(), entry.success ? __('✅ Succès', 'smartaicategory-ai-classifier') : __('❌ Erreur', 'smartaicategory-ai-classifier'));
        });
        text(control('page-info'), __('Page %1$d / %2$d', 'smartaicategory-ai-classifier').replace('%1$d', currentPage).replace('%2$d', pageCount()));
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBulkPage);
    } else {
        initBulkPage();
    }
})();
