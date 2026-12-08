(function ($) {
    'use strict';

    $(function () {
        const prefix = 'smart_ai_category_classifier';
        let currentPage = 1;

        // Conserver les libellés existants si wp-i18n n'est pas chargé.
        const __ = window.wp && window.wp.i18n && typeof window.wp.i18n.__ === 'function'
            ? window.wp.i18n.__
            : function (message) { return message; };

        function field(suffix) {
            return $('#' + prefix + '-' + suffix);
        }

        function adminConfig() {
            const config = window.smart_ai_category_classifierAdmin;
            return config && typeof config.ajaxUrl === 'string' && config.ajaxUrl &&
                typeof config.nonce === 'string' && config.nonce ? config : null;
        }

        function storePreference(key, value) {
            try {
                if (value === null) {
                    window.sessionStorage.removeItem(prefix + '_' + key);
                } else {
                    window.sessionStorage.setItem(prefix + '_' + key, value);
                }
            } catch (error) {
                // Le filtrage reste disponible si le navigateur interdit le stockage.
            }
        }

        function responseMessage(response, fallback) {
            const data = response && response.data;
            if (typeof data === 'string' && data) {
                return data;
            }
            return data && typeof data.message === 'string' && data.message ? data.message : fallback;
        }

        /* Règles et groupes. */
        field('add-rule').on('click', function (event) {
            event.preventDefault();
            const tbody = $('.smart_ai_category_classifier-rules-table tbody').first();
            if (!tbody.length) {
                return;
            }

            // Le nombre de lignes n'est pas un indice libre après une suppression.
            let index = tbody.find('tr').length;
            tbody.find('[name]').each(function () {
                const match = /^smart_ai_category_classifier_rules\[(\d+)\]/.exec(this.name);
                if (match) {
                    index = Math.max(index, Number(match[1]) + 1);
                }
            });
            const base = prefix + '_rules[' + index + ']';
            const type = $('<select>').attr('name', base + '[type]');
            type.append($('<option>').val('contains').text(__('Contient', 'smartaicategory-ai-classifier')));
            type.append($('<option>').val('regex').text(__('Regex', 'smartaicategory-ai-classifier')));

            const category = $('<select>').attr('name', base + '[category]');
            category.append($('<option>').val('').text('—'));
            const categories = window.smart_ai_category_classifierCategories;
            if (Array.isArray(categories)) {
                categories.forEach(function (label) {
                    if (typeof label === 'string' || typeof label === 'number') {
                        category.append($('<option>').val(String(label)).text(String(label)));
                    }
                });
            }

            const pattern = $('<input>').attr({ type: 'text', name: base + '[pattern]' })
                .addClass('regular-text').css('width', '100%');
            const enabled = $('<input>').attr({ type: 'checkbox', name: base + '[enabled]', value: '1' })
                .prop('defaultChecked', true).prop('checked', true);
            const remove = $('<button>').attr('type', 'button')
                .addClass('button-link-delete smart_ai_category_classifier-delete-rule')
                .text(__('Supprimer', 'smartaicategory-ai-classifier'));
            tbody.append($('<tr>').append(
                $('<td>').append(type), $('<td>').append(pattern), $('<td>').append(category),
                $('<td>').css('text-align', 'center').append(enabled), $('<td>').append(remove)
            ));
        });

        $(document).on('click', '.smart_ai_category_classifier-delete-rule, .smart_ai_category_classifier-delete-group', function (event) {
            event.preventDefault();
            const question = $(this).hasClass('smart_ai_category_classifier-delete-rule')
                ? __('Supprimer cette règle ?', 'smartaicategory-ai-classifier')
                : __('Supprimer ce groupe ?', 'smartaicategory-ai-classifier');
            if (window.confirm(question)) {
                $(this).closest('tr').remove();
            }
        });

        /* Test des fournisseurs. Les réponses externes sont du texte, pas du HTML. */
        field('test-ai').on('click', function (event) {
            event.preventDefault();
            const box = field('provider-status');
            const config = adminConfig();
            if (!config) {
                box.text(__('Configuration JavaScript invalide.', 'smartaicategory-ai-classifier'));
                return;
            }
            box.text(__('Test en cours...', 'smartaicategory-ai-classifier'));
            $.post(config.ajaxUrl, { action: 'smart_ai_category_classifier_test_providers', nonce: config.nonce })
                .done(function (response) {
                    if (!response || !response.success || !response.data || typeof response.data !== 'object') {
                        box.text(__('Erreur de test', 'smartaicategory-ai-classifier'));
                        return;
                    }
                    box.empty();
                    Object.keys(response.data).forEach(function (provider) {
                        const result = response.data[provider] || {};
                        const status = result.skipped
                            ? __('— Ignoré (non configuré)', 'smartaicategory-ai-classifier')
                            : (result.success ? __('✅ Connecté', 'smartaicategory-ai-classifier') : __('❌ Échec', 'smartaicategory-ai-classifier'));
                        const latency = typeof result.latency === 'number' || typeof result.latency === 'string' ? result.latency : 0;
                        const item = $('<div>').addClass('smart_ai_category_classifier-provider-result').addClass(result.skipped ? 'is-skipped' : '');
                        item.append($('<strong>').text(provider), $('<br>'), document.createTextNode(status), $('<br>'));
                        item.append($('<small>').text(typeof result.message === 'string' ? result.message : ''), $('<br>'));
                        /* translators: %s: latency in seconds. */
                        item.append($('<small>').text(__('Latence : %ss', 'smartaicategory-ai-classifier').replace('%s', function () { return String(latency || 0); })));
                        box.append(item);
                    });
                })
                .fail(function () {
                    box.text(__('Erreur AJAX', 'smartaicategory-ai-classifier'));
                });
        });

        /* Import local : la validation du JSON à enregistrer incombe aussi au serveur. */
        field('import-file').on('change', function () {
            const file = this.files && this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function () { field('import-json').val(reader.result); };
                reader.readAsText(file);
            }
        });

        field('purge-errors').on('click', function (event) {
            event.preventDefault();
            const config = adminConfig();
            if (!config) {
                window.alert(__('Configuration JavaScript invalide.', 'smartaicategory-ai-classifier'));
                return;
            }
            if (!window.confirm(__('Supprimer toutes les anciennes erreurs (0 %, 0.00 s) ?', 'smartaicategory-ai-classifier'))) {
                return;
            }
            $.post(config.ajaxUrl, { action: 'smart_ai_category_classifier_purge_errors', nonce: config.nonce })
                .done(function (response) {
                    if (response && response.success) {
                        window.alert(responseMessage(response, __('Purge effectuée.', 'smartaicategory-ai-classifier')));
                        window.location.reload();
                    } else {
                        window.alert(responseMessage(response, __('Erreur inconnue', 'smartaicategory-ai-classifier')));
                    }
                })
                .fail(function () {
                    window.alert(__('Erreur AJAX', 'smartaicategory-ai-classifier'));
                });
        });

        /* Pondérations : préférences, filtres et pagination. */
        function weightRows() {
            return $('.smart_ai_category_classifier-weight-row');
        }

        function paginateWeights() {
            const rows = weightRows();
            const filtered = rows.filter('[data-filtered="1"]');
            const size = parseInt(field('page-size').val(), 10);
            const pageSize = size > 0 ? size : Math.max(1, filtered.length);
            const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
            currentPage = Math.max(1, Math.min(currentPage, totalPages));
            rows.hide();
            filtered.slice((currentPage - 1) * pageSize, currentPage * pageSize).show();
            /* translators: %1$s: current page; %2$s: total number of pages. */
            field('page-info').text(__('Page %1$s / %2$s', 'smartaicategory-ai-classifier')
                .replace('%1$s', String(currentPage)).replace('%2$s', String(totalPages)));
        }

        function filterWeights() {
            const searchField = field('weight-search');
            if (!searchField.length) {
                return;
            }
            const search = String(searchField.val() || '').toLowerCase();
            const mode = field('weight-filter').val();
            const hideZero = field('hide-zero').is(':checked');
            let count = 0;
            weightRows().each(function () {
                const row = $(this);
                const weight = parseInt(row.data('weight'), 10) || 0;
                const visible = (!search || row.text().toLowerCase().indexOf(search) !== -1) &&
                    ((mode !== 'used' && mode !== 'weighted') || weight > 0) &&
                    (mode !== 'important' || weight >= 50) && (mode !== 'empty' || weight === 0) &&
                    (!hideZero || weight !== 0);
                row.data('filtered', visible).attr('data-filtered', visible ? '1' : '0');
                if (visible) {
                    count++;
                }
            });
            /* translators: %s: number of categories matching the filters. */
            field('weight-count').text(__('%s catégories affichées', 'smartaicategory-ai-classifier').replace('%s', String(count)));
        }

        function refreshFilters() {
            currentPage = 1;
            filterWeights();
            paginateWeights();
        }

        field('prev-page').on('click', function (event) {
            event.preventDefault();
            currentPage--;
            paginateWeights();
        });
        field('next-page').on('click', function (event) {
            event.preventDefault();
            currentPage++;
            paginateWeights();
        });
        field('hide-zero').on('change', function () {
            storePreference('hide_zero', this.checked);
            refreshFilters();
        });
        field('weight-search').on('input', function () {
            storePreference('weight_search', $(this).val());
            refreshFilters();
        });
        field('weight-filter').on('change', function () {
            storePreference('weight_filter', $(this).val());
            refreshFilters();
        });
        field('page-size').on('change', function () {
            storePreference('page_size', $(this).val());
            currentPage = 1;
            paginateWeights();
        });
        field('weight-reset-btn').on('click', function (event) {
            event.preventDefault();
            ['weight_search', 'weight_filter', 'page_size', 'hide_zero'].forEach(function (key) {
                storePreference(key, null);
            });
            field('weight-search').val('');
            field('weight-filter').val('all');
            field('hide-zero').prop('checked', false);
            refreshFilters();
        });
        $(document).on('input', '.smart_ai_category_classifier-weight-row input', function () {
            const row = $(this).closest('tr');
            const weight = parseInt(this.value, 10) || 0;
            row.data('weight', weight).attr('data-weight', weight);
            row.toggleClass('smart_ai_category_classifier-has-weight', weight > 0);
            const badge = row.find('.smart_ai_category_classifier-weight-badge');
            if (weight > 0) {
                if (badge.length) {
                    badge.text(String(weight));
                } else {
                    row.find('td').first().find('strong').after(
                        $('<span>', {
                            'class': 'smart_ai_category_classifier-weight-badge',
                            text: String(weight)
                        })
                    );
                }
            } else {
                badge.remove();
            }
            if (field('hide-zero').is(':checked') || field('weight-filter').val() !== 'all') {
                filterWeights();
                paginateWeights();
            }
        });
        $(document).on('change blur', '.smart_ai_category_classifier-weight-row input', function () {
            const weight = Math.max(0, Math.min(100, parseInt(this.value, 10) || 0));
            this.value = String(weight);
            const row = $(this).closest('tr');
            row.data('weight', weight).attr('data-weight', weight);
            if (field('hide-zero').is(':checked') || field('weight-filter').val() !== 'all') {
                refreshFilters();
            }
        });

        filterWeights();
        paginateWeights();
    });
})(jQuery);
