(function (wp) {
    'use strict';

    const el = wp.element.createElement;
    const useState = wp.element.useState;
    const __ = wp.i18n && wp.i18n.__ ? wp.i18n.__ : (text) => text;
    const config = window.smart_ai_category_classifierEditor || {};
    const Panel = (wp.editor && wp.editor.PluginDocumentSettingPanel) ||
        (wp.editPost && wp.editPost.PluginDocumentSettingPanel);

    const providers = {
        openai: 'OpenAI', openrouter: 'OpenRouter', anthropic: 'Anthropic',
        gemini: 'Gemini', mistral: 'Mistral', ollama: 'Ollama'
    };
    const models = {
        openai: ['gpt-4o', 'gpt-4o-mini', 'gpt-4.1', 'gpt-4.1-mini', 'o3', 'o4-mini'],
        openrouter: ['openai/gpt-4o-mini', 'openai/gpt-4o', 'anthropic/claude-sonnet-4', 'google/gemini-2.5-flash'],
        mistral: ['mistral-large-latest', 'mistral-medium-latest', 'ministral-8b-latest', 'ministral-3b-latest'],
        anthropic: ['claude-sonnet-4', 'claude-opus-4'],
        gemini: ['gemini-2.5-flash', 'gemini-2.5-pro'],
        ollama: ['llama3.1', 'mistral', 'phi3', 'qwen2.5']
    };

    function knownProvider(value) {
        return typeof value === 'string' && Object.prototype.hasOwnProperty.call(models, value);
    }

    function display(value) {
        if (Array.isArray(value)) {
            value = value.filter((item) => typeof item === 'string' || typeof item === 'number').join(', ');
        }
        return (typeof value === 'string' && value !== '') || typeof value === 'number' ? String(value) : '-';
    }

    function EditorPanel() {
        const initialProvider = knownProvider(config.provider) ? config.provider : 'openai';
        const initialModel = (!config.provider || config.provider === initialProvider) &&
            typeof config.model === 'string' && config.model !== '' ? config.model :
            (initialProvider === 'openai' ? 'gpt-4o-mini' : models[initialProvider][0]);
        const [provider, setProvider] = useState(initialProvider);
        const [model, setModel] = useState(initialModel);
        const [status, setStatus] = useState(config.status || {});
        const [loading, setLoading] = useState(false);
        const [progress, setProgress] = useState(0);
        const choices = provider === initialProvider && !models[provider].includes(initialModel) ?
            models[provider].concat(initialModel) : models[provider];
        const confidence = display(status.confidence);
        const confidenceNumber = parseInt(confidence, 10);
        const labelStyle = { display: 'block', fontWeight: '600', marginBottom: '6px' };

        async function classify() {
            if (loading) {
                return;
            }
            const editor = wp.data.select('core/editor');
            const postId = Number(editor && editor.getCurrentPostId());
            if (!Number.isSafeInteger(postId) || postId <= 0 || !config.nonce || !config.ajaxUrl) {
                window.alert(__('Classification indisponible. Rechargez l’éditeur puis réessayez.', 'smartaicategory-ai-classifier'));
                return;
            }
            setLoading(true);
            setProgress(0);
            let timer;
            try {
                const url = new URL(config.ajaxUrl, window.location.href);
                if (url.origin !== window.location.origin) {
                    throw new Error();
                }
                const formData = new FormData();
                formData.append('action', 'smart_ai_category_classifier_classify_post');
                formData.append('nonce', config.nonce);
                formData.append('post_id', String(postId));
                formData.append('provider', provider);
                formData.append('model', model);
                timer = window.setInterval(() => setProgress((current) => Math.min(current + 10, 90)), 400);
                const response = await window.fetch(url.href, {
                    method: 'POST', body: formData, credentials: 'same-origin', mode: 'same-origin'
                });
                const result = await response.json();
                const data = result && result.data;
                if (!response.ok || !result || result.success !== true || !data || typeof data !== 'object') {
                    const message = typeof data === 'string' ? data : data && data.message;
                    window.alert(typeof message === 'string' && message ? message : __('Erreur de classification', 'smartaicategory-ai-classifier'));
                    return;
                }
                setProgress(100);
                setStatus({
                    confidence: data.confidence, categories: data.categories, lastRun: data.last_run,
                    provider: data.provider, model: data.model, source: 'ai'
                });
            } catch (error) {
                window.alert(__('Erreur AJAX', 'smartaicategory-ai-classifier'));
            } finally {
                window.clearInterval(timer);
                setLoading(false);
            }
        }

        return el(Panel, {
            name: 'smart_ai_category_classifier-panel',
            title: __('Classification IA', 'smartaicategory-ai-classifier')
        },
            el('label', { htmlFor: 'smaraica-editor-provider', style: labelStyle }, __('Fournisseur', 'smartaicategory-ai-classifier')),
            el('select', {
                id: 'smaraica-editor-provider', value: provider, disabled: loading,
                style: { width: '100%', marginBottom: '12px' },
                onChange: (event) => {
                    const selected = event.target.value;
                    if (knownProvider(selected)) {
                        setProvider(selected);
                        setModel(models[selected][0]);
                    }
                }
            }, Object.keys(providers).map((key) => el('option', { key: key, value: key }, providers[key]))),
            el('label', { htmlFor: 'smaraica-editor-model', style: labelStyle }, __('Modèle', 'smartaicategory-ai-classifier')),
            el('select', {
                id: 'smaraica-editor-model', value: model, disabled: loading,
                style: { width: '100%', marginBottom: '20px' },
                onChange: (event) => {
                    if (choices.includes(event.target.value)) {
                        setModel(event.target.value);
                    }
                }
            }, choices.map((item) => el('option', { key: item, value: item }, item))),
            el('hr'),
            el('h4', null, __('Dernière classification', 'smartaicategory-ai-classifier')),
            el('p', null, __('Source :', 'smartaicategory-ai-classifier'), ' ', display(status.source)),
            el('p', null, __('Fournisseur utilisé :', 'smartaicategory-ai-classifier'), ' ', display(status.provider)),
            el('p', null, __('Modèle utilisé :', 'smartaicategory-ai-classifier'), ' ', display(status.model)),
            el('p', { style: { color: confidenceNumber >= 90 ? '#00a32a' : confidenceNumber >= 70 ? '#dba617' : '#d63638', fontWeight: '600' } },
                __('Confiance :', 'smartaicategory-ai-classifier'), ' ', confidence === '-' ? '-' : confidence + '%'),
            el('p', null, __('Catégories :', 'smartaicategory-ai-classifier'), ' ', display(status.categories)),
            el('p', null, __('Dernière exécution :', 'smartaicategory-ai-classifier'), ' ', display(status.lastRun)),
            loading && el('div', { style: { marginTop: '15px', marginBottom: '12px' } },
                el('div', { style: { marginBottom: '6px', fontSize: '12px' } }, __('Classification :', 'smartaicategory-ai-classifier'), ' ', progress, '%'),
                el('div', { style: { width: '100%', height: '8px', background: '#dcdcde', borderRadius: '4px', overflow: 'hidden' } },
                    el('div', { style: { width: progress + '%', height: '100%', background: '#2271b1', transition: 'width 0.3s ease' } })),
                el('p', { role: 'status', style: { marginTop: '8px', color: '#2271b1', fontWeight: '600' } }, __('Analyse IA en cours...', 'smartaicategory-ai-classifier'))),
            el('button', {
                type: 'button', className: 'components-button is-primary', disabled: loading,
                style: { width: '100%', marginTop: '10px' }, onClick: classify
            }, loading ? __('Classification en cours...', 'smartaicategory-ai-classifier') : __('Classifier maintenant', 'smartaicategory-ai-classifier'))
        );
    }

    if (Panel) {
        wp.plugins.registerPlugin('smart-ai-category-classifier-panel', { render: EditorPanel });
    }
})(window.wp);
