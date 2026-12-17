$(document).ready(function () {
    initEntryList();
});

function initEntryList() {
    initEntryListDataTables();
}

function initEntryListDataTables() {
    $('.entryList').each(function () {
        if ($.fn.dataTable && $.fn.dataTable.isDataTable(this)) {
            return;
        }
        var classes = $(this).attr('class').split(' ');

        var dataTableConfig = { columnDefs: [] }; //init data table config

        dataTableConfig.columnDefs.push({ orderable: classes.includes('dt-sortable'), targets: '_all' }); //sortable
        dataTableConfig.searching = classes.includes('dt-searching'); //searching
        dataTableConfig.bPaginate = classes.includes('dt-bPaginate'); //bPaginate
        dataTableConfig.bInfo = classes.includes('dt-bInfo'); //bInfo
        dataTableConfig.order = []; //init no ordering

        // Do not use data-page-length: DataTables copies HTML data attributes
        // over the init object, which would ignore a restored session length.
        var pageLengthMenu = parseEntryListPageLengthMenu($(this).attr('data-entry-page-length-menu'));
        var pageLength = parseEntryListPageLength($(this).attr('data-entry-page-length'), pageLengthMenu);
        if (pageLengthMenu.indexOf(pageLength) === -1) {
            pageLengthMenu.push(pageLength);
        }
        var storedPageLength = readEntryListStoredPageLength(classes, pageLengthMenu);
        dataTableConfig.lengthMenu = pageLengthMenu;
        dataTableConfig.pageLength = storedPageLength !== null ? storedPageLength : pageLength;

        //check for ordered columns **********************************************************************************
        // dt-order-0-asc dt-order-1-desc
        var ordered = classes.filter(function (str) { return str.includes("dt-order"); });
        for (let i = 0; i < ordered.length; i++) {
            const ordClassElements = ordered[i].split('-');
            if (ordClassElements.length == 4) {
                //correct order pattern                
                if (ordClassElements[2] == parseInt(ordClassElements[2], 10) && (ordClassElements[3] === 'asc' || ordClassElements[3] === 'desc')) {
                    // check is 3 element number and 4 asc or desc
                    if (!dataTableConfig.order) {
                        //init order property
                        dataTableConfig.order = [];
                    }
                    dataTableConfig.order.push([ordClassElements[2], ordClassElements[3]])
                }
            }
        }

        //check for hiiden columns **********************************************************************************
        // dt-hide-0
        var hidden = classes.filter(function (str) { return str.includes("dt-hide"); });
        for (let i = 0; i < hidden.length; i++) {
            const ordClassElements = hidden[i].split('-');
            if (ordClassElements.length == 3) {
                //correct order pattern                
                if (ordClassElements[2] == parseInt(ordClassElements[2], 10)) {
                    // check is 3 element number and 4 asc or desc
                    dataTableConfig.columnDefs.push({
                        "targets": [parseInt(ordClassElements[2], 10)],
                        "visible": false
                    })
                }
            }
        }

        var $table = $(this);
        $table.DataTable(dataTableConfig);
        $table.on('length.dt', function (e, settings, len) {
            writeEntryListStoredPageLength(classes, len);
        });
    });
}

function parseEntryListPageLengthMenu(raw) {
    var menu = [];
    String(raw || '10,25,50,100').split(/[\s,;]+/).forEach(function (part) {
        if (!/^[0-9]+$/.test(part)) {
            return;
        }
        var n = parseInt(part, 10);
        if (n > 0 && n <= 1000 && menu.indexOf(n) === -1) {
            menu.push(n);
        }
    });
    return menu.length ? menu : [10, 25, 50, 100];
}

function parseEntryListPageLength(raw, menu) {
    if (/^[0-9]+$/.test(String(raw || ''))) {
        var n = parseInt(raw, 10);
        if (n > 0 && n <= 1000) {
            return n;
        }
    }
    if (menu.indexOf(10) !== -1) {
        return 10;
    }
    return menu.length ? menu[0] : 10;
}

function getEntryListPageLengthStorageKey(classes) {
    var sectionClass = (classes || []).filter(function (str) {
        return str.indexOf('style-section-') === 0;
    })[0];
    if (!sectionClass) {
        return '';
    }
    return 'selfhelp-entryList-pageLength-' + sectionClass.replace('style-section-', '');
}

function readEntryListStoredPageLength(classes, menu) {
    var key = getEntryListPageLengthStorageKey(classes);
    if (!key || !window.sessionStorage) {
        return null;
    }
    try {
        var stored = parseInt(window.sessionStorage.getItem(key), 10);
        if (menu.indexOf(stored) !== -1) {
            return stored;
        }
    } catch (e) {
        return null;
    }
    return null;
}

function writeEntryListStoredPageLength(classes, len) {
    var key = getEntryListPageLengthStorageKey(classes);
    var n = parseInt(len, 10);
    if (!key || !window.sessionStorage || !(n > 0)) {
        return;
    }
    try {
        window.sessionStorage.setItem(key, String(n));
    } catch (e) {
        // Ignore quota / private-mode failures; the CMS default still applies.
    }
}
