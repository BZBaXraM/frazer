(function () {
    'use strict';
    if (window.FlazerForms) return;
    function viewport() {
        var height = window.visualViewport ? window.visualViewport.height : window.innerHeight;
        document.documentElement.style.setProperty('--flazer-viewport-height', Math.round(height) + 'px');
    }
    if (window.visualViewport) window.visualViewport.addEventListener('resize', viewport, {passive:true});
    window.addEventListener('resize', viewport, {passive:true});
    viewport();
    function schedule(form) {
        var now = form.querySelector('[name="now"]');
        if (!now) return;
        ['date', 'time'].forEach(function (name) {
            var field = form.querySelector('[name="' + name + '"]');
            field.disabled = now.checked;
            field.required = !now.checked;
        });
    }
    function clearErrors(form) {
        form.querySelectorAll('[data-field-error]').forEach(function (node) { node.textContent = ''; });
        form.querySelectorAll('[aria-invalid]').forEach(function (node) { node.removeAttribute('aria-invalid'); });
    }
    window.FlazerForms = { initialize: function () {
        document.querySelectorAll('form.flazer-form').forEach(schedule);
    }};
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.FlazerForms.initialize, {once:true});
    else window.FlazerForms.initialize();
    document.addEventListener('change', function (event) {
        var form = event.target.closest('form.flazer-form');
        if (form && event.target.name === 'now') schedule(form);
    });
    document.addEventListener('submit', async function (event) {
        var form = event.target;
        if (!form.matches('form.flazer-form')) return;
        event.preventDefault();
        if (form.dataset.sending === '1') return;
        clearErrors(form);
        var status = form.querySelector('.flazer-status');
        var data = new FormData(form);
        var buttons = Array.from(form.querySelectorAll('button[type="submit"]'));
        var controller = new AbortController();
        var timeout = setTimeout(function () { controller.abort(); }, 20000);
        form.dataset.sending = '1';
        buttons.forEach(function (button) { button.disabled = true; });
        status.classList.remove('is-success', 'is-error');
        status.textContent = form.dataset.sendingMessage;
        try {
            var response = await fetch(form.action, {
                method: 'POST', body: data, credentials: 'same-origin', signal: controller.signal,
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            var result = await response.json();
            if (!response.ok || typeof result.success !== 'boolean' || typeof result.message !== 'string') throw new Error('Invalid response');
            status.textContent = result.message;
            status.classList.add(result.success ? 'is-success' : 'is-error');
            if (result.success) { form.reset(); schedule(form); }
            else {
                var first;
                Object.keys(result.data || {}).forEach(function (name) {
                    var field = form.elements.namedItem(name);
                    var errorNode = Array.from(form.querySelectorAll('[data-field-error]')).find(function (node) { return node.dataset.fieldError === name; });
                    if (errorNode) errorNode.textContent = result.data[name];
                    if (field && field.setAttribute) {
                        field.setAttribute('aria-invalid', 'true');
                        if (!first && field.type !== 'hidden' && !field.disabled) first = field;
                    }
                });
                if (first) first.focus(); else status.focus();
            }
        } catch (error) {
            status.textContent = form.dataset.networkMessage;
            status.classList.add('is-error');
        } finally {
            clearTimeout(timeout);
            form.dataset.sending = '0';
            buttons.forEach(function (button) { button.disabled = false; });
        }
    });
}());
