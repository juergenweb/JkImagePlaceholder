/**
 * Icon picker for the module configuration of JkImagePlaceholder (assets/jkimageplaceholder-iconpicker.js)
 * Shows all icons of the selected icon font in a grid - an icon can be selected by click.
 * Shows the uploaded images for the image icon as thumbnails - an image can be selected by click.
 * Connects the color picker of the browser with the (hidden) color fields.
 *
 * @license MIT (see LICENSE)
 */
(function () {
    'use strict';

    var MAX_ICONS = 600; // max. number of icons rendered at once (use the search for more)

    function addStyles() {
        if (document.getElementById('jkip-styles')) {
            return;
        }
        var css = ''
            + '.jkip-picker{margin-top:.6em}'
            + '.jkip-preview{font-size:3em;line-height:1.2;min-height:1.2em;margin:0 0 .3em}'
            + '.jkip-panel{margin-top:.6em}'
            + '.jkip-panel[hidden]{display:none}'
            + '.jkip-search-wrap{position:relative;display:block;max-width:320px}'
            + '.jkip-search{width:100%;box-sizing:border-box;padding-right:2.2em!important}'
            + '.jkip-search::-webkit-search-cancel-button{-webkit-appearance:none;appearance:none;display:none}'
            + '.jkip-clear{position:absolute;top:50%;right:.35em;transform:translateY(-50%);width:1.6em;height:1.6em;padding:0;'
            + 'border:0;border-radius:50%;background:transparent;color:inherit;opacity:.6;font-size:1.2em;line-height:1;cursor:pointer}'
            + '.jkip-clear:hover,.jkip-clear:focus{opacity:1;background:rgba(128,128,128,.15);outline:none}'
            + '.jkip-clear[hidden]{display:none}'
            + '.jkip-images{display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:8px;margin-top:.6em;max-width:760px}'
            + '.jkip-image{display:flex;flex-direction:column;align-items:center;gap:4px;padding:8px 4px 6px;min-width:0;'
            + 'border:1px solid rgba(128,128,128,.3);border-radius:4px;cursor:pointer;color:inherit;'
            + 'background:repeating-conic-gradient(rgba(128,128,128,.12) 0% 25%,transparent 0% 50%) 50%/16px 16px}'
            + '.jkip-image:hover,.jkip-image:focus{border-color:rgba(128,128,128,.8);outline:none}'
            + '.jkip-image.jkip-selected{border-color:#3eb998;box-shadow:0 0 0 2px #3eb998 inset}'
            + '.jkip-image img{max-width:100%;height:64px;object-fit:contain}'
            + '.jkip-color{display:flex;flex-wrap:wrap;align-items:center;gap:.4em .8em}'
            + '.jkip-color-input{width:3.2em;height:2.2em;padding:2px;border:1px solid rgba(128,128,128,.5);border-radius:4px;background:transparent;cursor:pointer}'
            + '.jkip-color-input:disabled{opacity:.35;cursor:not-allowed}'
            + '.jkip-color .jkip-color-hex{width:7.5em!important;max-width:7.5em;font-family:monospace;padding:0 .5em;height:2.2em;box-sizing:border-box}'
            + '.jkip-color .jkip-color-hex.jkip-invalid{border-color:#d33!important;outline:1px solid #d33}'
            + '.jkip-color-none{display:inline-flex;align-items:center;gap:.3em;cursor:pointer;white-space:nowrap}'
            + '.jkip-info{font-size:.85em;opacity:.7;margin:.4em 0}'
            + '.jkip-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(88px,1fr));gap:6px;max-height:380px;overflow:auto;padding:2px}'
            + '.jkip-item{display:flex;flex-direction:column;align-items:center;justify-content:flex-start;gap:4px;padding:8px 4px 6px;'
            + 'border:1px solid rgba(128,128,128,.3);border-radius:4px;background:transparent;color:inherit;cursor:pointer;min-width:0}'
            + '.jkip-item:hover,.jkip-item:focus{border-color:rgba(128,128,128,.8);outline:none}'
            + '.jkip-item.jkip-selected{border-color:#3eb998;box-shadow:0 0 0 2px #3eb998 inset}'
            + '.jkip-glyph{font-size:26px;line-height:1.1;font-style:normal}'
            + '.jkip-name{font-size:11px;line-height:1.2;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}';
        var style = document.createElement('style');
        style.id = 'jkip-styles';
        style.textContent = css;
        document.head.appendChild(style);
    }

    // load a font file with the FontFace API and return the family name
    var loadedFonts = {};
    function loadFont(url) {
        if (loadedFonts[url]) {
            return loadedFonts[url];
        }
        var family = 'jkip-' + Object.keys(loadedFonts).length;
        loadedFonts[url] = family;
        if (window.FontFace && document.fonts) {
            var face = new FontFace(family, 'url("' + url.replace(/"/g, '%22') + '")');
            face.load().then(function (f) {
                document.fonts.add(f);
            }).catch(function () {
            });
        }
        return family;
    }

    function charFromHex(hex) {
        var code = parseInt(hex, 16);
        try {
            return String.fromCodePoint(code);
        } catch (e) {
            return '';
        }
    }

    function initPicker(picker) {
        var data;
        try {
            data = JSON.parse(picker.getAttribute('data-jkip'));
        } catch (e) {
            return;
        }
        var input = document.getElementById('input_icon');
        var fontSelect = document.getElementById('input_icon_font');
        var preview = picker.querySelector('.jkip-preview');
        var toggle = picker.querySelector('.jkip-toggle');
        var toggleText = toggle.querySelector('.ui-button-text') || toggle;
        var panel = picker.querySelector('.jkip-panel');
        var search = picker.querySelector('.jkip-search');
        var clear = picker.querySelector('.jkip-clear');
        var info = picker.querySelector('.jkip-info');
        var grid = picker.querySelector('.jkip-grid');
        if (!input) {
            return;
        }

        var state = {family: loadFont(data.fontUrl), icons: null, font: null, request: 0};
        preview.style.fontFamily = '"' + state.family + '"';

        function currentFont() {
            return fontSelect ? fontSelect.value : '';
        }

        // find the icon of the input value (name or unicode)
        function findIcon(value) {
            if (!state.icons) {
                return null;
            }
            var v = String(value || '').trim().toLowerCase();
            if (!v) {
                return null;
            }
            var hex = v.replace(/^(\\|u\+|&#x|0x)/, '').replace(/;$/, '');
            for (var i = 0; i < state.icons.length; i++) {
                if (state.icons[i][0].toLowerCase() === v) {
                    return state.icons[i];
                }
            }
            for (var j = 0; j < state.icons.length; j++) {
                if (state.icons[j][1] === hex) {
                    return state.icons[j];
                }
            }
            return null;
        }

        function updatePreview() {
            var icon = findIcon(input.value);
            if (icon) {
                preview.textContent = charFromHex(icon[1]);
            } else if (state.icons) {
                preview.textContent = '';
            }
            preview.style.fontFamily = '"' + state.family + '"';
        }

        function renderGrid() {
            if (!state.icons) {
                return;
            }
            var term = search.value.trim().toLowerCase();
            var selected = String(input.value || '').trim().toLowerCase();
            var matches = state.icons.filter(function (icon) {
                return !term || icon[0].toLowerCase().indexOf(term) !== -1 || icon[1] === term;
            });
            var fragment = document.createDocumentFragment();
            matches.slice(0, MAX_ICONS).forEach(function (icon) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'jkip-item' + ((icon[0].toLowerCase() === selected || icon[1] === selected) ? ' jkip-selected' : '');
                button.title = icon[0] + ' (' + icon[1] + ')';
                button.setAttribute('data-name', icon[0]);
                button.setAttribute('role', 'option');
                var glyph = document.createElement('i');
                glyph.className = 'jkip-glyph';
                glyph.setAttribute('aria-hidden', 'true');
                glyph.style.fontFamily = '"' + state.family + '"';
                glyph.textContent = charFromHex(icon[1]);
                var label = document.createElement('span');
                label.className = 'jkip-name';
                label.textContent = icon[0];
                button.appendChild(glyph);
                button.appendChild(label);
                fragment.appendChild(button);
            });
            grid.innerHTML = '';
            grid.appendChild(fragment);
            var text = data.count.replace('%1$d', Math.min(matches.length, MAX_ICONS)).replace('%2$d', state.icons.length);
            if (!matches.length) {
                text = data.empty;
            } else if (matches.length > MAX_ICONS) {
                text += ' - ' + data.limit.replace('%d', MAX_ICONS);
            }
            info.textContent = text;
        }

        function loadIcons() {
            var font = currentFont();
            if (state.icons && state.font === font) {
                return;
            }
            var request = ++state.request;
            info.textContent = '…';
            var url = data.url + '&font=' + encodeURIComponent(font);
            fetch(url, {credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}})
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error(response.status);
                    }
                    return response.json();
                })
                .then(function (result) {
                    if (request !== state.request) {
                        return; // an older request
                    }
                    state.font = font;
                    state.icons = result.icons || [];
                    state.family = loadFont(result.url);
                    updatePreview();
                    if (!panel.hidden) {
                        renderGrid();
                    }
                })
                .catch(function () {
                    if (request === state.request) {
                        info.textContent = data.error;
                    }
                });
        }

        toggle.addEventListener('click', function () {
            panel.hidden = !panel.hidden;
            toggleText.textContent = panel.hidden ? data.show : data.hide;
            if (!panel.hidden) {
                if (state.icons && state.font === currentFont()) {
                    renderGrid();
                } else {
                    loadIcons();
                }
                search.focus();
            }
        });

        // show the clear button only if the search field contains a value
        function updateClear() {
            if (clear) {
                clear.hidden = search.value === '';
            }
        }

        function clearSearch() {
            search.value = '';
            updateClear();
            renderGrid();
            search.focus();
        }

        var timer;
        search.addEventListener('input', function () {
            updateClear();
            clearTimeout(timer);
            timer = setTimeout(renderGrid, 150);
        });
        search.addEventListener('keydown', function (e) {
            // do not submit the form with the enter key inside the search field
            if (e.key === 'Enter') {
                e.preventDefault();
            }
            // clear the search with the escape key
            if (e.key === 'Escape' && search.value !== '') {
                e.preventDefault();
                e.stopPropagation();
                clearSearch();
            }
        });
        if (clear) {
            clear.addEventListener('click', clearSearch);
        }

        grid.addEventListener('click', function (e) {
            var button = e.target.closest('.jkip-item');
            if (!button) {
                return;
            }
            input.value = button.getAttribute('data-name');
            input.dispatchEvent(new Event('change', {bubbles: true}));
            var active = grid.querySelectorAll('.jkip-selected');
            for (var i = 0; i < active.length; i++) {
                active[i].classList.remove('jkip-selected');
            }
            button.classList.add('jkip-selected');
            updatePreview();
        });

        input.addEventListener('input', function () {
            updatePreview();
        });

        if (fontSelect) {
            fontSelect.addEventListener('change', function () {
                state.icons = null;
                loadIcons();
            });
        }

        // load the icons of the current font for the preview
        loadIcons();
    }

    // thumbnails of the uploaded images - a click selects the image inside the select field
    function initImageGallery(gallery) {
        var select = document.getElementById(gallery.getAttribute('data-select'));
        if (!select) {
            return;
        }

        function highlight() {
            var buttons = gallery.querySelectorAll('.jkip-image');
            for (var i = 0; i < buttons.length; i++) {
                buttons[i].classList.toggle('jkip-selected', buttons[i].getAttribute('data-value') === select.value);
            }
        }

        gallery.addEventListener('click', function (e) {
            var button = e.target.closest('.jkip-image');
            if (!button) {
                return;
            }
            select.value = button.getAttribute('data-value');
            select.dispatchEvent(new Event('change', {bubbles: true}));
            highlight();
        });
        select.addEventListener('change', highlight);
        highlight();
    }

    // color picker of the browser: the value is stored inside a hidden text field
    // the color picker, the text field for the hexadecimal code and the checkbox "No color" are synchronized
    function initColorPicker(wrapper) {
        var target = document.getElementById(wrapper.getAttribute('data-target'));
        var color = wrapper.querySelector('.jkip-color-input');
        var hex = wrapper.querySelector('.jkip-color-hex');
        var none = wrapper.querySelector('.jkip-color-none input');
        if (!target || !color) {
            return;
        }

        // normalize a hexadecimal color (fe "F80" -> "#ff8800") - returns null if not valid
        function normalize(value) {
            var v = String(value || '').trim().replace(/^#/, '').toLowerCase();
            if (/^[0-9a-f]{3}$/.test(v)) {
                v = v.charAt(0) + v.charAt(0) + v.charAt(1) + v.charAt(1) + v.charAt(2) + v.charAt(2);
            }
            return /^[0-9a-f]{6}$/.test(v) ? '#' + v : null;
        }

        function setValue(value) {
            if (target.value !== value) {
                target.value = value;
                target.dispatchEvent(new Event('change', {bubbles: true}));
            }
        }

        function setInvalid(invalid) {
            if (hex) {
                hex.classList.toggle('jkip-invalid', invalid);
                hex.setAttribute('aria-invalid', invalid ? 'true' : 'false');
            }
        }

        // color picker changed
        function fromColor() {
            if (none) {
                none.checked = false;
            }
            color.disabled = false;
            var value = color.value.toLowerCase();
            if (hex) {
                hex.value = value;
            }
            setInvalid(false);
            setValue(value);
        }

        // checkbox "No color" changed
        function fromNone() {
            var empty = none.checked;
            color.disabled = empty;
            if (hex) {
                hex.value = empty ? '' : color.value.toLowerCase();
            }
            setInvalid(false);
            setValue(empty ? '' : color.value.toLowerCase());
        }

        // text field changed (while typing: only valid values are taken over)
        function fromHex(final) {
            var raw = hex.value.trim();
            if (raw === '' || raw === '#') {
                if (none) {
                    // empty value = no color
                    none.checked = true;
                    color.disabled = true;
                    setInvalid(false);
                    setValue('');
                    if (final) {
                        hex.value = '';
                    }
                } else {
                    // required color: an empty value is not allowed - restore the last valid value when leaving the field
                    setInvalid(false);
                    if (final) {
                        hex.value = target.value;
                        setInvalid(false);
                    }
                }
                return;
            }
            var value = normalize(raw);
            if (value === null) {
                // mark invalid values only when leaving the field (not while typing)
                setInvalid(!!final);
                if (final && !none) {
                    // required color: restore the last valid value
                    hex.value = target.value;
                    setInvalid(false);
                }
                return;
            }
            setInvalid(false);
            if (none) {
                none.checked = false;
            }
            color.disabled = false;
            color.value = value;
            setValue(value);
            if (final) {
                hex.value = value;
            }
        }

        color.addEventListener('input', fromColor);
        color.addEventListener('change', fromColor);
        if (none) {
            none.addEventListener('change', fromNone);
        }
        if (hex) {
            hex.addEventListener('input', function () {
                fromHex(false);
            });
            hex.addEventListener('change', function () {
                fromHex(true);
            });
            hex.addEventListener('blur', function () {
                fromHex(true);
            });
            hex.addEventListener('keydown', function (e) {
                // take over the value with the enter key, but do not submit the form
                if (e.key === 'Enter') {
                    e.preventDefault();
                    fromHex(true);
                }
            });
        }
        // initial state (without triggering a change event)
        if (none && none.checked) {
            color.disabled = true;
        }
    }

    function init() {
        addStyles();
        var colors = document.querySelectorAll('.jkip-color');
        for (var c = 0; c < colors.length; c++) {
            initColorPicker(colors[c]);
        }
        var pickers = document.querySelectorAll('.jkip-picker');
        for (var i = 0; i < pickers.length; i++) {
            initPicker(pickers[i]);
        }
        var galleries = document.querySelectorAll('.jkip-images');
        for (var j = 0; j < galleries.length; j++) {
            initImageGallery(galleries[j]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
