$(function ()
{
    var $page = $('#absen-page');
    var $form = $('#absen-form');
    var $filterPanel = $('#absen-filter-panel');
    var $approvalModal = $('#absen-approval-modal');
    var isHcm = String($page.data('is-hcm')) === '1';
    var formModal = new bootstrap.Modal('#absen-form-modal');
    var deleteModal = new bootstrap.Modal('#absen-delete-modal');
    var approvalModal = new bootstrap.Modal('#absen-approval-modal');
    var statusTones = { Menunggu: 'warning', Disetujui: 'success', Ditolak: 'danger' };
    var jenisSections = { Cuti: '#absen-form-cuti', SPPD: '#absen-form-sppd', Sakit: '#absen-form-sakit' };
    var sppdEmployeeFields = ['nik', 'nama', 'position', 'kota_asal', 'kota_tujuan'];
    var formFieldsByJenis =
    {
        Cuti:
        {
            jenis_cuti: 'jenis_cuti',
            band: 'band',
            jabatan: 'jabatan',
            unit_kerja: 'unit_kerja',
            lama_cuti: 'lama_cuti',
            cuti_tanggal_mulai: 'tanggal_mulai',
            cuti_tanggal_selesai: 'tanggal_selesai',
            alamat_selama_cuti: 'alamat_selama_cuti',
            telepon_cuti: 'telepon_cuti',
            perjalanan_berangkat_mulai: 'perjalanan_berangkat_mulai',
            perjalanan_berangkat_selesai: 'perjalanan_berangkat_selesai',
            perjalanan_pulang_mulai: 'perjalanan_pulang_mulai',
            perjalanan_pulang_selesai: 'perjalanan_pulang_selesai',
            alasan_cuti: 'keterangan'
        },
        SPPD:
        {
            tanggal_surat: 'tanggal_surat',
            perihal_pekerjaan: 'keterangan',
            lokasi_pekerjaan: 'lokasi_pekerjaan',
            sppd_tanggal_mulai: 'tanggal_mulai',
            sppd_tanggal_selesai: 'tanggal_selesai'
        },
        Sakit:
        {
            tanggal_mulai: 'tanggal_mulai',
            tanggal_selesai: 'tanggal_selesai',
            keterangan: 'keterangan'
        }
    };
    var editedAbsenId = null;
    var absenIdToDelete = null;
    var approvalAbsen = null;
    var remainingLeaveDays = null;
    var leaveDaysOfEditedAbsen = 0;

    $('#absen-filter-status').val(new URLSearchParams(window.location.search).get('status') || '');
    refreshFormControls($filterPanel);

    var absenTable = $('#absen-table').DataTable(
    {
        ajax: filteredDataTableAjax($page.data('list-url'), $filterPanel),
        order: [[0, 'desc']],
        columns:
        [
            { data: null, orderable: false, render: renderRowNumber },
            { data: 'karyawan', render: DataTable.render.text() },
            { data: 'jenis', render: DataTable.render.text() },
            { data: 'tanggal_mulai', render: renderDate },
            { data: 'tanggal_selesai', render: renderDate },
            { data: 'nomor_dokumen', render: DataTable.render.text() },
            { data: 'status', render: renderAbsenStatus },
            { data: null, orderable: false, className: 'text-end', render: renderAbsenActions }
        ]
    });

    bindFilterPanel($filterPanel, function ()
    {
        absenTable.ajax.reload();
    });

    function renderRowNumber(data, type, row, meta)
    {
        return meta.settings._iDisplayStart + meta.row + 1;
    }

    function renderAbsenStatus(status)
    {
        return renderStatusPill(status, statusTones[status] || 'secondary');
    }

    function renderAbsenActions(data, type, absen)
    {
        var isPending = absen.status === 'Menunggu';
        var actionButtons = [createActionButton('btn-detail', 'eye', 'Lihat detail')];

        if (Number(absen.has_surat_dokter) === 1)
        {
            actionButtons.push(createActionButton('btn-surat-dokter', 'file-earmark-medical', 'Unduh surat dokter'));
        }

        if (absen.status === 'Disetujui')
        {
            actionButtons.push(createActionButton('btn-download-pdf', 'file-earmark-pdf', 'Unduh PDF'));
        }

        if (isPending && isHcm)
        {
            actionButtons.push(createActionButton('btn-approval', 'pencil-square', 'Setujui atau tolak'));
        }

        if (isPending && ! isHcm)
        {
            actionButtons.push(
                createActionButton('btn-edit', 'pencil', 'Ubah data'),
                createActionButton('btn-delete is-danger', 'trash', 'Hapus data')
            );
        }

        return renderTableActions(actionButtons);
    }

    function rowData(button)
    {
        return absenTable.row($(button).closest('tr')).data();
    }

    function updateCutiDuration()
    {
        var startDate = Date.parse($('#cuti-mulai').val());
        var endDate = Date.parse($('#cuti-selesai').val());
        var isValidRange = ! Number.isNaN(startDate) && ! Number.isNaN(endDate) && endDate >= startDate;

        $('#cuti-lama').val(isValidRange ? Math.round((endDate - startDate) / 86400000) + 1 : '');
        showLeaveBalance();
    }

    function showLeaveBalance()
    {
        var currentYear = String(new Date().getFullYear());
        var isThisYear = ($('#cuti-mulai').val() || currentYear).startsWith(currentYear);
        var hasKnownBalance = $('#cuti-jenis').val() === 'Tahunan' && isThisYear && remainingLeaveDays !== null;
        var availableLeaveDays = remainingLeaveDays + leaveDaysOfEditedAbsen;
        var isOverBalance = hasKnownBalance && Number($('#cuti-lama').val()) > availableLeaveDays;
        var hint = 'Dihitung otomatis dari tanggal cuti.';

        if (hasKnownBalance)
        {
            hint = (isOverBalance ? 'Melebihi sisa cuti Anda, jadi tidak bisa diajukan. Sisa: ' : 'Sisa cuti Anda: ') + availableLeaveDays + ' hari.';
        }

        $('#cuti-sisa').text(hint).toggleClass('is-over', isOverBalance);
    }

    function isCurrentYearAnnualLeave(absen)
    {
        return absen.jenis === 'Cuti'
            && absen.jenis_cuti === 'Tahunan'
            && String(absen.tanggal_mulai).startsWith(String(new Date().getFullYear()));
    }

    function showJenisStep()
    {
        $('#cuti-jenis-wrapper').addClass('d-none');
        $('#absen-step-pilih, #absen-footer-pilih').removeClass('d-none');
        $('#absen-step-form, #absen-footer-form').addClass('d-none');
        $('#absen-form-cuti, #absen-form-sppd, #absen-form-sakit').addClass('d-none');
    }

    function showJenisForm(jenis)
    {
        $('#cuti-jenis-wrapper').toggleClass('d-none', jenis !== 'Cuti');
        $('#absen-step-pilih, #absen-footer-pilih').addClass('d-none');
        $('#absen-step-form, #absen-footer-form').removeClass('d-none');
        $('#absen-form-cuti, #absen-form-sppd, #absen-form-sakit').addClass('d-none');
        $(jenisSections[jenis]).removeClass('d-none');
        $('#absen-form-title').text('Ajukan ' + jenis);
    }

    function fillSppdEmployees(assignedEmployees)
    {
        $.each(assignedEmployees, function (rowIndex, employee)
        {
            $.each(sppdEmployeeFields, function (index, fieldName)
            {
                $form.find('[name="sppd_karyawan[' + rowIndex + '][' + fieldName + ']"]').val(employee[fieldName] || '');
            });
        });
    }

    function openFormModal(title, nomorDokumen)
    {
        $form[0].reset();
        clearFormErrors($form);
        refreshFormControls($form);
        showJenisStep();

        $('#absen-form-title').text(title);
        $('#absen-nomor-dokumen').val(nomorDokumen);
        $('#btn-absen-kembali').toggleClass('d-none', editedAbsenId !== null);
        showLeaveBalance();

        formModal.show();
    }

    function requestNomorDokumen()
    {
        return $.post($page.data('nomor-dokumen-url')).done(function (response)
        {
            remainingLeaveDays = response.sisa_cuti;
        });
    }

    $('#btn-add-absen').on('click', function ()
    {
        var $button = $(this).prop('disabled', true);

        editedAbsenId = null;
        leaveDaysOfEditedAbsen = 0;

        requestNomorDokumen()
            .done(function (response)
            {
                openFormModal('Ajukan Absen', response.nomor_dokumen);
            })
            .fail(function (xhr)
            {
                showMessage(readErrorMessage(xhr), 'error');
            })
            .always(function ()
            {
                $button.prop('disabled', false);
            });
    });

    $('#btn-absen-selanjutnya').on('click', function ()
    {
        var jenis = $('#absen-jenis').val();

        if (! jenis)
        {
            showFieldErrors({ jenis: ['Pilih jenis absen dulu.'] }, $form);

            return;
        }

        showJenisForm(jenis);
    });

    $('#btn-absen-kembali').on('click', function ()
    {
        clearFormErrors($form);
        showJenisStep();
        $('#absen-form-title').text('Ajukan Absen');
    });

    $form.on('change', '#cuti-mulai, #cuti-selesai', updateCutiDuration);
    $form.on('change', '#cuti-jenis', showLeaveBalance);

    $form.on('submit', function (event)
    {
        event.preventDefault();
        clearFormErrors($form);

        var formData = new FormData($form[0]);
        var $submitButton = $('#btn-absen-ajukan').prop('disabled', true);

        if (editedAbsenId !== null)
        {
            formData.append('id', editedAbsenId);
        }

        $.ajax(
        {
            url: $page.data('save-url'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false
        })
            .done(function (response)
            {
                formModal.hide();
                editedAbsenId = null;
                showMessage(response.message, 'success');
                absenTable.ajax.reload(null, false);
            })
            .fail(function (xhr)
            {
                showFormErrors(xhr, $form);
            })
            .always(function ()
            {
                $submitButton.prop('disabled', false);
            });
    });

    function saveFile(fileBlob, fileName)
    {
        var fileUrl = URL.createObjectURL(fileBlob);
        var $downloadLink = $('<a></a>').attr({ href: fileUrl, download: fileName }).appendTo('body');

        $downloadLink.get(0).click();
        $downloadLink.remove();

        setTimeout(function ()
        {
            URL.revokeObjectURL(fileUrl);
        }, 1000);
    }

    function showDownloadError(xhr)
    {
        if (! (xhr.response instanceof Blob))
        {
            showMessage(readErrorMessage(xhr), 'error');
            return;
        }

        xhr.response.text().then(function (responseText)
        {
            try
            {
                xhr.responseJSON = JSON.parse(responseText);
            }
            catch (parseError)
            {
                xhr.responseJSON = null;
            }

            showMessage(readErrorMessage(xhr), 'error');
        });
    }

    function downloadDocument($button, documentUrl, fileName)
    {
        $button.prop('disabled', true);

        $.ajax(
        {
            url: documentUrl,
            method: 'GET',
            xhrFields: { responseType: 'blob' }
        })
            .done(function (documentBlob)
            {
                saveFile(documentBlob, fileName);
            })
            .fail(showDownloadError)
            .always(function ()
            {
                $button.prop('disabled', false);
            });
    }

    function documentUrl(urlName, absen)
    {
        return $page.data(urlName).replace('ABSEN_ID', encodeURIComponent(absen.id));
    }

    function downloadSuratDokter($button, absen)
    {
        downloadDocument($button, documentUrl('surat-dokter-url', absen), absen.nomor_dokumen + '-surat-dokter.' + absen.surat_dokter_extension);
    }

    $('#absen-table').on('click', '.btn-download-pdf', function ()
    {
        var absen = rowData(this);

        downloadDocument($(this), documentUrl('download-url', absen), absen.nomor_dokumen + '.pdf');
    });

    $('#absen-table').on('click', '.btn-surat-dokter', function ()
    {
        downloadSuratDokter($(this), rowData(this));
    });

    function buildDetailItems(absen)
    {
        var detailItems =
        [
            ['Karyawan', absen.karyawan],
            ['Jenis Absen', absen.jenis],
            ['Tanggal Mulai', formatDate(absen.tanggal_mulai)],
            ['Tanggal Selesai', formatDate(absen.tanggal_selesai)],
            ['Nomor Dokumen', absen.nomor_dokumen],
            ['Keterangan', absen.keterangan],
            ['Status', absen.status]
        ];

        if (absen.jenis === 'Cuti')
        {
            detailItems.splice(2, 0,
                ['Jenis Cuti', absen.jenis_cuti],
                ['Lama Cuti', absen.lama_cuti ? absen.lama_cuti + ' hari' : null],
                ['Band', absen.band],
                ['Jabatan', absen.jabatan],
                ['Unit Kerja', absen.unit_kerja]
            );
        }

        if (absen.jenis === 'SPPD')
        {
            var assignedNames = JSON.parse(absen.sppd_karyawan || '[]').map(function (employee)
            {
                return employee.nama;
            });

            detailItems.splice(2, 0,
                ['Tanggal Surat', formatDate(absen.tanggal_surat)],
                ['Lokasi Tugas', absen.lokasi_pekerjaan],
                ['Karyawan yang Bertugas', assignedNames.join(', ')]
            );
        }

        if (absen.keterangan_admin)
        {
            detailItems.push(['Catatan HCM', absen.keterangan_admin]);
        }

        return detailItems;
    }

    $('#absen-table').on('click', '.btn-detail', function ()
    {
        var absen = rowData(this);

        showRecordDetail(absen.nomor_dokumen, buildDetailItems(absen),
        {
            created_by_label: absen.karyawan,
            created_at: absen.created_at,
            updated_by_label: absen.diproses_oleh || absen.karyawan,
            updated_at: absen.updated_at
        });
    });

    $('#absen-table').on('click', '.btn-edit', function ()
    {
        var absen = rowData(this);

        if (! absen || absen.status !== 'Menunggu')
        {
            return;
        }

        editedAbsenId = absen.id;
        leaveDaysOfEditedAbsen = isCurrentYearAnnualLeave(absen) ? Number(absen.lama_cuti) : 0;
        openFormModal('Ubah Absen', absen.nomor_dokumen);

        $('#absen-jenis').val(absen.jenis);

        $.each(formFieldsByJenis[absen.jenis], function (formFieldName, columnName)
        {
            $form.find('[name="' + formFieldName + '"]').val(absen[columnName] || '');
        });

        if (absen.jenis === 'SPPD')
        {
            fillSppdEmployees(JSON.parse(absen.sppd_karyawan || '[]'));
        }

        refreshFormControls($form);
        showLeaveBalance();
        showJenisForm(absen.jenis);

        if (absen.jenis === 'Cuti')
        {
            requestNomorDokumen().done(showLeaveBalance);
        }
    });

    $('#absen-table').on('click', '.btn-delete', function ()
    {
        var absen = rowData(this);

        if (! absen || absen.status !== 'Menunggu')
        {
            return;
        }

        absenIdToDelete = absen.id;
        $('#absen-delete-name').text(absen.nomor_dokumen);

        deleteModal.show();
    });

    $('#btn-confirm-delete-absen').on('click', function ()
    {
        if (absenIdToDelete === null)
        {
            return;
        }

        var $button = $(this).prop('disabled', true);

        $.post($page.data('delete-url'), { id: absenIdToDelete })
            .done(function (response)
            {
                deleteModal.hide();
                absenIdToDelete = null;
                showMessage(response.message, 'success');
                absenTable.ajax.reload(null, false);
            })
            .fail(function (xhr)
            {
                showMessage(readErrorMessage(xhr), 'error');
            })
            .always(function ()
            {
                $button.prop('disabled', false);
            });
    });

    $('#absen-table').on('click', '.btn-approval', function ()
    {
        var absen = rowData(this);

        if (! absen || absen.status !== 'Menunggu')
        {
            return;
        }

        approvalAbsen = absen;
        clearFormErrors($approvalModal);
        appendDetailItems($('#absen-approval-summary').empty(), buildDetailItems(absen));
        $('#btn-approval-surat-dokter').toggleClass('d-none', Number(absen.has_surat_dokter) !== 1);

        approvalModal.show();
    });

    function processApproval(decisionUrl)
    {
        var $keterangan = $('#absen-approval-keterangan');
        var keteranganAdmin = String($keterangan.val() || '').trim();

        if (approvalAbsen === null)
        {
            return;
        }

        if (! keteranganAdmin)
        {
            showFieldErrors({ keterangan_admin: ['Isi catatan dulu, baru setujui atau tolak.'] }, $approvalModal);

            return;
        }

        var $decisionButtons = $('#btn-absen-setujui, #btn-absen-tolak').prop('disabled', true);

        $.post(decisionUrl, { id: approvalAbsen.id, keterangan_admin: keteranganAdmin })
            .done(function (response)
            {
                approvalModal.hide();
                decreaseMenuBadge('#menu-badge-absen');
                showMessage(response.message, 'success');
                absenTable.ajax.reload(null, false);
            })
            .fail(function (xhr)
            {
                showMessage(readErrorMessage(xhr), 'error');
            })
            .always(function ()
            {
                $decisionButtons.prop('disabled', false);
            });
    }

    $('#btn-absen-setujui').on('click', function ()
    {
        processApproval($page.data('approve-url'));
    });

    $('#btn-absen-tolak').on('click', function ()
    {
        processApproval($page.data('reject-url'));
    });

    $('#btn-approval-surat-dokter').on('click', function ()
    {
        downloadSuratDokter($(this), approvalAbsen);
    });

    $approvalModal.on('hidden.bs.modal', function ()
    {
        approvalAbsen = null;
        $('#absen-approval-keterangan').val('');
    });
});
