(function () {
    'use strict';

    const OPEN_DELAY = 80;
    const CLOSE_DELAY = 250;
    const EDGE = 12;

    // Elements that commonly hold the site's content width, used by the "Container width" mode.
    const CONTAINERS = '.container, .wrapper, .site-content, .content-wrapper, .main-container, .page-wrapper, ' +
        '.header-container, .nav-container, .header-inner, .e-con-inner, .elementor-container, .alignwide, header';

    const items = [];

    class MegaItem {
        constructor(li, panel) {
            this.li = li;
            this.panel = panel;
            this.link = li.querySelector(':scope > a');
            this.toggle = li.querySelector(':scope > .navcanvas-mega-toggle');
            this.trigger = panel.dataset.trigger || 'hover';
            this.breakpoint = parseInt(panel.dataset.breakpoint, 10) || 0;
            this.isOpen = false;
            this.timer = null;

            this.uniqueId();
            this.bind();
            this.layout();
            li.classList.add('navcanvas-ready');

            // Fires when the theme's hamburger menu reveals the item, which can't be measured before that.
            if (this.link && window.ResizeObserver) {
                new ResizeObserver(() => requestAnimationFrame(() => this.layout())).observe(this.link);
            }
        }

        // Some themes print the same menu twice (desktop and mobile).
        uniqueId() {
            if (document.getElementById(this.panel.id) !== this.panel) {
                this.panel.id += '-' + items.length;
                if (this.toggle) this.toggle.setAttribute('aria-controls', this.panel.id);
            }
        }

        get isMobile() {
            return window.innerWidth <= this.breakpoint;
        }

        get hasRealLink() {
            const href = this.link && this.link.getAttribute('href');
            return Boolean(href) && href !== '#';
        }

        bind() {
            const byMouse = e => e.pointerType === 'mouse' && this.trigger === 'hover' && !this.isMobile;

            this.li.addEventListener('pointerenter', e => {
                if (byMouse(e)) this.schedule(() => this.open(), items.some(i => i.isOpen) ? 0 : OPEN_DELAY);
            });
            this.li.addEventListener('pointerleave', e => {
                if (byMouse(e)) this.schedule(() => this.close(), CLOSE_DELAY);
            });

            if (this.link) {
                this.link.addEventListener('pointerdown', e => { this.pointer = e.pointerType; });
                this.link.addEventListener('click', e => this.onLinkClick(e));
            }
            if (this.toggle) {
                this.toggle.addEventListener('click', () => this.set(!this.isOpen));
            }

            this.li.addEventListener('keydown', e => this.onKeydown(e));
            this.li.addEventListener('focusout', e => {
                if (!this.isMobile && e.relatedTarget && !this.li.contains(e.relatedTarget)) this.close();
            });
        }

        onLinkClick(e) {
            const modified = e.ctrlKey || e.metaKey || e.shiftKey;
            const touch = this.pointer === 'touch' || this.pointer === 'pen';
            this.pointer = null;

            if (modified) return;

            if (this.trigger === 'click' || !this.hasRealLink) {
                e.preventDefault();
                this.set(!this.isOpen);
            } else if ((this.isMobile || touch) && !this.isOpen) {
                // First tap opens the panel, the second one follows the link.
                e.preventDefault();
                this.open();
            }
        }

        onKeydown(e) {
            if (e.key === 'Escape' && this.isOpen) {
                e.stopPropagation();
                this.close();
                (this.toggle || this.link).focus();
            } else if (e.key === 'ArrowDown' && (e.target === this.link || e.target === this.toggle)) {
                e.preventDefault();
                this.open();
                const first = this.panel.querySelector('a[href], button, input:not([type="hidden"]), select, textarea, [tabindex="0"]');
                if (first) requestAnimationFrame(() => first.focus());
            }
        }

        schedule(callback, delay) {
            clearTimeout(this.timer);
            this.timer = setTimeout(callback, delay);
        }

        set(open) {
            if (open) this.open(); else this.close();
        }

        open() {
            clearTimeout(this.timer);
            if (this.isOpen) return;
            items.forEach(item => { if (item !== this) item.close(); });
            this.layout();
            this.update(true);
        }

        close() {
            clearTimeout(this.timer);
            if (this.isOpen) this.update(false);
        }

        update(open) {
            this.isOpen = open;
            this.li.classList.toggle('navcanvas-open', open);
            if (this.toggle) this.toggle.setAttribute('aria-expanded', String(open));
            this.li.dispatchEvent(new CustomEvent(open ? 'navcanvas:open' : 'navcanvas:close', { bubbles: true }));
        }

        layout() {
            const mobile = this.isMobile;
            const style = this.panel.style;
            const viewport = document.documentElement.clientWidth;

            // Some themes keep the menu a horizontal bar on phones. An item in a stacked menu fills the row.
            const bar = mobile && this.li.offsetWidth > 0 && this.li.offsetWidth < viewport * 0.6;

            this.li.classList.toggle('navcanvas-is-mobile', mobile);
            this.li.classList.toggle('navcanvas-is-bar', bar);

            if (mobile && this.link && this.link.offsetHeight) {
                this.li.style.setProperty('--navcanvas-link-height', this.link.offsetHeight + 'px');
            }
            if (mobile && !bar) {
                style.left = style.width = '';
                style.removeProperty('--navcanvas-available');
                return;
            }

            const rect = this.li.getBoundingClientRect();
            if (!rect.width) return; // Inside a hidden menu; laid out again when opened.

            const { left, width } = bar ? { left: 0, width: viewport } : this.horizontal(rect, viewport);

            style.width = width + 'px';
            style.left = Math.round(left - rect.left) + 'px';
            style.setProperty('--navcanvas-available', Math.max(200, window.innerHeight - rect.bottom - EDGE * 2) + 'px');
        }

        horizontal(rect, viewport) {
            const { widthMode, width: customWidth, align } = this.panel.dataset;

            if (widthMode === 'custom' && customWidth) {
                const width = Math.min(this.toPixels(customWidth, viewport), viewport - EDGE * 2);
                const left = align === 'right' ? rect.right - width
                    : align === 'center' ? rect.left + (rect.width - width) / 2
                    : rect.left;
                return { width, left: Math.max(EDGE, Math.min(left, viewport - width - EDGE)) };
            }

            if (widthMode === 'container') {
                const box = this.contentBox(this.li.closest(CONTAINERS));
                if (box && box.width > 300) return box;
            }

            return { width: viewport, left: 0 };
        }

        toPixels(value, viewport) {
            if (/^[\d.]+%$/.test(value)) return viewport * parseFloat(value) / 100;
            if (/^[\d.]+px$/.test(value)) return parseFloat(value);

            // rem, vw, calc()... are resolved by the browser.
            const probe = document.createElement('div');
            probe.style.cssText = 'position:absolute;visibility:hidden;width:' + value;
            document.body.appendChild(probe);
            const width = probe.offsetWidth;
            probe.remove();
            return width || 600;
        }

        contentBox(element) {
            if (!element) return null;
            const rect = element.getBoundingClientRect();
            const css = getComputedStyle(element);
            const left = parseFloat(css.paddingLeft) || 0;
            return { left: rect.left + left, width: rect.width - left - (parseFloat(css.paddingRight) || 0) };
        }
    }

    function initAccordions() {
        document.querySelectorAll('.navcanvas-categories-accordion').forEach(list => {
            list.querySelectorAll('li').forEach(li => {
                const children = li.querySelector(':scope > ul');
                const link = li.querySelector(':scope > a');
                if (!children || !link) return;

                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'navcanvas-accordion-toggle';
                button.setAttribute('aria-expanded', 'false');
                button.setAttribute('aria-label', link.textContent);
                children.hidden = true;
                button.addEventListener('click', () => {
                    children.hidden = !children.hidden;
                    button.setAttribute('aria-expanded', String(!children.hidden));
                });
                children.before(button);
            });
        });
    }

    function initNavToggles() {
        document.querySelectorAll('.navcanvas-nav-toggle').forEach(button => {
            button.addEventListener('click', () => {
                const open = button.getAttribute('aria-expanded') !== 'true';
                button.setAttribute('aria-expanded', String(open));
                button.closest('.navcanvas-nav').classList.toggle('navcanvas-nav-open', open);
            });
        });
    }

    function init() {
        document.querySelectorAll('.navcanvas-mega-item').forEach(li => {
            const panel = li.querySelector(':scope > .navcanvas-mega-menu-container');
            if (panel) items.push(new MegaItem(li, panel));
        });

        initAccordions();
        initNavToggles();

        document.addEventListener('pointerdown', e => {
            items.forEach(item => { if (item.isOpen && !item.li.contains(e.target)) item.close(); });
        });

        let frame = null;
        let lastWidth = window.innerWidth;
        window.addEventListener('resize', () => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                // Mobile browsers fire resize when the address bar hides; only a width change matters there.
                const widthChanged = window.innerWidth !== lastWidth;
                lastWidth = window.innerWidth;
                items.forEach(item => {
                    if (widthChanged && item.isMobile !== item.li.classList.contains('navcanvas-is-mobile')) item.close();
                    item.layout();
                });
            });
        });

        // Web fonts and late styles move the menu items.
        window.addEventListener('load', () => items.forEach(item => item.layout()));
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
