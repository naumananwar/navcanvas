(function ($) {
    'use strict';

    const config = window.navcanvasBuilderConfig;
    if (!config) return;

    const { __, sprintf, _n } = wp.i18n;

    /* ================================================================ Helpers */

    const clone = value => JSON.parse(JSON.stringify(value));
    const esc = value => String(value === undefined || value === null ? '' : value)
        .replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
    const uid = prefix => prefix + '_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
    const iconHtml = icon => /^dashicons-[\w-]+$/.test(icon)
        ? `<span class="dashicons ${icon}" aria-hidden="true"></span>`
        : `<span aria-hidden="true">${esc(icon)}</span>`;
    const textOf = html => new DOMParser().parseFromString(html || '', 'text/html').body.textContent.trim();

    const getPath = (object, path) => path.split('.').reduce((node, key) => (node === undefined || node === null ? undefined : node[key]), object);

    function setPath(object, path, value) {
        const keys = path.split('.');
        const last = keys.pop();
        let node = object;
        keys.forEach((key, i) => {
            const next = i + 1 < keys.length ? keys[i + 1] : last;
            const wantsArray = /^\d+$/.test(next);
            // PHP encodes empty maps as []; named keys on an array would silently vanish in JSON.stringify().
            if (typeof node[key] !== 'object' || node[key] === null || (Array.isArray(node[key]) && !wantsArray)) {
                node[key] = wantsArray ? [] : {};
            }
            node = node[key];
        });
        node[last] = value;
    }

    function isValidCss(type, value) {
        if (value === '') return true;
        if (type === 'color') return CSS.supports('color', value);
        const parts = value.includes('(') ? [value] : value.trim().split(/\s+/);
        return parts.length <= (type === 'box' ? 4 : 1)
            && parts.every(part => /^-?[\d.]+$/.test(part) || CSS.supports('margin', part) || part === 'none');
    }

    /* ======================================================= Field definitions */

    const ALIGN = [['left', __('Left', 'navcanvas')], ['center', __('Center', 'navcanvas')], ['right', __('Right', 'navcanvas')]];
    const DEFAULT = ['', __('Default', 'navcanvas')];

    const GROUPS = {
        typography: {
            label: __('Typography', 'navcanvas'),
            fields: [
                { key: 'font_family', type: 'select', label: __('Font family', 'navcanvas'), options: [DEFAULT,
                    ['-apple-system, sans-serif', __('System font', 'navcanvas')], ['Arial, sans-serif', 'Arial'], ['Georgia, serif', 'Georgia'],
                    ['Helvetica, sans-serif', 'Helvetica'], ['Tahoma, sans-serif', 'Tahoma'], ['Times New Roman, serif', 'Times New Roman'],
                    ['Trebuchet MS, sans-serif', 'Trebuchet MS'], ['Verdana, sans-serif', 'Verdana']] },
                { key: 'font_size', type: 'size', label: __('Font size', 'navcanvas') },
                { key: 'font_weight', type: 'select', label: __('Font weight', 'navcanvas'), options: [DEFAULT, ['100', '100'], ['200', '200'], ['300', '300'],
                    ['400', '400 ' + __('Regular', 'navcanvas')], ['500', '500'], ['600', '600'], ['700', '700 ' + __('Bold', 'navcanvas')], ['800', '800'], ['900', '900']] },
                { key: 'line_height', type: 'text', label: __('Line height', 'navcanvas'), placeholder: '1.5' },
                { key: 'letter_spacing', type: 'size', label: __('Letter spacing', 'navcanvas') },
                { key: 'text_transform', type: 'select', label: __('Letter case', 'navcanvas'), options: [DEFAULT, ['none', __('As typed', 'navcanvas')],
                    ['uppercase', __('UPPERCASE', 'navcanvas')], ['lowercase', __('lowercase', 'navcanvas')], ['capitalize', __('Capitalize', 'navcanvas')]] },
                { key: 'text_align', type: 'select', label: __('Alignment', 'navcanvas'), options: [DEFAULT, ...ALIGN, ['justify', __('Justify', 'navcanvas')]] },
                { key: 'color', type: 'color', label: __('Text color', 'navcanvas') },
                { key: 'hover_color', type: 'color', label: __('Text color on hover', 'navcanvas') },
            ],
        },
        background: {
            label: __('Background', 'navcanvas'),
            fields: [
                { key: 'type', type: 'select', label: __('Type', 'navcanvas'), options: [['solid', __('Color', 'navcanvas')], ['gradient', __('Gradient', 'navcanvas')], ['image', __('Image', 'navcanvas')]] },
                { key: 'color', type: 'color', label: __('Color', 'navcanvas') },
                { key: 'gradient', type: 'text', label: __('Gradient', 'navcanvas'), placeholder: 'linear-gradient(135deg, #667eea, #764ba2)', show_if: ['type', 'gradient'] },
                { key: 'image', type: 'image', label: __('Image', 'navcanvas'), show_if: ['type', 'image'] },
                { key: 'overlay', type: 'color', label: __('Overlay color', 'navcanvas'), show_if: ['type', 'image'], help: __('Use a transparent color, e.g. rgba(0,0,0,0.4).', 'navcanvas') },
                { key: 'position', type: 'select', label: __('Position', 'navcanvas'), show_if: ['type', 'image'], options: [DEFAULT,
                    ['center center', __('Center', 'navcanvas')], ['top left', __('Top left', 'navcanvas')], ['top center', __('Top center', 'navcanvas')], ['top right', __('Top right', 'navcanvas')],
                    ['center left', __('Center left', 'navcanvas')], ['center right', __('Center right', 'navcanvas')], ['bottom left', __('Bottom left', 'navcanvas')],
                    ['bottom center', __('Bottom center', 'navcanvas')], ['bottom right', __('Bottom right', 'navcanvas')]] },
                { key: 'size', type: 'select', label: __('Size', 'navcanvas'), show_if: ['type', 'image'], options: [DEFAULT, ['cover', __('Cover', 'navcanvas')], ['contain', __('Contain', 'navcanvas')], ['auto', __('Original', 'navcanvas')]] },
                { key: 'repeat', type: 'select', label: __('Repeat', 'navcanvas'), show_if: ['type', 'image'], options: [DEFAULT, ['no-repeat', __('No repeat', 'navcanvas')], ['repeat', __('Repeat', 'navcanvas')],
                    ['repeat-x', __('Horizontally', 'navcanvas')], ['repeat-y', __('Vertically', 'navcanvas')]] },
            ],
        },
        spacing: {
            label: __('Spacing', 'navcanvas'),
            fields: [
                { key: 'padding', type: 'box', label: __('Padding', 'navcanvas') },
                { key: 'margin', type: 'box', label: __('Margin', 'navcanvas') },
            ],
        },
        border: {
            label: __('Border', 'navcanvas'),
            fields: [
                { key: 'style', type: 'select', label: __('Style', 'navcanvas'), options: [DEFAULT, ['none', __('None', 'navcanvas')], ['solid', __('Solid', 'navcanvas')], ['dashed', __('Dashed', 'navcanvas')], ['dotted', __('Dotted', 'navcanvas')], ['double', __('Double', 'navcanvas')]] },
                { key: 'width', type: 'box', label: __('Width', 'navcanvas') },
                { key: 'color', type: 'color', label: __('Color', 'navcanvas') },
                { key: 'radius', type: 'box', label: __('Corner radius', 'navcanvas') },
            ],
        },
    };

    const responsiveGroup = (device, label) => ({
        label,
        base: 'styles.responsive',
        fields: [
            { key: 'hide.' + device, type: 'checkbox', label: __('Hide on this device', 'navcanvas') },
            { key: 'font_size.' + device, type: 'size', label: __('Font size', 'navcanvas') },
            { key: 'text_align.' + device, type: 'select', label: __('Alignment', 'navcanvas'), options: [DEFAULT, ...ALIGN] },
            { key: 'padding.' + device, type: 'box', label: __('Padding', 'navcanvas') },
            { key: 'margin.' + device, type: 'box', label: __('Margin', 'navcanvas') },
        ],
    });

    const RESPONSIVE = [
        responsiveGroup('tablet', __('Tablet (up to 768px)', 'navcanvas')),
        responsiveGroup('mobile', __('Mobile (up to 480px)', 'navcanvas')),
    ];

    const cssGroup = base => ({
        label: __('Custom CSS hooks', 'navcanvas'),
        base,
        fields: [
            { key: 'css_id', type: 'text', label: __('CSS ID', 'navcanvas'), placeholder: 'my-id' },
            { key: 'css_class', type: 'text', label: __('CSS classes', 'navcanvas'), placeholder: 'my-class another-class' },
        ],
    });

    const styleGroups = names => names.filter(name => GROUPS[name]).map(name => ({ ...GROUPS[name], base: 'styles.' + name }));

    const GLOBAL_GROUPS = [
        { label: __('Behavior', 'navcanvas'), fields: [
            { key: 'trigger', type: 'select', label: __('Open on', 'navcanvas'), options: [['hover', __('Hover', 'navcanvas')], ['click', __('Click', 'navcanvas')]], help: __('With Click, the menu item only opens the panel and its own link is not followed.', 'navcanvas') },
            { key: 'animation', type: 'select', label: __('Animation', 'navcanvas'), options: [['fade', __('Fade', 'navcanvas')], ['slide', __('Slide', 'navcanvas')], ['zoom', __('Zoom', 'navcanvas')], ['none', __('None', 'navcanvas')]] },
            { key: 'breakpoint', type: 'number', label: __('Mobile layout up to (px)', 'navcanvas'), min: 0, max: 2000, help: __('Match this to the width at which your theme switches to its mobile menu.', 'navcanvas') },
        ] },
        { label: __('Size', 'navcanvas'), fields: [
            { key: 'width_mode', type: 'select', label: __('Width', 'navcanvas'), options: [['full', __('Full width of the window', 'navcanvas')], ['container', __('Width of the site container', 'navcanvas')], ['custom', __('Custom width', 'navcanvas')]] },
            { key: 'width', type: 'size', label: __('Custom width', 'navcanvas'), placeholder: '800px', show_if: ['width_mode', 'custom'] },
            { key: 'align', type: 'select', label: __('Align to menu item', 'navcanvas'), options: ALIGN, show_if: ['width_mode', 'custom'] },
            { key: 'content_width', type: 'size', label: __('Maximum content width', 'navcanvas'), placeholder: '1200px' },
            { key: 'max_height', type: 'size', label: __('Maximum height', 'navcanvas'), placeholder: __('Fits the window', 'navcanvas') },
            { key: 'padding', type: 'box', label: __('Padding', 'navcanvas') },
        ] },
        { label: __('Appearance', 'navcanvas'), fields: [
            { key: 'border_radius', type: 'box', label: __('Corner radius', 'navcanvas') },
            { key: 'box_shadow', type: 'text', label: __('Shadow', 'navcanvas'), placeholder: '0 10px 30px rgba(0,0,0,0.15)' },
        ] },
        { ...GROUPS.background, base: 'background' },
    ];

    const LAYOUTS = [
        ['100', __('1 column', 'navcanvas')],
        ['50-50', __('2 columns', 'navcanvas')],
        ['33.33-33.33-33.33', __('3 columns', 'navcanvas')],
        ['25-25-25-25', __('4 columns', 'navcanvas')],
        ['33.33-66.66', __('One third, two thirds', 'navcanvas')],
        ['66.66-33.33', __('Two thirds, one third', 'navcanvas')],
        ['25-50-25', __('Wide center', 'navcanvas')],
        ['25-25-50', __('Wide right', 'navcanvas')],
    ];

    const FA = (prefix, names) => names.split(' ').map(name => prefix + ' fa-' + name);
    const ICONS = [
        ...FA('fas', 'check star heart user users cog home search envelope phone globe clock calendar arrow-right arrow-left chevron-right chevron-down ' +
            'cart-shopping bag-shopping gift fire bolt shield-halved truck headset lock key download upload tag tags percent credit-card wallet store ' +
            'box box-open book book-open graduation-cap newspaper pen image camera video music play headphones mobile-screen laptop desktop tv server database cloud code ' +
            'chart-line chart-bar briefcase building city map location-dot plane car bicycle ship train hotel utensils mug-hot pizza-slice wine-glass leaf tree seedling sun moon ' +
            'snowflake umbrella paw dog cat shirt gem crown trophy medal rocket lightbulb wrench screwdriver-wrench hammer paintbrush palette scissors ' +
            'handshake comments comment question info circle-info circle-check circle-question bell flag bookmark link share eye thumbs-up face-smile ' +
            'heart-pulse stethoscope dumbbell baby couch bed plug wifi filter list bars table-cells plus minus'),
        ...FA('fab', 'facebook-f x-twitter instagram linkedin-in youtube tiktok pinterest-p whatsapp telegram discord slack github gitlab dribbble behance ' +
            'reddit-alien snapchat threads spotify vimeo-v twitch medium wordpress google apple android windows amazon paypal stripe'),
    ];

    const WIDGETS = {};
    config.widgets.forEach(widget => { WIDGETS[widget.type] = widget; });

    /* ============================================================= Design model */

    const makeWidget = (type, settings = {}, styles = {}) => ({
        id: uid('widget'), type, settings: { ...clone(WIDGETS[type].defaults), ...settings }, styles,
    });
    const makeColumn = (width, widgets = []) => ({ id: uid('col'), width, styles: {}, widgets });
    const makeSection = columns => ({ id: uid('section'), styles: {}, columns });
    const makeDesign = (sections = [], global = {}) => ({ global_settings: { ...clone(config.global_defaults), ...global }, sections });

    const links = (title, count = 5) => makeWidget('link_list', {
        title,
        items: Array.from({ length: count }, (_, i) => ({ text: sprintf(__('Link %d', 'navcanvas'), i + 1), url: '#', description: '', icon: '', badge: i === 0 ? __('New', 'navcanvas') : '', new_tab: false })),
    });

    const TEMPLATES = [
        { name: __('Blank', 'navcanvas'), description: __('One empty column', 'navcanvas'), shape: [100], build: () => makeDesign([makeSection([makeColumn('100%')])]) },
        { name: __('Link columns', 'navcanvas'), description: __('Four titled lists of links', 'navcanvas'), shape: [25, 25, 25, 25], build: () => makeDesign([makeSection(
            [__('Shop', 'navcanvas'), __('Collections', 'navcanvas'), __('Company', 'navcanvas'), __('Support', 'navcanvas')].map(title => makeColumn('25%', [links(title)])))]) },
        { name: __('Links and promo', 'navcanvas'), description: __('Two lists and a call to action', 'navcanvas'), shape: [25, 25, 50], build: () => {
            const promo = makeColumn('50%', [
                makeWidget('heading', { title: __('New season, new styles', 'navcanvas') }),
                makeWidget('text_editor', { content: '<p>' + __('Describe your offer in a sentence or two.', 'navcanvas') + '</p>' }),
                makeWidget('button', { text: __('Shop now', 'navcanvas'), link: { url: '#', target: '_self', nofollow: false } }),
            ]);
            promo.styles = { background: { type: 'solid', color: '#f3f4f8' }, spacing: { padding: '24px' }, border: { radius: '10px' } };
            return makeDesign([makeSection([makeColumn('25%', [links(__('Products', 'navcanvas'))]), makeColumn('25%', [links(__('Resources', 'navcanvas'))]), promo])]);
        } },
        ...(window.navcanvasBuilderSamples ? window.navcanvasBuilderSamples({ makeDesign, makeSection, makeColumn, makeWidget, imageUrl: name => config.samples_url + name }) : []),
    ].filter(template => {
        try { template.build(); return true; } catch (e) { return false; } // A required widget was unregistered.
    });

    /** Accept saved and imported designs alike: fill gaps, replace PHP's empty arrays, make IDs unique. */
    function normalize(data) {
        const object = value => (value && typeof value === 'object' && !Array.isArray(value) ? value : {});
        const list = value => (Array.isArray(value) ? value.filter(item => item && typeof item === 'object') : []);
        const seen = new Set();
        const id = (value, prefix) => {
            const result = typeof value === 'string' && /^[\w-]+$/.test(value) && !seen.has(value) ? value : uid(prefix);
            seen.add(result);
            return result;
        };

        return makeDesign(list(data.sections).map(section => ({
            id: id(section.id, 'section'),
            styles: object(section.styles),
            columns: list(section.columns).map(column => ({
                id: id(column.id, 'col'),
                width: typeof column.width === 'string' && column.width ? column.width : 'auto',
                styles: object(column.styles),
                widgets: list(column.widgets).filter(widget => WIDGETS[widget.type]).map(widget => ({
                    id: id(widget.id, 'widget'),
                    type: widget.type,
                    settings: { ...clone(WIDGETS[widget.type].defaults), ...object(widget.settings) },
                    styles: object(widget.styles),
                })),
            })),
        })).filter(section => section.columns.length), object(data.global_settings));
    }

    /* ================================================================== Builder */

    class Builder {
        constructor() {
            this.$root = $('#navcanvas-builder');
            this.$canvas = $('#navcanvas-canvas');
            this.$settings = $('#navcanvas-settings');
            this.design = null;
            this.selection = { kind: 'none' };
            this.tab = 'content';
            this.openGroups = {};
            this.mode = 'edit';
            this.device = 'desktop';
            this.exists = false;

            this.renderPalette();
            this.bind();
        }

        /* ---------------------------------------------------------------- AJAX */

        async request(action, data = {}) {
            let response;
            try {
                const result = await fetch(config.ajax_url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: new URLSearchParams({ action, nonce: config.nonce, menu_item_id: this.itemId, ...data }),
                });
                response = await result.json();
            } catch (e) {
                throw new Error(__('The server could not be reached. Your changes are still here, please try again.', 'navcanvas'));
            }
            if (!response || !response.success) {
                throw new Error((response && response.data && response.data.message) || __('Something went wrong. Reload the page and try again.', 'navcanvas'));
            }
            return response.data;
        }

        async open(button) {
            this.opener = button;
            this.itemId = button.dataset.menuItemId;
            this.design = null;
            this.selection = { kind: 'none' };
            $('#navcanvas-menu-item-title').text(button.dataset.menuItemTitle);
            this.$settings.empty();
            this.setStatus('');
            this.setMode('edit');
            this.$canvas.html(`<div class="navcanvas-state"><span class="spinner is-active"></span><p>${esc(__('Loading…', 'navcanvas'))}</p></div>`);
            this.$root.prop('hidden', false).trigger('focus');
            $('body').addClass('navcanvas-builder-open');

            const itemId = this.itemId;
            try {
                const data = await this.request('navcanvas_load_mega_menu');
                if (itemId !== this.itemId || !this.isOpen()) return;
                this.exists = Boolean(data.design);
                this.reset(data.design ? normalize(data.design) : makeDesign());
            } catch (error) {
                // Never fall back to an empty design here: saving it would wipe the real one.
                this.$canvas.html(`<div class="navcanvas-state"><h3>${esc(__('This mega menu could not be loaded', 'navcanvas'))}</h3><p>${esc(error.message)}</p>
                    <button type="button" class="navcanvas-btn navcanvas-btn-primary" data-action="retry">${esc(__('Try again', 'navcanvas'))}</button></div>`);
            }
        }

        async save() {
            if (!this.design || this.saving) return false;
            this.flushHistory();
            this.saving = true;
            $('.navcanvas-save-design').prop('disabled', true);
            this.setStatus(__('Saving…', 'navcanvas'));
            const json = JSON.stringify(this.design);
            let ok = false;

            try {
                await this.request('navcanvas_save_mega_menu', { design_data: json });
                this.savedJson = json;
                this.exists = true;
                this.setButtonState(this.design.global_settings.enabled ? 'active' : 'disabled');
                ok = true;
            } catch (error) {
                this.toast(error.message, { type: 'error' });
            }

            this.saving = false;
            $('.navcanvas-save-design').prop('disabled', false);
            this.updateDirty();
            if (ok && !this.isDirty()) this.setStatus(__('Saved', 'navcanvas'));
            return ok;
        }

        async requestClose() {
            if (this.design && this.isDirty()) {
                const choice = await this.dialog({
                    title: __('Save your changes?', 'navcanvas'),
                    message: __('This mega menu has changes that are not saved yet.', 'navcanvas'),
                    buttons: [['cancel', __('Keep editing', 'navcanvas')], ['discard', __('Discard', 'navcanvas'), 'danger'], ['save', __('Save', 'navcanvas'), 'primary']],
                });
                if (choice === 'cancel') return;
                if (choice === 'save' && !(await this.save())) return;
            }
            this.close();
        }

        close() {
            this.destroyEditors();
            this.design = null;
            this.$root.prop('hidden', true);
            $('body').removeClass('navcanvas-builder-open');
            if (this.opener) this.opener.focus();
        }

        async removeMenu() {
            const choice = await this.dialog({
                title: __('Remove this mega menu?', 'navcanvas'),
                message: __('The design is deleted and the menu item goes back to a normal link. This cannot be undone. To hide it temporarily, switch off "Enabled" instead.', 'navcanvas'),
                buttons: [['cancel', __('Cancel', 'navcanvas')], ['remove', __('Remove', 'navcanvas'), 'danger']],
            });
            if (choice !== 'remove') return;
            try {
                if (this.exists) await this.request('navcanvas_delete_mega_menu');
                this.setButtonState('none');
                this.close();
            } catch (error) {
                this.toast(error.message, { type: 'error' });
            }
        }

        isOpen() { return !this.$root.prop('hidden'); }

        setButtonState(state) {
            $(this.opener).closest('.navcanvas-menu-item-control').attr('data-state', state);
        }

        /* ------------------------------------------------------ History / dirty */

        reset(design) {
            this.design = design;
            this.savedJson = JSON.stringify(design);
            this.history = [this.savedJson];
            this.historyIndex = 0;
            this.renderAll();
        }

        replaceDesign(design) {
            this.design = design;
            this.selection = { kind: 'none' };
            this.commit();
            this.renderAll();
        }

        /** Call after every change. Typing is grouped into one undo step. */
        changed(immediate = false) {
            clearTimeout(this.historyTimer);
            if (immediate) this.commit(); else this.historyTimer = setTimeout(() => this.commit(), 500);
            this.updateDirty();
        }

        commit() {
            clearTimeout(this.historyTimer);
            this.historyTimer = null;
            const json = JSON.stringify(this.design);
            if (json !== this.history[this.historyIndex]) {
                this.history = this.history.slice(Math.max(0, this.historyIndex - 98), this.historyIndex + 1).concat(json);
                this.historyIndex = this.history.length - 1;
            }
            this.updateDirty();
            this.refreshPreview();
        }

        flushHistory() { if (this.historyTimer) this.commit(); }

        travel(step) {
            if (!this.design) return;
            this.flushHistory();
            const json = this.history[this.historyIndex + step];
            if (!json) return;
            this.historyIndex += step;
            this.design = JSON.parse(json);
            if (this.selection.kind !== 'global' && !this.target()) this.selection = { kind: 'none' };
            this.renderAll();
            this.refreshPreview();
        }

        isDirty() { return Boolean(this.design) && JSON.stringify(this.design) !== this.savedJson; }

        updateDirty() {
            const dirty = this.isDirty();
            if (dirty) this.setStatus(__('Unsaved changes', 'navcanvas'));
            else if (!this.saving) this.setStatus('');
            this.$root.toggleClass('navcanvas-dirty', dirty);
            $('[data-action="undo"]').prop('disabled', !(this.historyIndex > 0 || this.historyTimer));
            $('[data-action="redo"]').prop('disabled', !(this.history && this.historyIndex < this.history.length - 1));
        }

        setStatus(text) { $('.navcanvas-save-status').text(text); }

        /* ----------------------------------------------------------- Model access */

        /** Locate an element by ID: { kind, node, list, index, section, column }. */
        find(id) {
            const { sections } = this.design;
            for (let s = 0; s < sections.length; s++) {
                const section = sections[s];
                if (section.id === id) return { kind: 'section', node: section, list: sections, index: s, section };
                for (let c = 0; c < section.columns.length; c++) {
                    const column = section.columns[c];
                    if (column.id === id) return { kind: 'column', node: column, list: section.columns, index: c, section };
                    const w = column.widgets.findIndex(widget => widget.id === id);
                    if (w > -1) return { kind: 'widget', node: column.widgets[w], list: column.widgets, index: w, section, column };
                }
            }
            return null;
        }

        /** The object the settings panel edits. */
        target() {
            if (this.selection.kind === 'global') return this.design.global_settings;
            const found = this.selection.id && this.find(this.selection.id);
            return found ? found.node : null;
        }

        structureChanged() {
            this.renderCanvas();
            this.changed(true);
        }

        addSection(layout) {
            const section = makeSection(layout.split('-').map(width => makeColumn(width + '%')));
            this.design.sections.push(section);
            this.structureChanged();
            this.select('column', section.columns[0].id);
            this.scrollTo(section.id);
        }

        applyLayout(section, layout) {
            const widths = layout.split('-').map(width => width + '%');
            while (section.columns.length > widths.length) {
                // Keep the widgets of removed columns.
                const removed = section.columns.pop();
                section.columns[widths.length - 1].widgets.push(...removed.widgets);
            }
            widths.forEach((width, i) => {
                if (section.columns[i]) section.columns[i].width = width;
                else section.columns.push(makeColumn(width));
            });
            this.structureChanged();
            this.renderSettings();
        }

        evenWidths(section) {
            const width = Math.floor(10000 / section.columns.length) / 100 + '%';
            section.columns.forEach(column => { column.width = width; });
        }

        addWidget(type, columnId, index) {
            let found = columnId && this.find(columnId);
            if (!found) {
                const selected = this.selection.id && this.find(this.selection.id);
                if (selected) {
                    found = { node: selected.kind === 'widget' ? selected.column : selected.kind === 'column' ? selected.node : selected.section.columns[0] };
                    if (selected.kind === 'widget') index = selected.index + 1;
                }
            }
            if (!found) {
                if (!this.design.sections.length) this.design.sections.push(makeSection([makeColumn('100%')]));
                found = { node: this.design.sections[this.design.sections.length - 1].columns[0] };
            }
            const widget = makeWidget(type);
            found.node.widgets.splice(index === undefined ? found.node.widgets.length : index, 0, widget);
            this.tab = 'content';
            this.structureChanged();
            this.select('widget', widget.id);
            this.scrollTo(widget.id);
        }

        duplicate(id) {
            const { node, list, index, kind, section } = this.find(id);
            const copy = clone(node);
            const renew = (item, prefix) => { item.id = uid(prefix); };
            renew(copy, kind === 'column' ? 'col' : kind);
            (copy.columns || []).forEach(column => { renew(column, 'col'); column.widgets.forEach(widget => renew(widget, 'widget')); });
            (copy.widgets || []).forEach(widget => renew(widget, 'widget'));
            list.splice(index + 1, 0, copy);
            if (kind === 'column') this.evenWidths(section);
            this.structureChanged();
            this.select(kind, copy.id);
        }

        remove(id) {
            const { list, index, kind, section } = this.find(id);
            if (kind === 'column' && list.length === 1) {
                this.toast(__('A section needs at least one column. Delete the section instead.', 'navcanvas'));
                return;
            }
            list.splice(index, 1);
            if (kind === 'column') this.evenWidths(section);
            if (!this.target()) this.selection = { kind: 'none' };
            this.structureChanged();
            this.renderSettings();
            const names = { widget: __('Widget deleted', 'navcanvas'), column: __('Column deleted', 'navcanvas'), section: __('Section deleted', 'navcanvas') };
            this.toast(names[kind], { action: [__('Undo', 'navcanvas'), () => this.travel(-1)] });
        }

        move(id, step) {
            const { list, index, node, kind } = this.find(id);
            if (!list[index + step]) return;
            list.splice(index, 1);
            list.splice(index + step, 0, node);
            this.structureChanged();
            this.select(kind, id);
            this.$canvas.find(`[data-id="${id}"]`).find(`[data-action="${step < 0 ? 'up' : 'down'}"]`).first().trigger('focus');
        }

        /* --------------------------------------------------------------- Canvas */

        renderAll() {
            $('#navcanvas-enabled').prop('checked', this.design.global_settings.enabled !== false);
            this.renderCanvas();
            this.renderSettings();
            this.updateDirty();
        }

        renderPalette() {
            $('#navcanvas-widgets-list').html(config.widgets.map(widget => `
                <button type="button" class="navcanvas-palette-item" data-widget-type="${esc(widget.type)}">
                    ${iconHtml(widget.icon)}<span>${esc(widget.name)}</span>
                </button>`).join(''));
        }

        renderCanvas() {
            if (!this.design.sections.length) {
                this.$canvas.html(`
                    <div class="navcanvas-state">
                        <h3>${esc(__('Choose a starting point', 'navcanvas'))}</h3>
                        <p>${esc(__('You can change everything afterwards.', 'navcanvas'))}</p>
                        ${this.templatesHtml()}
                    </div>`);
                return;
            }

            const tool = (action, icon, label, disabled) => `<button type="button" class="navcanvas-tool" data-action="${action}" aria-label="${esc(label)}" title="${esc(label)}"${disabled ? ' disabled' : ''}><span class="dashicons dashicons-${icon}" aria-hidden="true"></span></button>`;
            const selected = id => (this.selection.id === id ? ' is-selected' : '');
            const { sections } = this.design;

            const widgetHtml = (widget, i, list) => `
                <div class="navcanvas-widget${selected(widget.id)}" data-kind="widget" data-id="${widget.id}">
                    <div class="navcanvas-bar navcanvas-widget-bar">
                        <button type="button" class="navcanvas-bar-title" data-action="select">${iconHtml(WIDGETS[widget.type].icon)}${esc(WIDGETS[widget.type].name)}</button>
                        <span class="navcanvas-tools">
                            ${tool('up', 'arrow-up-alt2', __('Move up', 'navcanvas'), i === 0)}
                            ${tool('down', 'arrow-down-alt2', __('Move down', 'navcanvas'), i === list.length - 1)}
                            ${tool('duplicate', 'admin-page', __('Duplicate widget', 'navcanvas'))}
                            ${tool('remove', 'trash', __('Delete widget', 'navcanvas'))}
                        </span>
                    </div>
                    <div class="navcanvas-widget-content">${this.widgetPreview(widget)}</div>
                </div>`;

            const columnHtml = (column, i, list) => `
                <div class="navcanvas-column${selected(column.id)}" data-kind="column" data-id="${column.id}" style="flex:${parseFloat(column.width) || 1} 1 0">
                    <div class="navcanvas-bar navcanvas-column-bar">
                        <button type="button" class="navcanvas-bar-title" data-action="select">${esc(sprintf(__('Column %d', 'navcanvas'), i + 1))} <small>${esc(column.width)}</small></button>
                        <span class="navcanvas-tools">
                            ${tool('duplicate', 'admin-page', __('Duplicate column', 'navcanvas'))}
                            ${list.length > 1 ? tool('remove', 'trash', __('Delete column', 'navcanvas')) : ''}
                        </span>
                    </div>
                    <div class="navcanvas-column-content">${column.widgets.map(widgetHtml).join('')}</div>
                </div>`;

            this.$canvas.html(sections.map((section, i) => `
                <section class="navcanvas-section${selected(section.id)}" data-kind="section" data-id="${section.id}">
                    <div class="navcanvas-bar navcanvas-section-bar">
                        <button type="button" class="navcanvas-bar-title" data-action="select">${esc(sprintf(__('Section %d', 'navcanvas'), i + 1))}</button>
                        <span class="navcanvas-tools">
                            <button type="button" class="navcanvas-tool navcanvas-tool-text" data-action="add-column"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>${esc(__('Column', 'navcanvas'))}</button>
                            ${tool('up', 'arrow-up-alt2', __('Move up', 'navcanvas'), i === 0)}
                            ${tool('down', 'arrow-down-alt2', __('Move down', 'navcanvas'), i === sections.length - 1)}
                            ${tool('duplicate', 'admin-page', __('Duplicate section', 'navcanvas'))}
                            ${tool('remove', 'trash', __('Delete section', 'navcanvas'))}
                        </span>
                    </div>
                    <div class="navcanvas-columns">${section.columns.map(columnHtml).join('')}</div>
                </section>`).join('') + `<div class="navcanvas-add-section">${this.layoutsHtml('add-layout', __('Add a section', 'navcanvas'))}</div>`);

            this.initSorting();
        }

        templatesHtml() {
            const card = (template, picture) => `
                <button type="button" class="navcanvas-template" data-action="template" data-template="${TEMPLATES.indexOf(template)}">
                    ${picture}<strong>${esc(template.name)}</strong><span>${esc(template.description)}</span>
                </button>`;

            return `
                <h4 class="navcanvas-templates-title">${esc(__('Samples', 'navcanvas'))}</h4>
                <div class="navcanvas-templates navcanvas-samples">${TEMPLATES.filter(t => t.id).map(t =>
                    card(t, `<img src="${esc(config.samples_url + t.id)}.webp" width="640" height="270" alt="">`)).join('')}</div>
                <h4 class="navcanvas-templates-title">${esc(__('Simple layouts', 'navcanvas'))}</h4>
                <div class="navcanvas-templates">${TEMPLATES.filter(t => !t.id).map(t =>
                    card(t, `<span class="navcanvas-shape" aria-hidden="true">${t.shape.map(width => `<i style="flex:${width}"></i>`).join('')}</span>`)).join('')}</div>`;
        }

        layoutsHtml(action, label) {
            return `<div class="navcanvas-layouts" role="group" aria-label="${esc(label)}"><span class="navcanvas-layouts-label">${esc(label)}</span>
                ${LAYOUTS.map(([layout, name]) => `<button type="button" data-action="${action}" data-layout="${layout}" aria-label="${esc(name)}" title="${esc(name)}">
                    <span class="navcanvas-shape" aria-hidden="true">${layout.split('-').map(width => `<i style="flex:${width}"></i>`).join('')}</span></button>`).join('')}</div>`;
        }

        /** A light sketch of the content; the Preview mode shows the real thing. */
        widgetPreview(widget) {
            const s = widget.settings;
            const t = widget.styles.typography || {};
            const muted = text => `<span class="navcanvas-muted">${esc(text)}</span>`;
            const option = key => {
                const field = WIDGETS[widget.type].fields.find(f => f.key === key);
                const match = field && field.options.find(([value]) => value === String(s[key]));
                return match ? match[1] : '';
            };
            const icon = name => (name ? `<i class="${esc(name)}" aria-hidden="true"></i> ` : '');
            const items = (list, label) => `<ul>${list.slice(0, 5).map(item => `<li>${icon(item.icon)}${esc(item[label])}</li>`).join('')}</ul>` +
                (list.length > 5 ? muted(sprintf(__('+ %d more', 'navcanvas'), list.length - 5)) : '');

            switch (widget.type) {
                case 'heading': return `<strong class="navcanvas-sketch-heading" style="text-align:${esc(t.text_align || '')}">${esc(s.title)}</strong>`;
                case 'text_editor': {
                    const text = textOf(s.content);
                    return text ? `<p>${esc(text.slice(0, 140))}${text.length > 140 ? '…' : ''}</p>` : muted(__('Empty text', 'navcanvas'));
                }
                case 'image': return s.url ? `<img src="${esc(s.url)}" alt="">` : muted(__('No image selected', 'navcanvas'));
                case 'button': return `<span class="navcanvas-sketch-button" style="background:${esc(s.background_color)};color:${esc(s.color)}">${icon(s.icon)}${esc(s.text)}</span>`;
                case 'link_list': return (s.title ? `<strong>${esc(s.title)}</strong>` : '') + items(s.items, 'text');
                case 'icon_list': return items(s.items, 'text');
                case 'social_icons': return items(s.items, 'label');
                case 'menu_list': return muted(s.menu ? option('menu') : __('Select a menu', 'navcanvas'));
                case 'posts': return muted(sprintf('%1$s × %2$s', option('post_type') || s.post_type, s.count));
                case 'recent_posts': return muted(sprintf(_n('%d post', '%d posts', Number(s.count), 'navcanvas'), s.count));
                case 'categories': return muted(option('taxonomy'));
                case 'divider': return `<hr style="border:0;border-top:2px ${esc(s.style)} ${esc(s.color)}">`;
                case 'shortcode': return s.shortcode ? `<code>${esc(s.shortcode)}</code>` : muted(__('No shortcode entered', 'navcanvas'));
                case 'custom_html': return s.html ? `<code>${esc(s.html.slice(0, 100))}</code>` : muted(__('No HTML entered', 'navcanvas'));
                default: return '';
            }
        }

        scrollTo(id) {
            const element = this.$canvas.find(`[data-id="${id}"]`)[0];
            if (element) element.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }

        initSorting() {
            const sync = () => { clearTimeout(this.syncTimer); this.syncTimer = setTimeout(() => this.syncFromDom(), 0); };
            const common = { placeholder: 'navcanvas-drop-placeholder', forcePlaceholderSize: true, tolerance: 'pointer', cancel: 'input, .navcanvas-tools', distance: 5, update: sync };

            this.$canvas.find('.navcanvas-column-content').sortable({ ...common, items: '> .navcanvas-widget, > .navcanvas-palette-item', connectWith: '.navcanvas-column-content', handle: '.navcanvas-widget-bar' });
            this.$canvas.find('.navcanvas-columns').sortable({ ...common, items: '> .navcanvas-column', handle: '.navcanvas-column-bar', axis: 'x', // jQuery UI only treats a flex row as horizontal with this axis.
                start: (e, ui) => ui.placeholder.css('flex', ui.item.css('flex')) });
            this.$canvas.sortable({ ...common, items: '> .navcanvas-section', handle: '.navcanvas-section-bar', axis: 'y' });

            $('.navcanvas-palette-item', '#navcanvas-widgets-list').each((_, element) => {
                const $item = $(element);
                if ($item.data('ui-draggable')) $item.draggable('destroy');
                $item.draggable({
                    cancel: '', distance: 5, revert: 'invalid', revertDuration: 150, appendTo: this.$root, zIndex: 10,
                    connectToSortable: this.$canvas.find('.navcanvas-column-content'),
                    helper: () => $item.clone().addClass('is-dragging').width($item.outerWidth()),
                    start: () => { this.dragged = true; },
                    stop: () => setTimeout(() => { this.dragged = false; }, 50),
                });
            });
        }

        /** After a drop the DOM order is the truth; rebuild the model from it. */
        syncFromDom() {
            const nodes = {};
            this.design.sections.forEach(section => {
                nodes[section.id] = section;
                section.columns.forEach(column => {
                    nodes[column.id] = column;
                    column.widgets.forEach(widget => { nodes[widget.id] = widget; });
                });
            });

            let added = null;
            this.design.sections = this.$canvas.children('.navcanvas-section').toArray().map(sectionEl => {
                const section = nodes[sectionEl.dataset.id];
                section.columns = $(sectionEl).find('> .navcanvas-columns > .navcanvas-column').toArray().map(columnEl => {
                    const column = nodes[columnEl.dataset.id];
                    column.widgets = $(columnEl).find('> .navcanvas-column-content').children('.navcanvas-widget, .navcanvas-palette-item').toArray().map(element =>
                        (element.dataset.id ? nodes[element.dataset.id] : (added = makeWidget(element.dataset.widgetType))));
                    return column;
                });
                return section;
            });

            this.structureChanged();
            if (added) {
                this.tab = 'content';
                this.select('widget', added.id);
            }
        }

        select(kind, id) {
            this.selection = { kind, id };
            this.$canvas.find('.is-selected').removeClass('is-selected');
            if (id) this.$canvas.find(`[data-id="${id}"]`).addClass('is-selected');
            this.renderSettings();
        }

        /* ------------------------------------------------------- Settings panel */

        panels() {
            const target = this.target();
            switch (this.selection.kind) {
                case 'widget': {
                    const widget = WIDGETS[target.type];
                    const config = widget.style_config;
                    return {
                        title: widget.name,
                        icon: widget.icon,
                        tabs: {
                            content: [{ base: 'settings', fields: widget.fields }],
                            style: [
                                ...widget.style_sections.map(section => ({ ...section, base: 'settings' })),
                                ...styleGroups(Object.keys(GROUPS).filter(name => config[name])),
                            ],
                            advanced: [...(config.responsive ? RESPONSIVE : []), cssGroup('settings')],
                        },
                    };
                }
                case 'column':
                    return {
                        title: __('Column', 'navcanvas'),
                        icon: 'dashicons-columns',
                        tabs: {
                            content: [{ fields: [
                                { key: 'width', type: 'text', label: __('Width', 'navcanvas'), placeholder: '50%, 300px, 1fr, auto' },
                                { key: 'styles.vertical_align', type: 'select', label: __('Vertical alignment', 'navcanvas'), options: [DEFAULT, ['flex-start', __('Top', 'navcanvas')], ['center', __('Center', 'navcanvas')], ['flex-end', __('Bottom', 'navcanvas')], ['stretch', __('Stretch', 'navcanvas')]] },
                            ] }],
                            style: styleGroups(['background', 'spacing', 'border']),
                            advanced: [...RESPONSIVE, cssGroup('styles')],
                        },
                    };
                case 'section':
                    return {
                        title: __('Section', 'navcanvas'),
                        icon: 'dashicons-align-wide',
                        tabs: {
                            content: [{ html: this.layoutsHtml('apply-layout', __('Column layout', 'navcanvas')), base: 'styles', fields: [
                                { key: 'columns_gap', type: 'size', label: __('Gap between columns', 'navcanvas'), placeholder: '30px' },
                                { key: 'max_width', type: 'size', label: __('Maximum content width', 'navcanvas'), placeholder: '1200px' },
                                { key: 'min_height', type: 'size', label: __('Minimum height', 'navcanvas'), placeholder: '200px' },
                            ] }],
                            style: styleGroups(['background', 'spacing', 'border']),
                            advanced: [...RESPONSIVE, cssGroup('styles')],
                        },
                    };
                case 'global':
                    return { title: __('Menu settings', 'navcanvas'), icon: 'dashicons-admin-generic', tabs: { content: GLOBAL_GROUPS } };
                default:
                    return null;
            }
        }

        renderSettings() {
            const scroll = this.$settings.find('.navcanvas-settings-body').scrollTop();
            this.destroyEditors();
            const panel = this.selection.kind === 'none' ? null : this.panels();

            if (!panel) {
                this.$settings.html(`<div class="navcanvas-panel-head"><h3>${esc(__('Settings', 'navcanvas'))}</h3></div>
                    <p class="navcanvas-settings-empty">${esc(__('Select a widget, column or section to change it.', 'navcanvas'))}</p>`);
                return;
            }

            const names = { content: __('Content', 'navcanvas'), style: __('Style', 'navcanvas'), advanced: __('Advanced', 'navcanvas') };
            const tabs = Object.keys(panel.tabs);
            const tab = tabs.includes(this.tab) ? this.tab : tabs[0];

            this.$settings.html(`
                <div class="navcanvas-panel-head"><h3>${iconHtml(panel.icon)}${esc(panel.title)}</h3></div>
                ${tabs.length > 1 ? `<div class="navcanvas-tabs" role="tablist">${tabs.map(name => `
                    <button type="button" role="tab" id="navcanvas-tab-${name}" data-tab="${name}" aria-controls="navcanvas-tabpanel" aria-selected="${name === tab}" tabindex="${name === tab ? 0 : -1}">${esc(names[name])}</button>`).join('')}</div>` : ''}
                <div class="navcanvas-settings-body" id="navcanvas-tabpanel"${tabs.length > 1 ? ` role="tabpanel" aria-labelledby="navcanvas-tab-${tab}"` : ''}>
                    ${panel.tabs[tab].map((group, i) => this.groupHtml(group, i, tab)).join('')}
                </div>`);

            this.applyConditions();
            this.initEditors();
            this.$settings.find('.navcanvas-settings-body').scrollTop(scroll);
        }

        groupHtml(group, index, tab) {
            const prefix = group.base ? group.base + '.' : '';
            const fields = (group.html || '') + group.fields.map(field => this.fieldHtml(field, prefix)).join('');
            if (!group.label) return `<div class="navcanvas-fields">${fields}</div>`;

            const key = [this.selection.kind, tab, group.label].join('|');
            const open = this.openGroups[key] === undefined ? index === 0 : this.openGroups[key];
            return `<details class="navcanvas-group" data-group="${esc(key)}"${open ? ' open' : ''}><summary>${esc(group.label)}</summary><div class="navcanvas-fields">${fields}</div></details>`;
        }

        fieldHtml(field, prefix) {
            const path = prefix + field.key;
            const id = 'navcanvas-f-' + path.replace(/\W/g, '-');
            const value = getPath(this.target(), path);
            const text = value === undefined || value === null ? '' : value;
            const condition = field.show_if ? ` data-show-if="${esc(JSON.stringify([prefix + field.show_if[0], field.show_if[1]]))}"` : '';
            const help = field.help ? `<p class="navcanvas-help" id="${id}-help">${esc(field.help)}</p>` : '';
            const attrs = `id="${id}" data-path="${esc(path)}" data-type="${esc(field.type)}"${field.help ? ` aria-describedby="${id}-help"` : ''}`;
            const placeholder = esc(field.placeholder || { size: __('e.g. 16px', 'navcanvas'), box: __('e.g. 10px 20px', 'navcanvas'), url: 'https://' }[field.type] || '');
            const wrap = (control, label = `<label for="${id}">${esc(field.label)}</label>`) => `<div class="navcanvas-field navcanvas-field-${esc(field.type)}"${condition}>${label}${control}${help}</div>`;

            switch (field.type) {
                case 'checkbox':
                    return wrap(`<label class="navcanvas-switch"><input type="checkbox" role="switch" ${attrs}${value ? ' checked' : ''}><span class="navcanvas-switch-track" aria-hidden="true"></span><span>${esc(field.label)}</span></label>`, '');

                case 'select':
                    return wrap(`<select ${attrs}>${field.options.map(([v, label]) => `<option value="${esc(v)}"${String(text) === v ? ' selected' : ''}>${esc(label)}</option>`).join('')}</select>`);

                case 'number':
                    return wrap(`<input type="number" ${attrs} value="${esc(text)}"${field.min !== undefined ? ` min="${field.min}"` : ''}${field.max !== undefined ? ` max="${field.max}"` : ''}>`);

                case 'color':
                    return wrap(`<div class="navcanvas-color"><input type="color" data-color-for="${id}" value="${this.hex(text)}" aria-label="${esc(sprintf(__('Pick: %s', 'navcanvas'), field.label))}"><input type="text" ${attrs} value="${esc(text)}" placeholder="${esc(__('Default', 'navcanvas'))}" spellcheck="false">
                        <button type="button" class="navcanvas-tool" data-action="clear-field" aria-label="${esc(sprintf(__('Clear: %s', 'navcanvas'), field.label))}" title="${esc(__('Clear', 'navcanvas'))}"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button></div>`);

                case 'editor':
                    return wrap(`<textarea ${attrs} rows="8" class="navcanvas-rich-text">${esc(text)}</textarea>`);

                case 'code':
                case 'shortcode':
                    return wrap(`<textarea ${attrs} rows="${field.type === 'code' ? 8 : 3}" class="code" spellcheck="false" placeholder="${placeholder}">${esc(text)}</textarea>`);

                case 'link': {
                    const link = value && typeof value === 'object' ? value : { url: value || '' };
                    return wrap(`<input type="text" inputmode="url" id="${id}" data-path="${esc(path)}.url" data-type="url" value="${esc(link.url)}" placeholder="https://">
                        <label class="navcanvas-check"><input type="checkbox" data-path="${esc(path)}.target" data-type="target"${link.target === '_blank' ? ' checked' : ''}>${esc(__('Open in new tab', 'navcanvas'))}</label>
                        <label class="navcanvas-check"><input type="checkbox" data-path="${esc(path)}.nofollow" data-type="checkbox"${link.nofollow ? ' checked' : ''}>${esc(__('Add nofollow', 'navcanvas'))}</label>`);
                }

                case 'image':
                    return wrap(`<div class="navcanvas-image">${text ? `<img src="${esc(text)}" alt="">` : ''}
                        <div class="navcanvas-row"><button type="button" class="navcanvas-btn" data-action="pick-image" data-for="${id}">${esc(text ? __('Replace image', 'navcanvas') : __('Select image', 'navcanvas'))}</button>
                        ${text ? `<button type="button" class="navcanvas-btn" data-action="clear-field">${esc(__('Remove', 'navcanvas'))}</button>` : ''}</div>
                        <input type="text" inputmode="url" ${attrs} value="${esc(text)}" placeholder="https://"></div>`);

                case 'icon':
                    return wrap(`<div class="navcanvas-icon"><span class="navcanvas-icon-sample" aria-hidden="true">${text ? `<i class="${esc(text)}"></i>` : ''}</span>
                        <input type="text" ${attrs} value="${esc(text)}" placeholder="fas fa-star" spellcheck="false">
                        <button type="button" class="navcanvas-btn" data-action="pick-icon" data-for="${id}">${esc(__('Browse', 'navcanvas'))}</button></div>`);

                case 'repeater':
                    return wrap(this.repeaterHtml(field, path, Array.isArray(value) ? value : []), `<span class="navcanvas-field-label">${esc(field.label)}</span>`);

                default:
                    return wrap(`<input type="text"${field.type === 'url' ? ' inputmode="url"' : ''} ${attrs} value="${esc(text)}" placeholder="${placeholder}">`);
            }
        }

        repeaterHtml(field, path, items) {
            const tool = (action, icon, label, disabled) => `<button type="button" class="navcanvas-tool" data-action="${action}" aria-label="${esc(label)}" title="${esc(label)}"${disabled ? ' disabled' : ''}><span class="dashicons dashicons-${icon}" aria-hidden="true"></span></button>`;
            return `<div class="navcanvas-repeater" data-repeater="${esc(path)}">${items.map((item, i) => `
                <details class="navcanvas-repeater-item" data-index="${i}"${this.openItem === path + '.' + i ? ' open' : ''}>
                    <summary><span class="navcanvas-repeater-title">${esc(item[field.title_field] || sprintf(__('Item %d', 'navcanvas'), i + 1))}</span>
                        <span class="navcanvas-tools">
                            ${tool('item-up', 'arrow-up-alt2', __('Move up', 'navcanvas'), i === 0)}
                            ${tool('item-down', 'arrow-down-alt2', __('Move down', 'navcanvas'), i === items.length - 1)}
                            ${tool('item-remove', 'trash', __('Delete item', 'navcanvas'))}
                        </span></summary>
                    <div class="navcanvas-fields">${field.fields.map(sub => this.fieldHtml(sub, `${path}.${i}.`)).join('')}</div>
                </details>`).join('')}
                <button type="button" class="navcanvas-btn" data-action="item-add"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>${esc(__('Add item', 'navcanvas'))}</button></div>`;
        }

        editRepeater(button, action) {
            const path = button.closest('[data-repeater]').dataset.repeater;
            const items = clone(getPath(this.target(), path) || []);
            const item = button.closest('.navcanvas-repeater-item');
            const index = item ? Number(item.dataset.index) : items.length;

            if (action === 'item-add') {
                // Start from the keys of the existing items, so a new one is complete.
                items.push(Object.fromEntries(Object.entries(items[0] || {}).map(([key, value]) => [key, typeof value === 'boolean' ? false : ''])));
                this.openItem = path + '.' + index;
            } else if (action === 'item-remove') {
                items.splice(index, 1);
                this.openItem = null;
            } else {
                const to = index + (action === 'item-up' ? -1 : 1);
                items.splice(to, 0, items.splice(index, 1)[0]);
                this.openItem = null;
            }

            setPath(this.target(), path, items);
            this.structureChanged();
            this.renderSettings();
            if (action === 'item-add') this.$settings.find('.navcanvas-repeater-item[open] input').first().trigger('focus');
        }

        hex(value) {
            if (!value) return '#ffffff';
            const context = document.createElement('canvas').getContext('2d');
            context.fillStyle = '#ffffff';
            context.fillStyle = value;
            const match = /^rgba\((\d+), (\d+), (\d+)/.exec(context.fillStyle);
            return match ? '#' + match.slice(1).map(n => Number(n).toString(16).padStart(2, '0')).join('') : context.fillStyle;
        }

        applyConditions() {
            const target = this.target();
            this.$settings.find('[data-show-if]').each((_, element) => {
                const [path, expected] = JSON.parse(element.dataset.showIf);
                const value = getPath(target, path);
                element.hidden = typeof expected === 'boolean' ? Boolean(value) !== expected : String(value || '') !== expected;
            });
        }

        onFieldInput(element) {
            const { path, type } = element.dataset;
            const target = this.target();
            if (!path || !target) return;

            let value = element.value;
            if (type === 'checkbox') value = element.checked;
            else if (type === 'target') value = element.checked ? '_blank' : '_self';
            else if (type === 'number') value = value === '' ? '' : Number(value);

            if (['size', 'box', 'color'].includes(type)) {
                element.setAttribute('aria-invalid', String(!isValidCss(type, value.trim())));
            }

            const $field = $(element).closest('.navcanvas-field');
            if (type === 'color') $field.find('input[type="color"]').val(this.hex(value));
            if (type === 'icon') $field.find('.navcanvas-icon-sample').html(value ? `<i class="${esc(value)}"></i>` : '');

            // "link" used to be stored as a plain string.
            const parent = path.replace(/\.(url|target|nofollow)$/, '');
            if (parent !== path && typeof getPath(target, parent) === 'string') setPath(target, parent, { url: getPath(target, parent), target: '_self', nofollow: false });

            setPath(target, path, value);

            const $item = $(element).closest('.navcanvas-repeater-item');
            if ($item.length && /\.(text|label)$/.test(path)) $item.find('.navcanvas-repeater-title').text(value || sprintf(__('Item %d', 'navcanvas'), Number($item.data('index')) + 1));

            this.applyConditions();
            this.refreshSketch();
            this.changed();
        }

        /** Update the edited element on the canvas without rebuilding it (keeps drag handles and focus). */
        refreshSketch() {
            const { kind, id } = this.selection;
            if (kind === 'widget') {
                this.$canvas.find(`[data-id="${id}"] > .navcanvas-widget-content`).html(this.widgetPreview(this.target()));
            } else if (kind === 'column') {
                const { width } = this.target();
                this.$canvas.find(`[data-id="${id}"]`).css('flex', `${parseFloat(width) || 1} 1 0`).find('> .navcanvas-bar small').text(width);
            }
        }

        /* ---------------------------------------------------------- Rich text */

        initEditors() {
            if (!wp.editor || !wp.editor.initialize) return;
            this.$settings.find('textarea.navcanvas-rich-text').each((_, textarea) => {
                wp.editor.initialize(textarea.id, {
                    tinymce: {
                        wpautop: false,
                        height: 220,
                        toolbar1: 'bold,italic,underline,bullist,numlist,link,unlink,removeformat',
                        toolbar2: '',
                        setup: editor => {
                            editor.on('input change undo redo', () => {
                                const html = editor.getContent();
                                if (html !== textarea.value) {
                                    textarea.value = html;
                                    this.onFieldInput(textarea);
                                }
                            });
                        },
                    },
                    quicktags: { buttons: 'strong,em,link,ul,ol,li' },
                    mediaButtons: false,
                });
            });
        }

        destroyEditors() {
            this.$settings.find('textarea.navcanvas-rich-text').each((_, textarea) => {
                if (wp.editor && wp.editor.remove) wp.editor.remove(textarea.id);
            });
        }

        /* -------------------------------------------------------------- Preview */

        setMode(mode) {
            this.mode = mode;
            this.$root.attr('data-mode', mode);
            $('[data-mode]', this.$root).each((_, button) => button.setAttribute('aria-pressed', String(button.dataset.mode === mode)));
            this.$canvas.prop('hidden', mode !== 'edit');
            $('#navcanvas-preview').prop('hidden', mode !== 'preview');
            this.refreshPreview();
        }

        setDevice(device) {
            this.device = device;
            $('[data-device]').each((_, button) => button.setAttribute('aria-pressed', String(button.dataset.device === device)));
            this.refreshPreview();
        }

        refreshPreview() {
            if (this.mode !== 'preview' || !this.design) return;
            clearTimeout(this.previewTimer);
            this.previewTimer = setTimeout(async () => {
                const ticket = this.previewTicket = {};
                const $preview = $('#navcanvas-preview').addClass('is-loading').attr('data-device', this.device);
                try {
                    const { html, css } = await this.request('navcanvas_preview_mega_menu', { design_data: JSON.stringify(this.design) });
                    if (ticket !== this.previewTicket) return;
                    this.showPreview(html, css);
                } catch (error) {
                    if (ticket === this.previewTicket) this.toast(error.message, { type: 'error' });
                }
                $preview.removeClass('is-loading');
            }, 250);
        }

        showPreview(html, css) {
            const g = this.design.global_settings;
            const iframe = $('#navcanvas-preview iframe')[0];
            const mobile = iframe.clientWidth <= (g.breakpoint || 0);
            const width = !mobile && g.width_mode === 'custom' && g.width ? `max-width:${esc(/^\d+$/.test(g.width) ? g.width + 'px' : g.width)};` : '';
            iframe.srcdoc = `<!DOCTYPE html><html><head><base href="${esc(location.origin)}/">
                ${config.preview_css.map(url => `<link rel="stylesheet" href="${esc(url)}">`).join('')}
                <style>body{margin:0;padding:${mobile ? 0 : 24}px;background:#e9eaee;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}a,button,input{pointer-events:none}
                .navcanvas-mega-menu.navcanvas-mega-menu{--navcanvas-available:none;max-height:none;margin:0 auto;${width}}</style><style>${css}</style></head>
                <body><div class="${mobile ? 'navcanvas-is-mobile' : ''}">${html || `<p style="text-align:center">${esc(__('Nothing to preview yet.', 'navcanvas'))}</p>`}</div></body></html>`;
        }

        /* ------------------------------------------------------- Import / export */

        exportDesign() {
            const url = URL.createObjectURL(new Blob([JSON.stringify(this.design, null, 2)], { type: 'application/json' }));
            const name = ($('#navcanvas-menu-item-title').text().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'menu');
            $('<a>', { href: url, download: 'mega-menu-' + name + '.json' })[0].click();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        }

        async importDesign(file) {
            try {
                const data = JSON.parse(await file.text());
                if (!data || !Array.isArray(data.sections)) throw new Error();
                this.replaceDesign(normalize(data));
                this.toast(__('Design imported. Save to keep it.', 'navcanvas'), { action: [__('Undo', 'navcanvas'), () => this.travel(-1)] });
            } catch (e) {
                this.toast(__('This file is not a mega menu export.', 'navcanvas'), { type: 'error' });
            }
        }

        /* ------------------------------------------------------------- Dialogs */

        dialog({ title, message = '', html = '', buttons = [], wide = false }) {
            return new Promise(resolve => {
                const $dialog = $(`<dialog class="navcanvas-dialog${wide ? ' navcanvas-dialog-wide' : ''}" aria-labelledby="navcanvas-dialog-title"><h3 id="navcanvas-dialog-title">${esc(title)}</h3>${message ? `<p>${esc(message)}</p>` : ''}${html}
                    <div class="navcanvas-dialog-actions">${buttons.map(([value, label, style]) => `<button type="button" class="navcanvas-btn${style ? ' navcanvas-btn-' + style : ''}" data-value="${value}">${esc(label)}</button>`).join('')}</div></dialog>`);
                const element = $dialog[0];
                element.returnValue = 'cancel';
                $dialog.on('click', '[data-value]', e => element.close(e.currentTarget.dataset.value));
                $dialog.on('click', e => { if (e.target === element) element.close('cancel'); });
                $dialog.on('input', '[data-filter]', e => {
                    const query = e.target.value.toLowerCase();
                    $dialog.find('.navcanvas-icon-grid button').each((_, button) => { button.hidden = !button.title.includes(query); });
                });
                $dialog.on('cancel', () => { element.returnValue = 'cancel'; });
                $dialog.on('close', () => { $dialog.remove(); resolve(element.returnValue || 'cancel'); });
                this.$root.append($dialog);
                element.showModal();
            });
        }

        async pickIcon(inputId) {
            const choice = await this.dialog({
                title: __('Choose an icon', 'navcanvas'),
                html: `<input type="search" data-filter placeholder="${esc(__('Search icons', 'navcanvas'))}" aria-label="${esc(__('Search icons', 'navcanvas'))}">
                    <div class="navcanvas-icon-grid">${ICONS.map(icon => {
                        const name = icon.replace(/^\w+ fa-/, '').replace(/-/g, ' ');
                        return `<button type="button" data-value="${icon}" title="${name}" aria-label="${name}"><i class="${icon}" aria-hidden="true"></i></button>`;
                    }).join('')}</div>`,
                buttons: [['none', __('No icon', 'navcanvas')], ['cancel', __('Cancel', 'navcanvas')]],
            });
            if (choice !== 'cancel') this.setField(inputId, choice === 'none' ? '' : choice);
        }

        pickImage(inputId) {
            const frame = wp.media({ title: __('Select image', 'navcanvas'), button: { text: __('Use this image', 'navcanvas') }, library: { type: 'image' }, multiple: false });
            frame.on('select', () => {
                const image = frame.state().get('selection').first().toJSON();
                const target = this.target();
                const size = image.sizes && (image.sizes.large || image.sizes.full);
                if (this.selection.kind === 'widget' && target.type === 'image' && !target.settings.alt) target.settings.alt = image.alt || '';
                this.setField(inputId, size ? size.url : image.url);
                this.renderSettings();
            });
            frame.open();
        }

        setField(id, value) {
            const input = document.getElementById(id);
            if (!input) return;
            input.value = value;
            this.onFieldInput(input);
            input.focus();
        }

        async chooseTemplate() {
            const choice = this.dialog({
                title: __('Start from a template', 'navcanvas'),
                wide: true,
                message: this.design.sections.length ? __('This replaces the current design. You can undo it.', 'navcanvas') : '',
                html: this.templatesHtml().replace(/data-action="template" data-template=/g, 'data-value='),
                buttons: [['cancel', __('Cancel', 'navcanvas')]],
            });
            const index = await choice;
            if (index !== 'cancel') this.useTemplate(Number(index));
        }

        useTemplate(index) {
            const template = TEMPLATES[index];
            const design = template.build();
            // The template brings its own look; how the menu behaves stays as it was set.
            const { enabled, trigger, breakpoint } = this.design.global_settings;
            Object.assign(design.global_settings, { enabled, trigger, breakpoint });
            this.replaceDesign(design);
            if (template.id) {
                this.toast(sprintf(__('"%s" is ready to edit. Replace the sample texts and links with your own.', 'navcanvas'), template.name), {
                    action: [__('Show preview', 'navcanvas'), () => this.setMode('preview')],
                });
            }
        }

        toast(message, { type = 'info', action } = {}) {
            const $toast = $(`<div class="navcanvas-toast navcanvas-toast-${type}"><span>${esc(message)}</span>${action ? `<button type="button" class="navcanvas-toast-action">${esc(action[0])}</button>` : ''}
                <button type="button" class="navcanvas-toast-close" aria-label="${esc(__('Dismiss', 'navcanvas'))}">&times;</button></div>`);
            $toast.on('click', '.navcanvas-toast-action', () => { action[1](); $toast.remove(); });
            $toast.on('click', '.navcanvas-toast-close', () => $toast.remove());
            $('.navcanvas-toasts').empty().append($toast);
            setTimeout(() => $toast.remove(), type === 'error' ? 10000 : 6000);
        }

        /* --------------------------------------------------------------- Events */

        bind() {
            $(document).on('click', '.navcanvas-edit-mega-menu', e => this.open(e.currentTarget));

            const $root = this.$root;

            $root.on('click', '.navcanvas-close-builder', () => this.requestClose());
            $root.on('click', '.navcanvas-save-design', () => this.save());
            $root.on('click', '[data-mode]', e => { if (e.currentTarget !== $root[0]) this.setMode(e.currentTarget.dataset.mode); });
            $root.on('click', '[data-device]', e => this.setDevice(e.currentTarget.dataset.device));

            $root.on('change', '#navcanvas-enabled', e => {
                if (!this.design) return;
                this.design.global_settings.enabled = e.target.checked;
                this.changed(true);
            });

            $root.on('click', '.navcanvas-palette-item', e => {
                if (!this.dragged && this.design) {
                    this.setMode('edit');
                    this.addWidget(e.currentTarget.dataset.widgetType);
                }
            });

            $('#navcanvas-widget-search').on('input', e => {
                const query = e.target.value.toLowerCase();
                $('#navcanvas-widgets-list > button').each((_, button) => { button.hidden = !button.textContent.toLowerCase().includes(query); });
            });

            $root.on('click', '[data-action]', e => this.onAction(e));
            this.$canvas.on('click', '[data-kind]', e => {
                if ($(e.target).closest('button').length) return;
                e.stopPropagation();
                this.select(e.currentTarget.dataset.kind, e.currentTarget.dataset.id);
            });

            this.$settings.on('input change', '[data-path]', e => this.onFieldInput(e.target));
            this.$settings.on('input', '[data-color-for]', e => this.$settings.find('#' + e.target.dataset.colorFor).val(e.target.value).trigger('input'));
            this.$settings.on('click', '[data-tab]', e => this.showTab(e.currentTarget.dataset.tab));
            this.$settings.on('keydown', '[data-tab]', e => {
                const step = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
                if (!step) return;
                const tabs = this.$settings.find('[data-tab]').toArray();
                this.showTab(tabs[(tabs.indexOf(e.currentTarget) + step + tabs.length) % tabs.length].dataset.tab);
                this.$settings.find('[aria-selected="true"]').trigger('focus');
            });
            // "toggle" does not bubble.
            this.$settings[0].addEventListener('toggle', e => {
                if (e.target.dataset.group) this.openGroups[e.target.dataset.group] = e.target.open;
                else if (e.target.dataset.index && e.target.open) this.openItem = e.target.closest('[data-repeater]').dataset.repeater + '.' + e.target.dataset.index;
            }, true);

            $('#navcanvas-import-file').on('change', e => {
                if (e.target.files[0]) this.importDesign(e.target.files[0]);
                e.target.value = '';
            });

            $root.on('click', e => { if (!$(e.target).closest('.navcanvas-dropdown').length) $('.navcanvas-dropdown').prop('open', false); });

            $(document).on('keydown', e => this.onKeydown(e));
            window.addEventListener('beforeunload', e => {
                if (this.isDirty()) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        }

        showTab(tab) {
            this.tab = tab;
            this.renderSettings();
            this.$settings.find('.navcanvas-settings-body').scrollTop(0);
        }

        onAction(e) {
            const button = e.currentTarget;
            const { action } = button.dataset;
            if (action === 'retry') { this.open(this.opener); return; }
            if (!this.design) return;

            if (action.startsWith('item-')) {
                e.preventDefault(); // Buttons inside <summary>.
                this.editRepeater(button, action);
                return;
            }

            const element = button.closest('[data-kind]');
            const id = element && element.dataset.id;

            switch (action) {
                case 'select': this.select(element.dataset.kind, id); break;
                case 'up': this.move(id, -1); break;
                case 'down': this.move(id, 1); break;
                case 'duplicate': this.duplicate(id); break;
                case 'remove':
                    if (id) this.remove(id);
                    else this.removeMenu();
                    break;
                case 'add-column': {
                    const section = this.find(id).node;
                    const column = makeColumn('auto');
                    section.columns.push(column);
                    this.evenWidths(section);
                    this.structureChanged();
                    this.select('column', column.id);
                    break;
                }
                case 'add-section': this.setMode('edit'); this.addSection('100'); break;
                case 'add-layout': this.addSection(button.dataset.layout); break;
                case 'apply-layout': this.applyLayout(this.target(), button.dataset.layout); break;
                case 'template': this.useTemplate(Number(button.dataset.template)); break;
                case 'templates': this.chooseTemplate(); break;
                case 'global-settings': this.tab = 'content'; this.select('global'); break;
                case 'undo': this.travel(-1); break;
                case 'redo': this.travel(1); break;
                case 'export': this.exportDesign(); break;
                case 'import': $('#navcanvas-import-file').trigger('click'); break;
                case 'pick-icon': this.pickIcon(button.dataset.for); break;
                case 'pick-image': this.pickImage(button.dataset.for); break;
                case 'clear-field': {
                    const input = $(button).closest('.navcanvas-field').find('input[type="text"][data-path]')[0];
                    this.setField(input.id, '');
                    if (input.dataset.type === 'image') this.renderSettings();
                    break;
                }
            }

            $('.navcanvas-dropdown').prop('open', false);
        }

        onKeydown(e) {
            if (!this.isOpen()) return;

            // Media library, link dialog and our own dialogs handle their keys themselves.
            const popupOpen = $('.media-modal:visible, #wp-link-wrap:visible').length || document.querySelector('.navcanvas-dialog[open]');
            if (popupOpen) return;

            const command = e.ctrlKey || e.metaKey;
            const key = e.key.toLowerCase();
            const typing = $(e.target).is('input:not([type="checkbox"]), textarea, select, [contenteditable="true"]');

            if (command && key === 's') {
                e.preventDefault();
                this.save();
            } else if (command && !typing && (key === 'z' || key === 'y')) {
                e.preventDefault();
                this.travel(key === 'y' || e.shiftKey ? 1 : -1);
            } else if (!typing && (key === 'delete' || key === 'backspace') && $(e.target).closest('.navcanvas-widget').length) {
                e.preventDefault();
                this.remove($(e.target).closest('.navcanvas-widget')[0].dataset.id);
            } else if (key === 'escape') {
                if ($('.navcanvas-dropdown').prop('open')) $('.navcanvas-dropdown').prop('open', false).find('summary').trigger('focus');
                else if (!typing) this.requestClose();
            } else if (key === 'tab') {
                const focusable = this.$root.find('a[href], button, input, select, textarea, summary, [tabindex="0"]').filter(':visible:not(:disabled):not([tabindex="-1"])');
                const edge = e.shiftKey ? focusable.first() : focusable.last();
                if (edge.is(document.activeElement) || (e.shiftKey && this.$root.is(document.activeElement))) {
                    e.preventDefault();
                    (e.shiftKey ? focusable.last() : focusable.first()).trigger('focus');
                }
            }
        }
    }

    $(() => { window.navcanvasBuilder = new Builder(); });
})(jQuery);
