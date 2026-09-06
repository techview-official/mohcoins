var ThumbmarkJS = (function () {
    'use strict';
    var modules = {};

    modules.screen = function() {
        return {
            w: window.screen.width || 0,
            h: window.screen.height || 0,
            cd: window.screen.colorDepth || 0,
            pr: window.devicePixelRatio || 1
        };
    };
    modules.hardware = function() {
        return {
            hc: navigator.hardwareConcurrency || 0,
            dm: navigator.deviceMemory || 0,
            pl: navigator.platform || 'unknown',
            la: navigator.languages ? navigator.languages.join(',') : (navigator.language || '')
        };
    };
    modules.canvas = function() {
        try {
            var canvas = document.createElement('canvas');
            var ctx = canvas.getContext('2d');
            if (!ctx ) return 'no-canvas';
            canvas.width = 200;
            canvas.height = 50;
            ctx.textBaseline = "top";
            ctx.font = "14px 'Arial'";
            ctx.fillStyle = "#f60";
            ctx.fillRect(125,1,62,20);
            ctx.fillStyle = "#069";
            ctx.fillText("ThumbmarkJS",2 ,2);
            ctx.fillStyle = "rgba(102, 204, 0, 0.7)";
            ctx.fillText("ThumbmarkJs", 4, 17);
            return canvas.toDataURL();
        }
        catch (e) {
            return 'canvas-error';
        }
    };
    modules.timezone = function() {
        try {
            return Intl.DateTimeFormat().resolvedOptions().timeZone || 'unknown';
        } 
        catch (e) {
            return 'unknown';
        }
    };
    function createHash(str) {
        var hash = 0, i, chr;
        if(str.length === 0) return hash.toString(16);
        for ( i = 0;i < str.length; i++) {
            chr = str.charCodeAt(i);
            hash = ((hash << 5) - hash) + chr;
            hash |= 0;
        }
        return Math.abs(hash).toString(16);
    }
    return {
        getFingerprint: function () {
            return new Promise(function (resolve) {
                var data = {
                    screen: modules.screen(),
                    hardware: modules.hardware(),
                    canvas: modules.canvas(),
                    timezone: modules.timezone()
                };
                var jsonString = JSON.stringify(data);
                var finalHash = createHash(jsonString);
                resolve(finalHash);
            })
        }
    }
})