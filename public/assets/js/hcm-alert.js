var alertIconNames = { success: 'bi-check-circle', error: 'bi-exclamation-circle' };

function alertOptions(type, title, popupClass)
{
    return {
        icon: type,
        iconHtml: '<i class="bi ' + alertIconNames[type] + '" aria-hidden="true"></i>',
        titleText: title,
        buttonsStyling: false,
        showClass: { popup: 'hcm-alert-show', icon: '' },
        hideClass: { popup: 'hcm-alert-hide' },
        customClass:
        {
            popup: popupClass,
            icon: 'hcm-alert-icon',
            title: 'hcm-alert-title',
            htmlContainer: 'hcm-alert-text',
            actions: 'hcm-alert-actions',
            confirmButton: 'hcm-alert-button'
        }
    };
}

function showAlert(type, title, messages)
{
    var messageList = document.createElement('div');

    messages.forEach(function (message)
    {
        var messageLine = document.createElement('div');

        messageLine.textContent = message;
        messageList.appendChild(messageLine);
    });

    Swal.fire(Object.assign(alertOptions(type, title, 'hcm-alert'),
    {
        html: messageList,
        target: document.querySelector('.modal.show') || 'body',
        confirmButtonText: 'Mengerti'
    }));
}

function showSuccessToast(message)
{
    Swal.fire(Object.assign(alertOptions('success', message, 'hcm-toast'),
    {
        toast: true,
        position: 'top-end',
        timer: 4500,
        showConfirmButton: false,
        showCloseButton: true,
        closeButtonAriaLabel: 'Tutup pemberitahuan',
        didOpen: function (toast)
        {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
    }));
}
