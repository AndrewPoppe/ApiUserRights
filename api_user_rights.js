/* global API_USER_RIGHTS, Swal, bootstrap */

API_USER_RIGHTS.users = {};

API_USER_RIGHTS.escapeHtml = function (value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

API_USER_RIGHTS.escapeRegex = function (value) {
    return String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

API_USER_RIGHTS.isOk = function (response) {
    return !!response && response.status === 'ok';
}

API_USER_RIGHTS.showError = function (title, messages) {
    // Messages from the server are already HTML-escaped
    Swal.fire({
        title: title,
        html: (messages || []).join('<br>'),
        icon: 'error',
        confirmButtonText: API_USER_RIGHTS.tt('ok'),
    });
}

API_USER_RIGHTS.userLabel = function (username, name) {
    const esc = API_USER_RIGHTS.escapeHtml;
    return `<strong>${esc(username)}</strong>` + (name ? ` (${esc(name)})` : '');
}

API_USER_RIGHTS.saveSnapshot = function () {
    API_USER_RIGHTS.ajax('saveApiUserRightsSnapshot', {})
        .then(response => {
            if (!API_USER_RIGHTS.isOk(response)) {
                API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error_saving_snapshot'));
                return;
            }
            $('#snapshotModalLink').text(response.tstext);
        })
        .catch(error => {
            console.error(error);
            API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error_saving_snapshot'));
        });
}

API_USER_RIGHTS.openSnapshotModal = function () {
    if ($.fn.dataTable.isDataTable('#api_user_rights_snapshots')) {
        $('#api_user_rights_snapshots').DataTable().destroy();
    }
    API_USER_RIGHTS.ajax('getSnapshotsInfo')
        .then(response => {
            if (!API_USER_RIGHTS.isOk(response)) {
                API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error_getting_snapshots'));
                return;
            }

            $('#api_user_rights_snapshots').DataTable({
                data: response.snapshots,
                columns: [
                    {
                        data: function (row, type) {
                            // Sort on the raw timestamp, display the formatted one
                            return type === 'display' ? API_USER_RIGHTS.escapeHtml(row['tsFormatted']) : row['ts'];
                        }
                    },
                    {
                        data: function (row, type) {
                            if (type === 'display') {
                                return API_USER_RIGHTS.userLabel(row['username'], row['name']);
                            }
                            return row['username'];
                        }
                    },
                    {
                        orderable: false,
                        data: function (row, type) {
                            if (type === 'display') {
                                return `<i class="fa-solid fa-file-arrow-down text-success"></i> <a href="#" class="aur-download-snapshot" data-snapshot-id="${API_USER_RIGHTS.escapeHtml(row['id'])}">${API_USER_RIGHTS.tt('download_csv')}</a>`;
                            }
                            return row['id'];
                        }
                    }
                ],
                order: [[0, 'desc']],
                initComplete: function () {
                    $('#snapshotsModal').modal('show');
                }
            });
        })
        .catch(error => {
            console.error(error);
            API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error_getting_snapshots'));
        });
}

API_USER_RIGHTS.rightsToCsvRows = function (users, methodCodes) {
    return users.map(row => [row['username']].concat(methodCodes.map(method => Number(row[method]) === 1 ? 1 : 0)));
}

API_USER_RIGHTS.downloadSnapshot = function (id) {
    API_USER_RIGHTS.ajax('downloadSnapshot', { snapshotId: id })
        .then(response => {
            if (!API_USER_RIGHTS.isOk(response) || !Array.isArray(response.snapshot)) {
                API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error_downloading_snapshot'));
                return;
            }
            // Only the methods the snapshot recorded, so re-importing it leaves newer methods unchanged
            const methodCodes = Array.isArray(response.methodCodes) ? response.methodCodes : API_USER_RIGHTS.methodCodes;
            API_USER_RIGHTS.saveCsv({
                header: ['username'].concat(methodCodes),
                rows: API_USER_RIGHTS.rightsToCsvRows(response.snapshot, methodCodes)
            }, 'API_User_Rights_Snapshot_' + response.tsFormatted + '.csv');
        })
        .catch(error => {
            console.error(error);
            API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error_downloading_snapshot'));
        });
}

API_USER_RIGHTS.openRightsEditor = function (username) {
    const data = API_USER_RIGHTS.users[username];
    if (!data) {
        return;
    }
    API_USER_RIGHTS.clearFilter();
    $('#editorForm').find('input[type="checkbox"]').each(function (i, el) {
        const checked = Number(data[$(el).attr('name')]) === 1;
        $(el).prop('checked', checked);
        $(el).data('origChecked', checked);
    });
    $('#editor').find('.modal-title')
        .empty()
        .append('<i class="fa-solid fa-user-edit"></i> ')
        .append(document.createTextNode(`${API_USER_RIGHTS.tt('editing')} ${username}`));
    $('#editor form#editorForm').data('user', username);
    $('#saveRightsButton').prop('disabled', true);
    API_USER_RIGHTS.updateChangeText();
    $('#editor').modal('show');
}

API_USER_RIGHTS.submitForm = function () {
    const formData = {};
    $('form#editorForm input:checkbox').each((i, el) => {
        formData[el.name] = el.checked ? 1 : 0;
    });
    API_USER_RIGHTS.ajax('saveApiUserRights', {
        user: $('form#editorForm').data('user'),
        rights: formData
    })
        .then(result => {
            if (!API_USER_RIGHTS.isOk(result)) {
                API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error_saving_rights'), result && (result.errors || [result.message]));
                return;
            }
            $('#editor').modal('hide');
            Swal.fire({
                title: API_USER_RIGHTS.tt('successfully_saved_rights'),
                icon: 'success',
                confirmButtonText: API_USER_RIGHTS.tt('ok'),
            });
            API_USER_RIGHTS.dt.ajax.reload();
        })
        .catch(error => {
            console.error(error);
            API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error_saving_rights'));
        });
}

API_USER_RIGHTS.clearFilter = function () {
    $('#aur-filter-methods').val('').trigger('input');
}

API_USER_RIGHTS.updateChangeText = function () {
    const changed = $('#editorForm input.form-check-input').filter(function () {
        const thisChanged = this.checked != $(this).data('origChecked');
        $(this).siblings('label').eq(0).toggleClass('text-danger', thisChanged);
        return thisChanged;
    });
    if (changed.length == 0) {
        $('#changeInfo').text('');
        $('#saveRightsButton').prop('disabled', true);
    } else {
        $('#saveRightsButton').prop('disabled', false);
        const n = changed.length;
        $('#changeInfo').text('* ' + (n == 1 ? API_USER_RIGHTS.tt('change_pending') : API_USER_RIGHTS.tt('changes_pending', n)));
    }
}

API_USER_RIGHTS.csvCell = function (value) {
    return '"' + String(value ?? '').replace(/"/g, '""') + '"';
}

API_USER_RIGHTS.saveCsv = function (csvData, filename) {
    const newLine = /Windows/.test(navigator.userAgent) ? '\r\n' : '\n';
    const lines = [csvData.header].concat(csvData.rows).map(row => row.map(API_USER_RIGHTS.csvCell).join(','));
    const blob = new Blob([lines.join(newLine) + newLine], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

API_USER_RIGHTS.saveUsersCsv = function () {
    const users = API_USER_RIGHTS.dt.rows().data().toArray();
    const filename = 'API_User_Rights_PID' + API_USER_RIGHTS.pid + '_' + new Date().toISOString().slice(0, 10) + '.csv';
    API_USER_RIGHTS.saveCsv({
        header: ['username'].concat(API_USER_RIGHTS.methodCodes),
        rows: API_USER_RIGHTS.rightsToCsvRows(users, API_USER_RIGHTS.methodCodes)
    }, filename);
}

API_USER_RIGHTS.importCsv = function () {
    $('#importUsersFile').trigger('click');
}

API_USER_RIGHTS.handleImportError = function (errorData) {
    // All values are HTML-escaped by the server
    errorData = errorData || {};
    let body = (errorData.errors || []).join('<br>') + "<div class='container'>";
    if ((errorData.badUsers || []).length) {
        body +=
            "<div class='row justify-content-center m-2'>" +
            `<table><thead><tr><th>${API_USER_RIGHTS.tt('username')}</th></tr></thead><tbody>`;
        errorData.badUsers.forEach((user) => {
            body += `<tr><td>${user}</td></tr>`;
        });
        body += "</tbody></table></div>";
    }
    if ((errorData.badMethods || []).length) {
        body +=
            "<div class='row justify-content-center m-2'>" +
            `<table><thead><tr><th>${API_USER_RIGHTS.tt('api_method')}</th></tr></thead><tbody>`;
        errorData.badMethods.forEach((method) => {
            body += `<tr><td>${method}</td></tr>`;
        });
        body += "</tbody></table></div>";
    }
    body += "</div>";
    Swal.fire({
        title: API_USER_RIGHTS.tt('error'),
        html: body,
        icon: 'error',
        confirmButtonText: API_USER_RIGHTS.tt('ok'),
    });
}

API_USER_RIGHTS.handleFiles = function () {
    if (this.files.length !== 1) {
        return;
    }
    const file = this.files[0];
    this.value = null;

    if (file.type !== "text/csv" && file.name.toLowerCase().indexOf('.csv') === -1) {
        return;
    }

    Swal.fire({
        title: API_USER_RIGHTS.tt('loading'),
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    const reader = new FileReader();
    reader.onload = (e) => {
        API_USER_RIGHTS.csv_file_contents = e.target.result;
        API_USER_RIGHTS.ajax('importRightsCsv', { data: API_USER_RIGHTS.csv_file_contents })
            .then((result) => {
                Swal.close();
                if (API_USER_RIGHTS.isOk(result)) {
                    API_USER_RIGHTS.showImportPreview(result.data);
                } else if (result && result.data) {
                    API_USER_RIGHTS.handleImportError(result.data);
                } else {
                    API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error_importing_csv'), result && [result.message]);
                }
            })
            .catch((error) => {
                console.error(error);
                Swal.close();
                API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error_importing_csv'));
            });
    };
    reader.readAsText(file);
}

API_USER_RIGHTS.showImportPreview = function (html) {
    const preview = $(html).appendTo('body');
    preview.on('hidden.bs.modal', () => preview.remove());
    preview.find('.aur-confirm-import').on('click', () => {
        preview.modal('hide');
        API_USER_RIGHTS.confirmImport();
    });
    preview.modal('show');
}

API_USER_RIGHTS.confirmImport = function () {
    if (!API_USER_RIGHTS.csv_file_contents || API_USER_RIGHTS.csv_file_contents === "") {
        return;
    }
    API_USER_RIGHTS.ajax('importRightsCsv', { data: API_USER_RIGHTS.csv_file_contents, confirm: true })
        .then((result) => {
            if (API_USER_RIGHTS.isOk(result) && result.data === true) {
                API_USER_RIGHTS.dt.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    html: API_USER_RIGHTS.tt('successfully_imported_rights'),
                    customClass: {
                        confirmButton: 'btn btn-primary',
                    },
                    buttonsStyling: false,
                    confirmButtonText: API_USER_RIGHTS.tt('ok'),
                });
            } else {
                API_USER_RIGHTS.Toast.fire({
                    icon: 'error',
                    html: API_USER_RIGHTS.tt('error_importing_csv')
                });
            }
        })
        .catch((error) => {
            API_USER_RIGHTS.Toast.fire({
                icon: 'error',
                html: API_USER_RIGHTS.tt('error_importing_csv')
            });
            console.error(error);
        });
}

/**
 * Highlight matches of the filter text in a label. Always renders from the label's original text (saved the first
 * time), escaping each piece, so repeated filtering cannot change the label.
 */
API_USER_RIGHTS.highlight = function (el, value) {
    const $el = $(el);
    if ($el.data('originalText') === undefined) {
        $el.data('originalText', $el.text());
    }
    const text = $el.data('originalText');
    if (!value) {
        $el.text(text);
        return;
    }
    const parts = text.split(new RegExp(`(${API_USER_RIGHTS.escapeRegex(value)})`, 'gi'));
    $el.html(parts.map((part, i) => i % 2 ? `<mark>${API_USER_RIGHTS.escapeHtml(part)}</mark>` : API_USER_RIGHTS.escapeHtml(part)).join(''));
}

API_USER_RIGHTS.filterMethods = function () {
    const value = $(this).val().toLowerCase().trim();

    function colorCards() {
        $('#editorForm .card-container:visible').each(function (i, el) {
            const card = $(el).find('.card');
            $(card).toggleClass('odd', i % 2 == 0);
            $(card).toggleClass('even', i % 2 == 1);
        });
    }

    if (value == '') {
        $('#filter-icon').show();
        $('#filter-clear-button').hide();
        $('#editorForm label, #editorForm .card-header').each((i, el) => API_USER_RIGHTS.highlight(el, null));
        $('#editorForm .form-check').toggle(true);
        $('#editorForm .card-container').toggle(true);
        colorCards();
        return;
    }
    $('#filter-icon').hide();
    $('#filter-clear-button').show();
    $('#editorForm .form-check').each(function () {
        const toToggleSelf = $(this).text().toLowerCase().indexOf(value) > -1;
        const toToggleHeader = $(this).closest('.card').find('.card-header').text().toLowerCase().indexOf(value) > -1;
        const toToggle = toToggleSelf || toToggleHeader;
        $(this).toggleClass('shown', toToggle);
        $(this).toggle(toToggle);
    });
    $('#editorForm .card-container').each(function (i, el) {
        $(el).toggle($(el).find('.form-check.shown').length > 0);
    });
    $('#editorForm label, #editorForm .card-header').each((i, el) => API_USER_RIGHTS.highlight(el, value));
    colorCards();
}

$(document).ready(function () {

    API_USER_RIGHTS.Toast = Swal.mixin({
        toast: true,
        position: 'center',
        showConfirmButton: false,
        timer: 1500,
        timerProgressBar: true
    });

    document.getElementById("importUsersFile").addEventListener("change", API_USER_RIGHTS.handleFiles);
    $('#aur-import-csv-button').on('click', API_USER_RIGHTS.importCsv);
    $('#aur-export-csv-button').on('click', API_USER_RIGHTS.saveUsersCsv);
    $('#aur-save-snapshot-button').on('click', API_USER_RIGHTS.saveSnapshot);
    $('#snapshotModalLink').on('click', function (e) {
        e.preventDefault();
        API_USER_RIGHTS.openSnapshotModal();
    });
    $('#api_user_rights_snapshots').on('click', 'a.aur-download-snapshot', function (e) {
        e.preventDefault();
        API_USER_RIGHTS.downloadSnapshot($(this).data('snapshotId'));
    });
    $('#api_user_rights').on('click', 'a.aur-edit-user', function (e) {
        e.preventDefault();
        API_USER_RIGHTS.openRightsEditor(String($(this).attr('data-username')));
    });
    $('#saveRightsButton').on('click', API_USER_RIGHTS.submitForm);
    $('#filter-clear-button').on('click', API_USER_RIGHTS.clearFilter);

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));

    API_USER_RIGHTS.dt = $('#api_user_rights').DataTable({
        processing: true,
        deferRender: true,
        ajax: function (data, callback) {
            API_USER_RIGHTS.ajax('getApiUserRights', {})
                .then(response => {
                    if (!API_USER_RIGHTS.isOk(response) || !Array.isArray(response.users)) {
                        callback({ data: [] });
                        API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error'), response && response.message ? [response.message] : []);
                        return;
                    }
                    API_USER_RIGHTS.methodOrder = response.methodOrder;
                    API_USER_RIGHTS.methodCodes = response.methodCodes;
                    API_USER_RIGHTS.users = {};
                    response.users.forEach(user => {
                        API_USER_RIGHTS.users[user.username] = user;
                    });
                    callback({ data: response.users });
                })
                .catch(error => {
                    console.error(error);
                    callback({ data: [] });
                    API_USER_RIGHTS.showError(API_USER_RIGHTS.tt('error'));
                });
        },
        columnDefs: [{
            targets: 0,
            data: function (row, type) {
                if (type === 'display') {
                    return `<a href="#" class="aur-edit-user" data-username="${API_USER_RIGHTS.escapeHtml(row['username'])}"><span style="white-space: nowrap;">` +
                        API_USER_RIGHTS.userLabel(row['username'], row['name']) + '</span></a>';
                }
                return row['username'];
            }
        },
        {
            targets: '_all',
            className: 'dt-center',
            data: function (row, type, val, meta) {
                const methodCode = API_USER_RIGHTS.methodCodes[meta.col - 1];
                const allowed = Number(row[methodCode]) === 1;
                if (type === 'display') {
                    return allowed ? '<i class="fa-solid fa-check fa-xl text-success"></i>' :
                        '<i class="fa-solid fa-xmark fa-sm text-danger"></i>';
                }
                return allowed ? 1 : 0;
            },
            createdCell: function (cell, cellData) {
                $(cell).attr('data-value', cellData ? 1 : 0);
            }
        }
        ],
        scrollX: true,
        dom: 'lfrtip'
    });
    $('#editorForm input.form-check-input').on('change', API_USER_RIGHTS.updateChangeText);
    $("#aur-filter-methods").on("input", API_USER_RIGHTS.filterMethods);
});
