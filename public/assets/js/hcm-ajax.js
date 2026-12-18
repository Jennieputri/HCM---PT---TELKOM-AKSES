$.ajaxSetup(
{
    headers:
    {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});

$(document).ajaxError(function (event, xhr)
{
    if (xhr.status === 401 || xhr.status === 419)
    {
        window.location.reload();
    }
});

$.extend(true, DataTable.defaults,
{
    serverSide: true,
    processing: true,
    pageLength: 10,
    lengthMenu: [10, 25, 50, 100],
    language:
    {
        search: '',
        searchPlaceholder: 'Cari di sini',
        lengthMenu: 'Tampilkan _MENU_ baris',
        info: 'Data _START_ sampai _END_ dari _TOTAL_',
        infoEmpty: 'Tidak ada data',
        infoFiltered: '(dari semua _MAX_ data)',
        zeroRecords: 'Data tidak ditemukan. Coba kata atau filter lain.',
        emptyTable: 'Belum ada data',
        processing: 'Memuat data',
        paginate:
        {
            first: '«',
            previous: '‹',
            next: '›',
            last: '»'
        }
    }
});

$.fn.select2.defaults.set('theme', 'bootstrap-5');
$.fn.select2.defaults.set('language', 'id');
$.fn.select2.defaults.set('width', '100%');

var SEARCHABLE_OPTION_THRESHOLD = 8;

function initSelect2($scope)
{
    $scope.find('select.form-select')
        .not('.select2-hidden-accessible')
        .not('[data-select2-manual]')
        .each(function ()
        {
            var $select = $(this);
            var $modal = $select.closest('.modal');
            var hasManyOptions = $select.find('option').length > SEARCHABLE_OPTION_THRESHOLD;
            var $emptyOption = $select.find('option[value=""]').first();

            $select.select2(
            {
                dropdownParent: $modal.length ? $modal : $(document.body),
                minimumResultsForSearch: hasManyOptions ? 0 : Infinity,
                placeholder: $emptyOption.text() || 'Pilih salah satu',
                allowClear: $emptyOption.length > 0
            });
        });
}

function refreshSelect2($scope)
{
    $scope.find('select.select2-hidden-accessible').trigger('change.select2');
}

flatpickr.localize(flatpickr.l10ns.id);

var DATEPICKER_OPTIONS =
{
    dateFormat: 'Y-m-d',
    altInput: true,
    altFormat: 'j F Y',
    altInputClass: 'form-control datepicker-input',
    allowInput: true,
    disableMobile: true,
    monthSelectorType: 'static'
};

function initDatepickers($scope)
{
    $scope.find('input[type="date"]').each(function ()
    {
        var isInsideModal = $(this).closest('.modal').length > 0;

        $(this).attr('data-datepicker', '');
        $(this).attr('placeholder', $(this).attr('placeholder') || 'Pilih tanggal');
        flatpickr(this, $.extend({}, DATEPICKER_OPTIONS, { static: isInsideModal }));
        this._flatpickr.altInput.setAttribute('aria-label', $('label[for="' + this.id + '"]').text().trim());
    });
}

function refreshDatepickers($scope)
{
    $scope.find('input[data-datepicker]').each(function ()
    {
        this._flatpickr.setDate(this.value || null, false);
    });
}

$(document).on('reset', 'form', function ()
{
    $(this).find('input[data-datepicker]').each(function ()
    {
        this._flatpickr.clear(false);
    });
});

function refreshFormControls($scope)
{
    refreshSelect2($scope);
    refreshDatepickers($scope);
}

function translateSkipLinks()
{
    $('.skip-links .skip-link').eq(0).text('Langsung ke isi halaman');
    $('.skip-links .skip-link').eq(1).text('Langsung ke menu');
}

$(function ()
{
    initSelect2($(document.body));
    initDatepickers($(document.body));
    translateSkipLinks();
});

$(document).on('init.dt', function (event, settings)
{
    $(settings.nTableWrapper).find('.dt-length select').select2(
    {
        width: 'auto',
        dropdownAutoWidth: true,
        minimumResultsForSearch: Infinity
    });
});

var dateFormatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
var dateTimeFormatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

function createActionButton(buttonClass, iconName, label)
{
    return $('<button type="button" class="btn btn-icon btn-table-action"></button>')
        .addClass(buttonClass)
        .attr({ 'aria-label': label, title: label })
        .append($('<i aria-hidden="true"></i>').addClass('bi bi-' + iconName));
}

function renderTableActions(actionButtons)
{
    return $('<div class="table-actions"></div>').append(actionButtons)[0].outerHTML;
}

function renderDetailButton()
{
    return renderTableActions([createActionButton('btn-detail', 'eye', 'Lihat detail')]);
}

function renderActionButtons()
{
    return renderTableActions(
    [
        createActionButton('btn-detail', 'eye', 'Lihat detail'),
        createActionButton('btn-edit', 'pencil', 'Ubah data'),
        createActionButton('btn-delete is-danger', 'trash', 'Hapus data')
    ]);
}

function renderStatusPill(label, tone)
{
    return $('<span class="status-pill"></span>').addClass('is-' + tone).text(label)[0].outerHTML;
}

function parseDateValue(value)
{
    return new Date(String(value).replace(' ', 'T'));
}

function formatDate(value)
{
    return value ? dateFormatter.format(parseDateValue(value)) : '-';
}

function formatDateTime(value)
{
    return value ? dateTimeFormatter.format(parseDateValue(value)) : '-';
}

function renderDate(value, type)
{
    return type === 'display' ? formatDate(value) : value;
}

function renderDateTime(value, type)
{
    return type === 'display' ? formatDateTime(value) : value;
}

function readFilterValues($filterPanel)
{
    var filters = {};

    $filterPanel.find('[data-filter]').each(function ()
    {
        var value = $(this).val();

        if (value !== null && value !== '')
        {
            filters[$(this).attr('name')] = value;
        }
    });

    return filters;
}

function bindFilterPanel($filterPanel, onFilterChange)
{
    var $activeFilterCount = $('[data-filter-count="' + $filterPanel.attr('id') + '"]');
    var typingTimer = null;

    function showActiveFilterCount()
    {
        var activeFilterTotal = Object.keys(readFilterValues($filterPanel)).length;

        $activeFilterCount.text(activeFilterTotal).toggleClass('d-none', activeFilterTotal === 0);
    }

    function applyFilters()
    {
        showActiveFilterCount();
        onFilterChange();
    }

    showActiveFilterCount();

    $filterPanel.on('change', 'select[data-filter], input[data-datepicker][data-filter]', applyFilters);

    $filterPanel.on('input', 'input[type="search"][data-filter]', function ()
    {
        clearTimeout(typingTimer);
        typingTimer = setTimeout(applyFilters, 400);
    });

    $filterPanel.on('click', '[data-filter-reset]', function ()
    {
        $filterPanel.find('[data-filter]').val('');
        refreshFormControls($filterPanel);
        applyFilters();
    });
}

function filteredDataTableAjax(listUrl, $filterPanel)
{
    return {
        url: listUrl,
        type: 'POST',
        data: function (request)
        {
            request.filters = readFilterValues($filterPanel);
        }
    };
}

function appendDetailItems($list, detailItems)
{
    $.each(detailItems, function (index, detailItem)
    {
        var detailValue = detailItem[1];

        $list.append(
            $('<dt></dt>').text(detailItem[0]),
            $('<dd></dd>').text(detailValue === null || detailValue === undefined || detailValue === '' ? '-' : detailValue)
        );
    });
}

function showRecordDetail(title, detailItems, auditRecord)
{
    var $auditSection = $('#record-detail-audit');

    $('#record-detail-title').text(title);
    appendDetailItems($('#record-detail-list').empty(), detailItems);

    $auditSection.toggleClass('d-none', ! auditRecord);

    if (auditRecord)
    {
        appendDetailItems($('#record-detail-audit-list').empty(),
        [
            ['Dibuat oleh', auditRecord.created_by_label],
            ['Dibuat pada', formatDateTime(auditRecord.created_at)],
            ['Diubah oleh', auditRecord.updated_by_label],
            ['Diubah pada', formatDateTime(auditRecord.updated_at)]
        ]);
    }

    bootstrap.Offcanvas.getOrCreateInstance('#record-detail-panel').show();
}

function showMessage(message, type)
{
    if (type === 'success')
    {
        showSuccessToast(message);

        return;
    }

    showAlert(type, 'Gagal', [message]);
}

function readErrorMessage(xhr)
{
    if (xhr.responseJSON && xhr.responseJSON.message)
    {
        return xhr.responseJSON.message;
    }

    return 'Gagal diproses. Coba lagi.';
}

function clearFieldError($field)
{
    $field.removeClass('is-invalid').removeAttr('aria-invalid');
}

function clearFormErrors($form)
{
    clearFieldError($form.find('.is-invalid'));
    $form.find('.invalid-feedback').text('');
}

$(document).on('input change', '.is-invalid', function ()
{
    clearFieldError($(this));
});

function feedbackFor($field)
{
    var $container = $field.closest('.form-field');
    var $feedback = $container.find('.invalid-feedback');

    return $feedback.length ? $feedback : $('<div class="invalid-feedback"></div>').appendTo($container);
}

function focusField(field)
{
    if (! field._flatpickr)
    {
        $(field).trigger('focus');

        return;
    }

    field._flatpickr.altInput.focus();
    field._flatpickr.close();
}

function showFieldErrors(errors, $form)
{
    var messagesWithoutField = [];

    $.each(errors, function (fieldName, messages)
    {
        var $field = $form.find('[name="' + fieldName + '"]');

        if ($field.length === 0)
        {
            messagesWithoutField.push(messages[0]);

            return;
        }

        $field.addClass('is-invalid').attr('aria-invalid', 'true');
        feedbackFor($field).text(messages[0]);
    });

    var firstInvalidField = $form.find('.is-invalid').get(0);

    if (firstInvalidField)
    {
        focusField(firstInvalidField);
    }

    if (messagesWithoutField.length > 0)
    {
        showAlert('error', 'Gagal', messagesWithoutField);
    }
}

function decreaseMenuBadge(badgeSelector)
{
    var $badge = $(badgeSelector);
    var remainingTotal = Number($badge.text()) - 1;

    if (remainingTotal > 0)
    {
        $badge.text(remainingTotal);

        return;
    }

    $badge.remove();
}

function showFormErrors(xhr, $form)
{
    if (xhr.status !== 422 || ! (xhr.responseJSON && xhr.responseJSON.errors))
    {
        showMessage(readErrorMessage(xhr), 'error');

        return;
    }

    showFieldErrors(xhr.responseJSON.errors, $form);
}
