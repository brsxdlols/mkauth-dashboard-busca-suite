(function () {
    'use strict';
    let modal, frame, previousFocus;
    function createModal() {
        modal = document.createElement('dialog');
        modal.className = 'mka-contract-document-modal';
        modal.setAttribute('aria-label', 'Visualizar contrato cadastrado');
        modal.innerHTML = '<div class="mka-contract-modal-heading"><strong>Contrato</strong><button type="button" aria-label="Fechar contrato">Fechar ×</button></div><iframe title="Visualização do contrato"></iframe>';
        document.body.appendChild(modal);
        frame = modal.querySelector('iframe');
        modal.querySelector('button').addEventListener('click', () => modal.close());
        modal.addEventListener('close', () => { frame.src = 'about:blank'; if (previousFocus) previousFocus.focus(); });
        modal.addEventListener('click', event => { if (event.target === modal) { const box = modal.getBoundingClientRect(); if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) modal.close(); } });
    }
    document.addEventListener('click', function (event) {
        const link = event.target.closest && event.target.closest('[data-contract-preview]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0 || !window.HTMLDialogElement) return;
        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin || url.pathname !== '/admin/addons/contratos/visualizar.php') return;
        event.preventDefault();
        if (!modal) createModal();
        previousFocus = link; frame.src = url.href; modal.showModal();
    });
}());
