import $ from 'jquery';

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
const adminContent = '#admin-content';

const showAdminMessage = (message, isError = false) => {
    const classes = isError
        ? 'bg-red-50 border-red-300 text-red-800'
        : 'bg-emerald-50 border-emerald-300 text-emerald-900';
    const $message = $('<div>', {
        class: `admin-ajax-message p-4 rounded-xl border text-sm font-medium ${classes}`,
        text: message,
        role: 'status',
    });

    $(`${adminContent} .admin-ajax-message`).remove();
    $(adminContent).prepend($message);
};

const refreshAdminContent = (force = false, successMessage = '') => {
    if (document.visibilityState !== 'visible' || document.querySelector('[data-admin-submitting="true"]') || (!force && $(adminContent).find(':focus').length)) {
        return;
    }

    $.ajax({
        url: window.location.href,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        cache: false,
    }).done((html) => {
        const $page = $('<div>').append($.parseHTML(html, document, false));
        const $newContent = $page.find(adminContent).first();

        if ($newContent.length) {
            const $serviceCard = $(adminContent).find('#service-control-card').detach();
            $newContent.find('#service-control-card').remove();
            $(adminContent).html($newContent.html());
            if ($serviceCard.length) {
                $(adminContent).prepend($serviceCard);
            }
            if (successMessage) {
                showAdminMessage(successMessage);
            }
        }
    });
};

$(document).on('submit', 'form[method="POST"], form[method="post"]', function (event) {
    const form = this;
    if (form.id === 'service-switch-form' || form.action.includes('/logout')) {
        return;
    }
    const method = $(form).find('input[name="_method"]').val() || form.method || 'POST';
    const action = new URL(form.action, window.location.href);

    if (action.origin !== window.location.origin || ['GET', 'DIALOG'].includes(method.toUpperCase())) {
        return;
    }

    event.preventDefault();
    if (form.dataset.adminSubmitting === 'true') {
        return;
    }

    form.dataset.adminSubmitting = 'true';
    const $submitters = $(form).find(':submit').prop('disabled', true);
    const formData = new FormData(form);
    formData.set('_token', csrfToken);

    $.ajax({
        url: action.href,
        method: method.toUpperCase(),
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
            Accept: 'application/json',
        },
    }).done((response) => {
        if (response.redirect) {
            window.location.assign(response.redirect);
            return;
        }
        refreshAdminContent(true, response.message || response.status || 'Perubahan berhasil disimpan.');
    }).fail((xhr) => {
        const response = xhr.responseJSON;
        const validationMessages = response?.errors ? Object.values(response.errors).flat() : [];
        showAdminMessage(validationMessages.join(' ') || response?.message || 'Permintaan gagal diproses. Silakan coba lagi.', true);
    }).always(() => {
        delete form.dataset.adminSubmitting;
        $submitters.prop('disabled', false);
    });
});

if (document.querySelector('body.min-h-screen')) {
    window.setInterval(refreshAdminContent, 60_000);
}
