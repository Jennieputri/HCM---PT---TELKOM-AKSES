(function ()
{
    var flashAlert = document.getElementById('flash-alert');

    if (! flashAlert)
    {
        return;
    }

    var messages = JSON.parse(flashAlert.dataset.messages);

    if (flashAlert.dataset.display === 'toast')
    {
        showSuccessToast(messages[0]);

        return;
    }

    showAlert(flashAlert.dataset.type, flashAlert.dataset.title, messages);
})();
