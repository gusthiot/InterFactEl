'use strict';

import Tables from "./tables/tables.js";

$('#clients-div').hide();

$.get("controller/getDroitJson.php", function(data){
    const json = JSON.parse(data);
    const paramtext = json.paramtext;
    const droits = json.droits;
    const contents = json.contents;

    for(let filename in contents) {
        let titles = [];
        for(let numCol = 0; numCol < droits[filename].numcol; numCol++) {
            titles.push(paramtext["table-"+filename+"-"+numCol]);
        }
        contents[filename].unshift(titles);
    }

    const table = new Tables("droit", json.supervisor, json.messages, paramtext, {
                                "mandatoryCsvs": droits,
                                "mandatoryPdfs": {},
                                "optionalPdfs": {}
                            }, true);


    $(document).on("button-read", "#tables-desktop", function() {
        table.import(contents);
        table.saveContents();
        table.displayFiles();
        $('#tables-cancel').removeClass('desactived-tile');
    });

    function hasRight(right, pos) {
        return (parseInt(right) & (1 << pos)) > 0 ? 1 : 0;
    }

    $(document).on("button-import", "#tables-desktop", function(event, json) {
        const files = JSON.parse(json);
        const ac = table.authorizedCheck(files);
        table.extract(files);
        const cc = table.columnsCheck();

        if(cc != "") {
            $('#tables-message').html(cc + "<br />" + ac);
            table.contents = {};
        }
        else {
            const gestionnaire = table.contents["gestionnaire"];
            let content = [];
            let titles = [];
            for(let numCol = 0; numCol < droits["gestionnaire"].numcol; numCol++) {
                titles.push(paramtext["table-gestionnaire-"+numCol]);
            }
            content.push(titles);
            let len = gestionnaire.length;
            for(let numRow = 1; numRow < len; numRow++) {
                const line = gestionnaire[numRow];
                if((parseInt(line[2]) < 1) || (parseInt(line[2]) > 7)) {
                    content.push([line[0], line[1], 0, 0, 0, line[3]]);
                }
                else {
                    content.push([line[0], line[1], hasRight(line[2], 2), hasRight(line[2], 1), hasRight(line[2], 0), line[3]]);
                }
            }
            table.contents["gestionnaire"] = content;
            table.saveContents();
            table.displayFiles();
            $('#tables-message').html('Importation réussie<br />' + ac);
            $('#tables-cancel').removeClass('desactived-tile');
        }
    });

    $(document).on("button-create", "#tables-desktop", function() {
        table.emptyContents();
        table.displayFiles();
        $('#tables-cancel').removeClass('desactived-tile');
    });

    function getEncFiles() {
        let content = [];
        let titles = [];
        titles.push(paramtext["table-gestionnaire-0"]);
        titles.push(paramtext["table-gestionnaire-1"]);
        titles.push(paramtext["table-gestionnaire-6"]);
        titles.push(paramtext["table-gestionnaire-5"]);
        content.push(titles);
        let orders = {};
        let newAdds = {};
        let len = table.contents["gestionnaire"].length;
        for(let numRow = 1; numRow < len; numRow++) {
            const line = table.contents["gestionnaire"][numRow];
            if(line[5] === "") {
                if(!Object.keys(newAdds).includes(line[0])) {
                    newAdds[line[0]] = [];
                }
                newAdds[line[0]].push(numRow);
            }
            else {
                if(!Object.keys(orders).includes(line[0]) || (line[5] > orders[line[0]])) {
                    orders[line[0]] = line[5];
                }
            }
            const codage = 4*parseInt(line[2]) + 2*parseInt(line[3]) + parseInt(line[4]);
            content.push([line[0], line[1], codage, line[5]]);
        }
        for(let login in newAdds) {
            for(let row of newAdds[login]) {
                if(!Object.keys(orders).includes(login)) {
                    orders[login] = 1;
                    content[row][3] = 1;
                    table.contents["gestionnaire"][row][5] = 1;
                }
                else {
                    const order = parseInt(orders[login]) + 1;
                    orders[login] = order;
                    content[row][3] = order;
                    table.contents["gestionnaire"][row][5] = order;
                }
            }
        }
        return table.getEncFiles({"gestionnaire": content});
    }

    $(document).on("button-save", "#tables-desktop", function() {
        $.post("controller/saveDroits.php", {files: getEncFiles()}, function (data) {
            window.location.href = "controller/download.php?type=js-droits&name="+data;
        });

    });

    $(document).on("button-load", "#tables-desktop", function() {
        $.post("controller/writeDroits.php", {files: getEncFiles()}, function(res) {
            table.reset();
            window.location.href = "index.php";
        });
    });
});

$(document).on("click", "#back", function() {
    $('#supervision-manage').hide();
    $('#index-canevas').show();
});

function zipError() {
    $('#message').html('<div class="alert alert-danger alert-dismissible fade show" role="alert">'+
                            'Vous devez uploader une archive zip !'+
                            '<button type="button" class="close" data-dismiss="alert" aria-label="Close">'+
                                '<span aria-hidden="true">&times;</span>'+
                            '</button>'+
                        '</div>');
}

$('#download-generated').on('click', function () {
    window.location.href = "controller/download.php?type=generated";
});

$('.download-config').on('click', function () {
    window.location.href = "controller/download.php?type=config";
});

$('#zip-config').on('change', function () {
    const file = $(this).val();
    if(file.indexOf('.zip') > -1) {
        $('#form-config').submit();
        $('#message').text('');
    }
    else {
    }
});

$('.facturation').on('click', function () {
    window.location.href = "facturation.php?plateforme="+$(this).find('#plate-fact').val();
});

$('.tarifs').on('click', function () {
    window.location.href = "tarifs.php?plateforme="+$(this).find('#plate-tarifs').val();
});

$('.reporting').on('click', function () {
    window.location.href = "reporting.php?plateforme="+$(this).find('#plate-report').val();
});

$(document).on("change", ".zip-simu", function () {
    const file = $(this).val();
    if(file.indexOf('.zip') > -1) {
        $(this).closest("form").submit();
        $('#message').html('<div>Veuillez patienter, cela peut prendre plusieurs minutes...</div><div class="loader"></div>');
        $(".lockable").prop('disabled', true);
    }
    else {
        zipError();
    }
});

$('#zip-view').on('change', function () {
    const file = $(this).val();
    if(file.indexOf('.zip') > -1) {
        $('#form-view').submit();
        $('#message').text('');
    }
    else {
        zipError();
    }
});

$('#modal-save').on('click', function () {
    let content = [];
    const num = $('#msg-num').val();
    for(let i=0;i<num;i++) {
        if(!$('#del-'+i).is(':checked')) {
            let display = 0;
            if($('#dis-'+i).is(':checked')) {
                display = 1;
            }
            content.push([display, $('#msg-'+i).val()]);
        }
    }
    if($('#msg-new').val() != "") {
        content.push([1, $('#msg-new').val()]);
    }
    $.post("controller/saveMessages.php", {content: content}, function () {
        window.location.href = "index.php";
    });
});

$('.manage-files').on('click', function () {
    $('#supervision-manage').show();
    $('#index-canevas').hide();
});

let hiddens = []
for(let bloc of ['supervision', 'gestion', 'tools']) {
    hiddens[bloc] = false;
    $('#'+bloc+'-title').on("click", function() {
        if(hiddens[bloc]) {
            hiddens[bloc] = false;
            $('#'+bloc+'-bloc').show();
            $('#'+bloc+'-icon').attr('xlink:href', "#minus");
        }
        else {
            hiddens[bloc] = true;
            $('#'+bloc+'-bloc').hide();
            $('#'+bloc+'-icon').attr('xlink:href', "#plus");
        }
    });
}

for(let tiles of ['.facturation', '.tarifs', '.reporting']) {

    $(tiles).on('dragstart', function(evt) {
        evt.originalEvent.dataTransfer.setData("tiles", tiles);
        evt.originalEvent.dataTransfer.setData("plateforme", $(this).find(".num-tile")[0].textContent);
    });

    $(tiles).on('dragover', function(evt) {
        for(let zone of $('.drop-zone')) {
            $(zone).removeClass("drop-zone");
        }
        const zones = $(tiles);
        for(let zone of zones) {
            if(zone === this) {
                const origin = evt.originalEvent.dataTransfer.getData("tiles");
                if($(this).hasClass(origin.replace('.', ''))) {
                    $(zone).addClass("drop-zone");
                }
            }
        }
        evt.preventDefault();
    });

    $(tiles).on('drop', function(evt) {
        const plateDrop = $(this).find(".num-tile")[0].textContent;
        const origin = evt.originalEvent.dataTransfer.getData("tiles").replace('.', '');
        const plateDrag = evt.originalEvent.dataTransfer.getData("plateforme");
        if($(this).hasClass(origin)) {
            $.post("controller/changeOrder.php", {from: plateDrag, to: plateDrop}, function (data) {
                if(data === "ok") {
                    window.location.href = "index.php";
                }
                else {
                    $('#message').html(data);
                }
            });
        }
    });
}

let clients = {};
$('.clients-list').on('click', function () {
    $('#index-canevas').hide();
    $('#clients-content').html("Veuillez patienter...");
    $('#clients-div').show();
    $.post("controller/getClientsList.php", function (data) {
        const json = JSON.parse(data);
        $('#clients-content').html(json.table);
        clients = json.clients;
    });
});

$('#clients-close').on('click', function () {
    $('#index-canevas').show();
    $('#clients-div').hide();
    $('#clients-content').html("");
});


$(document).on("input", "#clients-filter", function () {
    const lines = $('.values');
    for(let numRow = 0; numRow < lines.length; numRow++) {
        const cells = $(lines[numRow]).find('.cell');
        let show = false;
        for(let cell of cells) {
            if($(cell).text().toLowerCase().indexOf($(this).val().toLowerCase()) !== -1) {
                show = true;
                break;
            }
        }
        if(show) {
            $(lines[numRow]).css("display", "");
        }
        else {
            $(lines[numRow]).hide();
        }


    }
});

$(document).on("click", ".clients-sap .clickable", function () {
    const key = $(this).data('key');
    const client = JSON.parse(clients[key]);
    let display = "";
    for(let data in client) {
        display += '"' + data + '" : "' + client[data] + '"<br />';
    }
    $('#client-modal-body').html(display);
    $('#client-modal').addClass("show");
    $('#client-modal').show();
});

$(document).on("click", ".client-modal-close", () => {
    $('#client-modal').removeClass("show");
    $('#client-modal').hide();
});

$(document).on("click", "#client-modal-close", () => {
    $('#client-modal').removeClass("show");
    $('#client-modal').hide();
});


$(document).on("click", ".lock-close", () => {
    $('#lock-modal').removeClass("show");
    $('#lock-modal').hide();
});

$('#lock-apply').on('click', function () {
    const inputs = $('#lock-table').find('input');
    let postTab = [];
    if(inputs.length > 0) {
        for(let pos = 0; pos < inputs.length; pos++) {
            if($(inputs[pos]).is(':checked')) {
                const tab = $(inputs[pos]).attr('id').split("-");
                postTab.push({plate: tab[1], year: $(inputs[pos]).data('year'), month: $(inputs[pos]).data('month'), version: $(inputs[pos]).data('version')});
            }
        }
    }
    $.post("controller/lockMonth.php", {postTab: postTab}, function() {
        window.location.href = "index.php";
    });
});
