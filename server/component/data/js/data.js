$(document).ready(function () {
    //************* all forms tables ******************************
    $('.adminData').each(function () {
        var excelTextCells = [];
        var table = $(this).DataTable({
            scrollX: true,
            orderClasses: false,
            paging: true,
            dom: 'Bfrtip',
            buttons: [
                'copy', 'csv', {
                    extend: 'excel',
                    exportOptions: {
                        customizeData: function (data) {
                            // Keep the original list text before Buttons guesses numeric types.
                            excelTextCells = [];
                            data.body.forEach(function (row, rowIndex) {
                                row.forEach(function (value, columnIndex) {
                                    if (typeof value !== 'string' || !value.includes(',') ||
                                        !/^-?[\d,]+(?:\.\d{2})?$/.test(value) ||
                                        /^-?\d{1,3}(?:,\d{3})+(?:\.\d{2})?$/.test(value)) {
                                        return;
                                    }
                                    var column = '';
                                    for (var i = columnIndex + 1; i > 0; i = Math.floor((i - 1) / 26)) {
                                        column = String.fromCharCode(65 + (i - 1) % 26) + column;
                                    }
                                    excelTextCells.push({row: rowIndex, column: column, value: value});
                                });
                            });
                        }
                    },
                    customize: function (xlsx, config, api) {
                        if (excelTextCells.length === 0) {
                            return;
                        }
                        var sheet = xlsx.xl.worksheets['sheet1.xml'];
                        var info = api.buttons.exportInfo(config);
                        var bodyOffset = (info.title ? 1 : 0) + (info.messageTop ? 1 : 0) +
                            (config.header ? 1 : 0);
                        var rows = sheet.querySelectorAll('sheetData > row');
                        excelTextCells.forEach(function (entry) {
                            var rowIndex = bodyOffset + entry.row;
                            var cell = rows[rowIndex].querySelector('c[r="' + entry.column + (rowIndex + 1) + '"]');
                            var inline = sheet.createElement('is');
                            var text = sheet.createElement('t');
                            text.textContent = entry.value;
                            inline.appendChild(text);
                            cell.removeAttribute('s');
                            cell.setAttribute('t', 'inlineStr');
                            cell.replaceChild(inline, cell.firstChild);
                        });
                    }
                }
            ]
        });

        // Backup: server already omits `_…` cols from Admin Data queries.
        // Keep client hide in case any underscore column still appears.
        table.columns().every(function () {
            var column = this;
            var header = $(column.header()).text().trim();

            if (header.startsWith('_')) {
                column.visible(false);
            }
        });
    });

    //************** Global filter ***********************************
    var dataFiller = $('.style-section-dataFilter input')[0];
    $(dataFiller).keyup(() => {
        $(".dataTables_filter .form-control").each(function () {
            $(this).val($(dataFiller).val()); // set the value in the search box
            $(this).trigger(jQuery.Event('keyup', { keycode: 13 })); //simulate key
        });
    })
});