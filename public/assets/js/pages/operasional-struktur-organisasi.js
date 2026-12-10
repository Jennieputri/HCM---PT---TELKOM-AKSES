var MAX_PHOTO_PREVIEW_BYTES = 5 * 1024 * 1024;

function memberMatches(memberCard, keyword)
{
    var searchableText = [memberCard.dataset.nama, memberCard.dataset.jabatan, memberCard.dataset.subUnit].join(' ');

    return searchableText.toLowerCase().includes(keyword);
}

function hideWithoutMatches($groups)
{
    $groups.each(function ()
    {
        var hasMatch = $(this).find('.kartu-karyawan:not(.d-none)').length > 0;

        $(this).toggleClass('d-none', ! hasMatch);
    });
}

function filterMemberCards(searchText)
{
    var keyword = searchText.toLowerCase().trim();
    var $chart = $('#struktur-bagan');
    var $memberCards = $chart.find('.kartu-karyawan');

    $chart.find('.d-none').removeClass('d-none');
    $chart.toggleClass('is-searching', keyword !== '');

    if (keyword === '')
    {
        $('#struktur-search-status').text('');

        return;
    }

    var $hiddenCards = $memberCards.filter(function ()
    {
        return ! memberMatches(this, keyword);
    });

    $hiddenCards.addClass('d-none');
    hideWithoutMatches($chart.find('.struktur-pimpinan, .struktur-tim, .struktur-divisi'));
    $('#struktur-search-status').text(($memberCards.length - $hiddenCards.length) + ' karyawan ditemukan');
}

function showMemberDetail(memberCard)
{
    showRecordDetail(memberCard.dataset.nama,
    [
        ['Jabatan', memberCard.dataset.jabatan],
        ['Sub Unit', memberCard.dataset.subUnit]
    ]);
}

function previewMemberPhoto(photoInput)
{
    var selectedFile = photoInput.files[0];

    if (!selectedFile)
    {
        return;
    }

    if (!selectedFile.type.startsWith('image/') || selectedFile.size > MAX_PHOTO_PREVIEW_BYTES)
    {
        showMessage('Pilih file gambar. Paling besar 5 MB.', 'error');
        photoInput.value = '';

        return;
    }

    var photoPreview = photoInput.closest('.kartu-karyawan').querySelector('.foto-preview');
    var fileReader = new FileReader();

    fileReader.onload = function (event)
    {
        photoPreview.src = event.target.result;
    };

    fileReader.readAsDataURL(selectedFile);
}

$(function ()
{
    $('#cari-struktur').on('input', function ()
    {
        filterMemberCards(this.value);
    });

    $('.karyawan-nama').on('click', function ()
    {
        showMemberDetail(this.closest('.kartu-karyawan'));
    });

    $('.foto-input').on('change', function ()
    {
        previewMemberPhoto(this);
    });
});
