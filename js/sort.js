'use strict';

export function sortTable(th, type) {
    const columnIndex = $(th).parent().children().index($(th));
    let dir = "asc";
    if($(th).hasClass('asc')) {
        $(th).removeClass('asc');
        dir = "desc";
    }
    else {
        $(th).addClass('asc');
    }
    sortTable2(th, type, columnIndex, dir);
}

export function sortTable2(th, type, columnIndex, dir) {
    const tabId = $(th).closest('table').attr('id');
    const table = document.getElementById(tabId);
    var rows = Array.prototype.slice.call(table.querySelectorAll("tbody > tr"));

    if(dir === "asc") {
        if(type === "number") {
            rows.sort(function(rowA, rowB) {
                return getNum(rowA, columnIndex) - getNum(rowB, columnIndex);
            });
        }
        else {
            rows.sort(function(rowA, rowB) {
                return getTxt(rowA, columnIndex) < getTxt(rowB, columnIndex) ? -1 : 1;
            });
        }
        dir = "desc";
    }
    else {
        if(type === "number") {
            rows.sort(function(rowA, rowB) {
                return getNum(rowB, columnIndex) - getNum(rowA, columnIndex);
            });
        }
        else {
            rows.sort(function(rowA, rowB) {
                return getTxt(rowB, columnIndex) < getTxt(rowA, columnIndex) ? -1 : 1;
            });
        }
        dir = "asc";
    }

    for(let row of rows) {
        table.querySelector("tbody").appendChild(row);
    }
}

function getTxt(row, column) {
    return row.cells[column].textContent.toLowerCase();
}

function getNum(row, column) {
    return Number.parseFloat(row.cells[column].textContent.replaceAll("'", ""));
}
