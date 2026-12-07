// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.


/**
 * «Sugerencias», of the common kit, on the page of the builder (builder.php). The page comes from the app and is not
 * changed here: the button goes at the end of the builder's top bar, as the builder's own buttons, and back there each
 * time the builder draws the bar again; with no bar, it waits in its corner. The sheet takes the light or the dark the
 * builder shows, which the app says in data-modo, and its picture is drawn with the background positions of the builder
 * in pixels.
 *
 * Not a module of Moodle: the page has neither the theme nor RequireJS, and its content policy loads scripts from the
 * site only.
 *
 * @copyright  2026 Oksigenia SL <dev@oksigenia.cc>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    /**
     * The layers of a value of a background, at its commas, or the axes of a layer, at its spaces: never inside
     * brackets, as in calc(100% - 6px).
     *
     * @param {string} value The value.
     * @param {string} mark Where it splits: ',' or ' '.
     * @returns {string[]}
     */
    function split(value, mark) {
        var parts = [];
        var depth = 0;
        var part = '';
        for (var i = 0; i < value.length; i++) {
            var c = value.charAt(i);
            if (c === '(') {
                depth++;
            } else if (c === ')') {
                depth--;
            }
            if (c === mark && depth === 0) {
                if (part.trim() !== '') {
                    parts.push(part.trim());
                }
                part = '';
            } else {
                part += c;
            }
        }
        if (part.trim() !== '') {
            parts.push(part.trim());
        }
        return parts;
    }

    /**
     * A position on one axis in pixels, when it is given with calc() («calc(100% - 6px)»): a percentage is of the box
     * less the size of the image, as the browser takes it.
     *
     * @param {string} value The position on the axis.
     * @param {number} box The width or the height of the box.
     * @param {string} size The size of the image on that axis.
     * @returns {string}
     */
    function pixels(value, box, size) {
        if (value.indexOf('calc(') !== 0) {
            return value;
        }
        // An image with no size of its own (a gradient) fills the box.
        var image = box;
        if (/px$/.test(size)) {
            image = parseFloat(size);
        } else if (/%$/.test(size)) {
            image = box * parseFloat(size) / 100;
        }
        var sum = 0;
        var term = /([+-]?)\s*(-?[\d.]+)(%|px)/g;
        var found;
        while ((found = term.exec(value.slice(5, -1))) !== null) {
            var amount = parseFloat(found[2]) * (found[1] === '-' ? -1 : 1);
            sum += found[3] === '%' ? (box - image) * amount / 100 : amount;
        }
        return Math.round(sum * 100) / 100 + 'px';
    }

    /**
     * In the copy of the page html2canvas draws: the background positions given with calc() (the registration marks of
     * the builder), in pixels. html2canvas does not read them and, with one, draws nothing.
     *
     * @param {Document} copy The copy of the page.
     */
    function plainPositions(copy) {
        var view = copy.defaultView;
        Array.prototype.forEach.call(copy.querySelectorAll('*'), function(node) {
            var style = view.getComputedStyle(node);
            if (style.backgroundPosition.indexOf('calc(') === -1) {
                return;
            }
            var sizes = split(style.backgroundSize, ',');
            var layers = split(style.backgroundPosition, ',').map(function(layer, i) {
                var axes = split(layer, ' ');
                var size = split(sizes[i] || sizes[sizes.length - 1] || 'auto', ' ');
                return pixels(axes[0], node.clientWidth, size[0]) + ' ' +
                    pixels(axes[1] || '50%', node.clientHeight, size[1] || size[0]);
            });
            node.style.setProperty('background-position', layers.join(', '), 'important');
        });
    }

    // The sheet loads html2canvas when it takes the picture: whatever it is given, it gets it with plainPositions() run on
    // its copy, after the sheet's own changes.
    var drawer = null;
    var withPositions = function(element, options) {
        var own = Object.assign({}, options);
        var theirs = own.onclone;
        own.onclone = function(copy) {
            var done = theirs ? theirs(copy) : null;
            if (done && typeof done.then === 'function') {
                return done.then(function() {
                    return plainPositions(copy);
                });
            }
            return plainPositions(copy);
        };
        return drawer(element, own);
    };
    Object.defineProperty(window, 'html2canvas', {
        configurable: true,
        get: function() {
            return drawer ? withPositions : undefined;
        },
        set: function(value) {
            drawer = value;
        }
    });

    var holder = document.getElementById('jepyso-sugerencias');
    var app = document.getElementById('app');
    var button = holder ? holder.querySelector('[data-marandu-proposal]') : null;
    if (!button || !app) {
        return;
    }
    var root = document.documentElement;

    /**
     * The button in the bar of the builder, if there is one, and the sheet in the builder's light or dark.
     */
    function place() {
        var bar = app.querySelector('.barra-app');
        var where = bar || holder;
        if (button.parentNode !== where) {
            where.appendChild(button);
        }
        holder.hidden = !!bar;
        var mode = root.getAttribute('data-modo') === 'oscuro' ? 'dark' : 'light';
        if (root.getAttribute('data-bs-theme') !== mode) {
            root.setAttribute('data-bs-theme', mode);
        }
    }

    place();
    new MutationObserver(place).observe(app, {childList: true, subtree: true});
    new MutationObserver(place).observe(root, {attributes: true, attributeFilter: ['data-modo']});
})();
