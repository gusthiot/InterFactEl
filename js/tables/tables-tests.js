'use strict';

export default class TablesTests {

    constructor(messages, parameters) {
        this.messages = messages;
        if(parameters.mandatoryCsvs) {
            this.mandatoryCsvs = parameters.mandatoryCsvs;
        }
        else {
            this.mandatoryCsvs = {};
        }
        if(parameters.mandatoryPdfs) {
            this.mandatoryPdfs = parameters.mandatoryPdfs;
        }
        else {
            this.mandatoryPdfs = {};
        }
        if(parameters.optionalPdfs) {
            this.optionalPdfs = parameters.optionalPdfs;
        }
        else {
            this.optionalPdfs = {};
        }
    }

    checkAuthorized(files) {
        let polluting = [];
        for(let filename in files) {
            const name = filename.split('.')[0];
            if(Object.keys(this.mandatoryCsvs).includes(name)) {
                continue;
            }
            if(Object.keys(this.mandatoryPdfs).includes(name)) {
                continue;
            }
            if(Object.keys(this.optionalPdfs).includes(name)) {
                continue;
            }
            polluting.push(filename);
        }
        if(polluting.length > 0) {
            let list = "";
            let num = 0;
            for(; num < polluting.length; num++) {
                if(num > 0) {
                    list += ", ";
                }
                list += polluting[num];
            }
            let verbe = "sera";
            if(num > 1) {
                verbe = "seront";
            }
            return '" ' + list +'" ne ' + verbe + ' pas pris en compte';
        }
        return "";
    }

    checkColumnsNumbers(contents) {
        let result = "";
        for(let filename in this.mandatoryCsvs) {
            $('#'+filename).removeClass('red-file');
            $('#'+filename).removeClass('green-file');
            let number = this.mandatoryCsvs[filename].numcol;
            if(this.mandatoryCsvs[filename].numcolfile) {
                number = this.mandatoryCsvs[filename].numcolfile;
            }
            for(let num = 0; num < contents[filename].length; num++) {
                const line = contents[filename][num];
                if(number != line.length) {
                    result += "la ligne " + (num + 1) + " du fichier " + filename + ".csv contient " + line.length + " colonnes au lieu de " + number + "<br />";
                    $('#'+filename).addClass('red-file');
                }
            }
        }
        return result;
    }

    checkPlateFact(files, plateforme, messages, contents) {
        let result = "";
        const names = ["paramfact", "plateforme"];
        for(let filename of names) {
            if(Object.keys(files).includes(filename+".csv")) {
                let arrayIds = {};
                for(let num = 0; num < contents[filename].length; num++) {
                    const line = contents[filename][num];
                    if(!Object.keys(arrayIds).includes(line[0])) {
                        arrayIds[line[0]] = num;
                    }
                    else {
                        result += "le label '" + line[0] + "' est présent plus d'une fois dans  " + filename + ".csv <br />";
                    }
                    if(filename === "plateforme") {
                        if(line[0] === this.mandatoryCsvs[filename].labels[0]) {
                            if(line[1] != plateforme) {
                                result += messages["plateforme01"] + " <br />";
                            }
                        }
                        if(line[0] === this.mandatoryCsvs[filename].labels[7]) {
                            if(!["OUI", "NON"].includes(line[1])) {
                                result += messages["plateforme02"] + " <br />";
                            }
                        }
                    }
                }
                if(Object.keys(arrayIds).length != this.mandatoryCsvs[filename].labels.length) {
                    result += "le fichier " + filename + " doit contenir " + this.mandatoryCsvs[filename].labels.length + " étiquettes <br />";
                }
                for(let label of this.mandatoryCsvs[filename].labels) {
                    if(!Object.keys(arrayIds).includes(label)) {
                        result += "le fichier " + filename + " doit contenir l'étiquette : '" + label + "' <br />";
                    }
                }
                for(let label in arrayIds) {
                    if(!this.mandatoryCsvs[filename].labels.includes(label)) {
                        result += "le fichier " + filename + " ne doit pas contenir l'étiquette : '" + label + "' <br />";
                    }
                }
            }
        }
        return result;
    }

    checkColumns(fileTest, contents, pdfs, optPdfs, ids) {
        let ret = {"ok": true, "checks": {}, "ids": {}};
        for(let filename in this.mandatoryCsvs) {
            ret.checks[filename] = {};
            ret.checks[filename].errors = {};
            if(!ret.ok) {
                return ret;
            }
            if(this.mandatoryCsvs[filename].tests) {
                let dimension = "";
                if(this.mandatoryCsvs[filename].bidim) {
                    const dim1 = contents[this.mandatoryCsvs[filename].columns[1].origin];
                    if(filename === "coeffprestation") {
                        dimension = 0;
                        for(let num1 = 1; num1 < dim1.length; num1++) {
                            if(dim1[num1][3] == "OUI") {
                                dimension++;
                            }
                        }
                    }
                    else {
                        dimension = dim1.length-1;
                    }
                }
                const results = fileTest.internalCheck(filename, contents[filename], contents, ids, dimension);
                ret.ok = results.ok;
                ret.ids = results.ids;
                ret.checks[filename].errors = results.errors;
            }
            if(ret.ok) {
                ret.checks[filename].ok = true;
                $('#'+filename).addClass('green-file');
            }
            else {
                ret.checks[filename].ok = false;
                $('#'+filename).addClass('red-file');
            }
        }
        for(let filename in this.mandatoryPdfs) {
            ret.checks[filename] = {};
            ret.checks[filename].errors = {};
            if(!ret.ok) {
                return ret;
            }
            if(pdfs[filename]) {
                ret.checks[filename].ok = true;
                $('#'+filename).addClass('green-file');
            }
            else {
                ret.checks[filename].ok = false;
                ret.checks[filename].errors = this.messages[filename + "01"];
                $('#'+filename).addClass('red-file');
                ret.ok = false;
            }
        }
        for(let filename in this.optionalPdfs) {
            ret.checks[filename] = {};
            ret.checks[filename].errors = {};
            if(!ret.ok) {
                return ret;
            }
            const cond = contents[this.optionalPdfs[filename].test.origin][7][2];
            if(optPdfs[filename]) {
                if(cond === "OUI") {
                    ret.checks[filename].ok = true;
                    $('#'+filename).addClass('green-file');
                }
                else {
                    ret.checks[filename].ok = false;
                    ret.checks[filename].errors = this.messages[filename + "01"];
                    $('#'+filename).addClass('red-file');
                    ret.ok = false;
                }
            }
            else {
                if(cond === "NON") {
                    ret.checks[filename].ok = true;
                    $('#'+filename).addClass('green-file');
                }
                else {
                    ret.checks[filename].ok = false;
                    ret.checks[filename].errors = this.messages[filename + "02"];
                    $('#'+filename).addClass('red-file');
                    ret.ok = false;

                }
            }
        }
        return ret;
    }
}
