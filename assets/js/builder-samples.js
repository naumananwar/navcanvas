/**
 * Ready-made designs for the template picker. Each sample has a preview image in assets/samples/{id}.webp.
 */
window.navcanvasBuilderSamples = function ({ makeDesign, makeSection, makeColumn, makeWidget, imageUrl }) {
    const { __ } = wp.i18n;
    const SERIF = 'Georgia, serif';

    const link = (text, extra = {}) => ({ text, url: '#', description: '', icon: '', badge: '', new_tab: false, ...extra });
    const detailed = (icon, text, description, badge = '') => link(text, { icon: 'fas fa-' + icon, description, badge });
    const to = { url: '#', target: '_self', nofollow: false };

    const list = (title, items, settings = {}, typography = {}) => makeWidget('link_list', { title, items, ...settings }, { typography });
    const heading = (title, typography = {}, linked = false) => makeWidget('heading', { title, ...(linked ? { link: to } : {}) }, { typography });
    const text = (content, typography = {}) => makeWidget('text_editor', { content: '<p>' + content + '</p>' }, { typography, spacing: { margin: '6px 0 0' } });
    const button = (label, background, hover, settings = {}) => makeWidget('button', {
        text: label, link: to, background_color: background, background_hover: hover, font_size: 15, padding: '11px 20px', ...settings,
    });
    const picture = (name, alt, settings = {}) => makeWidget('image', {
        url: imageUrl(name + '.svg'), alt, link: to, width: '100%', border_radius: '10px', hover_zoom: true, ...settings,
    });

    const column = (width, widgets, styles = {}) => ({ ...makeColumn(width, widgets), styles });
    const section = (columns, styles = {}) => ({ ...makeSection(columns), styles });
    const solid = color => ({ type: 'solid', color });

    /* ------------------------------------------------------------ Home store */

    const store = () => {
        const colors = { title_color: '#b04a24', badge_bg: '#b04a24' };
        const card = (image, alt, title, note) => column('24%', [
            picture(image, alt),
            heading(title, { font_size: '17px', color: '#2b2420' }, true),
            text(note, { font_size: '14px', color: '#6b5d52' }),
        ]);

        return makeDesign([
            section([
                column('17%', [list(__('Furniture', 'navcanvas'), [
                    link(__('Sofas', 'navcanvas')), link(__('Armchairs', 'navcanvas')), link(__('Dining tables', 'navcanvas')), link(__('Beds', 'navcanvas')), link(__('Storage', 'navcanvas')),
                ], colors)]),
                column('17%', [list(__('Lighting & decor', 'navcanvas'), [
                    link(__('Floor lamps', 'navcanvas')), link(__('Pendants', 'navcanvas')), link(__('Rugs', 'navcanvas')), link(__('Vases', 'navcanvas')), link(__('Candles', 'navcanvas')),
                ], colors)]),
                column('18%', [list(__('Discover', 'navcanvas'), [
                    link(__('New arrivals', 'navcanvas'), { badge: __('New', 'navcanvas') }), link(__('Best sellers', 'navcanvas')), link(__('Gift ideas', 'navcanvas')), link(__('Outlet', 'navcanvas'), { badge: __('Sale', 'navcanvas') }),
                ], colors)]),
                card('home-living', __('Green sofa with an orange cushion', 'navcanvas'), __('The living room', 'navcanvas'), __('Soft shapes, calm colors.', 'navcanvas')),
                card('home-decor', __('Plant, vase and candle on a shelf', 'navcanvas'), __('Finishing touches', 'navcanvas'), __('Small pieces that make a home.', 'navcanvas')),
            ]),
            section([column('100%', [makeWidget('icon_list', {
                layout: 'horizontal', icon_color: '#b04a24', icon_size: 17, gap: 32,
                items: [
                    { icon: 'fas fa-truck', text: __('Free delivery over $50', 'navcanvas'), link: '' },
                    { icon: 'fas fa-box-open', text: __('30-day returns', 'navcanvas'), link: '' },
                    { icon: 'fas fa-shield-halved', text: __('5-year warranty', 'navcanvas'), link: '' },
                ],
            }, { typography: { font_size: '14px', text_align: 'center', color: '#4a3d34' } })])], {
                background: solid('#f8f1e9'), spacing: { padding: '14px 20px' }, border: { radius: '10px' },
            }),
        ], { content_width: '1240px', padding: '30px' });
    };

    /* ------------------------------------------------------ Software product */

    const product = () => {
        const look = { gap: 26, title_color: '#5a6b85', icon_color: '#1d5fd1', badge_bg: '#dcecdf', badge_color: '#1c6234' };

        return makeDesign([section([
            column('33%', [list(__('Product', 'navcanvas'), [
                detailed('chart-line', __('Analytics', 'navcanvas'), __('See what works, in real time', 'navcanvas')),
                detailed('bolt', __('Automation', 'navcanvas'), __('Let routine work run itself', 'navcanvas'), __('New', 'navcanvas')),
                detailed('plug', __('Integrations', 'navcanvas'), __('Connect the tools you use', 'navcanvas')),
                detailed('shield-halved', __('Security', 'navcanvas'), __('Control who sees your data', 'navcanvas')),
            ], look, { color: '#14223a' })]),
            column('33%', [list(__('Learn', 'navcanvas'), [
                detailed('book-open', __('Documentation', 'navcanvas'), __('Guides for every feature', 'navcanvas')),
                detailed('graduation-cap', __('Academy', 'navcanvas'), __('Short courses to get started', 'navcanvas')),
                detailed('users', __('Community', 'navcanvas'), __('Ask questions, share ideas', 'navcanvas')),
                detailed('headset', __('Support', 'navcanvas'), __('Talk to a real person', 'navcanvas')),
            ], look, { color: '#14223a' })]),
            column('34%', [
                picture('app-dashboard', __('Dashboard with a rising chart', 'navcanvas')),
                heading(__('Meet the new dashboard', 'navcanvas'), { font_size: '18px', color: '#14223a' }),
                text(__('All your numbers on one screen, ready to share with your team.', 'navcanvas'), { color: '#43536d' }),
                button(__('See it in action', 'navcanvas'), '#1d5fd1', '#164aa5', { icon: 'fas fa-arrow-right', icon_position: 'right' }),
            ], { background: solid('#eef4fe'), spacing: { padding: '20px' }, border: { radius: '14px' } }),
        ])], { content_width: '1140px', padding: '30px', border_radius: '0 0 14px 14px' });
    };

    /* ---------------------------------------------------------------- Travel */

    const travel = () => {
        const place = (image, alt, title, note) => column('25%', [
            picture(image, alt, { border_radius: '14px' }),
            heading(title, { font_size: '18px', color: '#12343b' }, true),
            text(note, { font_size: '14px', color: '#4d666b' }),
        ]);

        return makeDesign([
            section([
                place('travel-coast', __('Palm tree on a beach at sunset', 'navcanvas'), __('Coast & islands', 'navcanvas'), __('Slow days by the sea', 'navcanvas')),
                place('travel-alps', __('Snowy mountains above a cabin', 'navcanvas'), __('Mountains', 'navcanvas'), __('Hikes, huts and fresh air', 'navcanvas')),
                place('travel-desert', __('Desert with red rocks and a cactus', 'navcanvas'), __('Desert', 'navcanvas'), __('Wide skies and red rock', 'navcanvas')),
                place('travel-city', __('City skyline at night', 'navcanvas'), __('City breaks', 'navcanvas'), __('Two nights, countless stories', 'navcanvas')),
            ], { columns_gap: '22px' }),
            section([
                column('74%', [list(__('Plan your trip', 'navcanvas'), [
                    link(__('Last-minute offers', 'navcanvas'), { icon: 'fas fa-tag' }), link(__('Family holidays', 'navcanvas'), { icon: 'fas fa-users' }), link(__('Train journeys', 'navcanvas'), { icon: 'fas fa-train' }),
                    link(__('Travel guides', 'navcanvas'), { icon: 'fas fa-map' }), link(__('Gift cards', 'navcanvas'), { icon: 'fas fa-gift' }), link(__('Travel insurance', 'navcanvas'), { icon: 'fas fa-umbrella' }),
                ], { columns: 3, title_color: '#12343b', icon_color: '#17798a' })]),
                { ...column('26%', [button(__('Find a trip', 'navcanvas'), '#12616f', '#0d4953', { icon: 'fas fa-search', full_width: true, border_radius: '99px', padding: '14px 22px' })]), styles: { vertical_align: 'center' } },
            ], { background: solid('#eaf5f5'), spacing: { padding: '20px 24px' }, border: { radius: '14px' } }),
        ], { content_width: '1200px', padding: '30px', animation: 'slide' });
    };

    /* ------------------------------------------------------------ Restaurant */

    const restaurant = () => {
        const dishes = (title, items) => list(title, items.map(([name, description, price]) => link(name, { description, badge: price })),
            { gap: 16, title_color: '#d9b76e', badge_bg: 'transparent', badge_color: '#d9b76e' },
            { font_family: SERIF, font_size: '17px', color: '#f5efe3' });

        return makeDesign([section([
            column('25%', [dishes(__('Starters', 'navcanvas'), [
                [__('Tomato soup', 'navcanvas'), __('Basil oil, warm bread', 'navcanvas'), '$8'],
                [__('Burrata', 'navcanvas'), __('Peach, rocket, hazelnut', 'navcanvas'), '$13'],
                [__('Grilled prawns', 'navcanvas'), __('Garlic, lemon, chili', 'navcanvas'), '$14'],
            ])]),
            column('25%', [dishes(__('Mains', 'navcanvas'), [
                [__('Fresh tagliatelle', 'navcanvas'), __('Roasted tomato, herbs', 'navcanvas'), '$18'],
                [__('Sea bass', 'navcanvas'), __('Fennel, orange, olives', 'navcanvas'), '$26'],
                [__('Mushroom risotto', 'navcanvas'), __('Aged parmesan, thyme', 'navcanvas'), '$19'],
            ])]),
            column('22%', [
                dishes(__('Opening hours', 'navcanvas'), [
                    [__('Tuesday to Friday', 'navcanvas'), __('5 pm to 11 pm', 'navcanvas'), ''],
                    [__('Weekend', 'navcanvas'), __('Noon to midnight', 'navcanvas'), ''],
                    [__('Monday', 'navcanvas'), __('Closed', 'navcanvas'), ''],
                ]),
            ]),
            column('28%', [
                picture('food-dish', __('Plate of pasta with tomatoes and basil', 'navcanvas'), { border_radius: '6px' }),
                heading(__('A table for tonight?', 'navcanvas'), { font_family: SERIF, font_size: '22px', font_weight: '400', color: '#f5efe3' }),
                button(__('Book a table', 'navcanvas'), '#d9b76e', '#f0d08a', { color: '#17211b', hover_color: '#17211b', full_width: true, border_radius: '4px' }),
            ]),
        ], { columns_gap: '40px' })], { content_width: '1200px', padding: '36px 30px', border_radius: '0', animation: 'fade', background: solid('#17211b') });
    };

    /* ------------------------------------------------------ Compact services */

    const services = () => makeDesign([section([
        column('58%', [list(__('What we do', 'navcanvas'), [
            detailed('palette', __('Branding', 'navcanvas'), __('Names, logos and guidelines', 'navcanvas')),
            detailed('code', __('Websites', 'navcanvas'), __('Fast, accessible, easy to edit', 'navcanvas')),
            detailed('camera', __('Photography', 'navcanvas'), __('Products, people and places', 'navcanvas')),
            detailed('chart-bar', __('Marketing', 'navcanvas'), __('Campaigns you can measure', 'navcanvas')),
        ], { gap: 18, title_color: '#7a3b69', icon_color: '#7a3b69' }, { color: '#2a1f28' })], { spacing: { padding: '28px' } }),
        column('42%', [
            heading(__('Have a project in mind?', 'navcanvas'), { font_size: '19px', color: '#ffffff' }),
            text(__('Tell us about it. We reply within one working day.', 'navcanvas'), { color: '#ecdbe7' }),
            makeWidget('icon_list', {
                icon_color: '#f3b9a0', gap: 12,
                items: [
                    { icon: 'fas fa-phone', text: '+1 555 0100', link: 'tel:+15550100' },
                    { icon: 'fas fa-envelope', text: 'hello@example.com', link: 'mailto:hello@example.com' },
                ],
            }, { typography: { font_size: '15px', color: '#ffffff' } }),
            button(__('Start a project', 'navcanvas'), '#ffffff', '#f7e6df', { color: '#5b2750', hover_color: '#5b2750' }),
        ], { background: solid('#5b2750'), spacing: { padding: '28px' } }),
    ], { columns_gap: '0px' })], { width_mode: 'custom', width: '720px', align: 'left', padding: '0px', border_radius: '14px', animation: 'zoom' });

    /* -------------------------------------------------------------- Magazine */

    const magazine = () => {
        const title = content => heading(content, { font_family: SERIF, font_size: '21px', font_weight: '700', color: '#1c1c1c' });

        return makeDesign([section([
            column('20%', [title(__('Topics', 'navcanvas')), makeWidget('categories', { number: 7 }, { typography: { font_size: '16px' } })]),
            column('52%', [title(__('Latest stories', 'navcanvas')), makeWidget('posts', { layout: 'grid', columns: 3, count: 3, show_excerpt: true, excerpt_length: 12 })]),
            column('28%', [
                title(__('Find a story', 'navcanvas')),
                makeWidget('search', { button_bg: '#b42318' }),
                title(__('Follow along', 'navcanvas')),
                makeWidget('social_icons', { icon_bg_color: '#1c1c1c', icon_hover_bg: '#b42318', icon_size: 16 }),
            ], { background: solid('#f6f3ee'), spacing: { padding: '22px' } }),
        ], { columns_gap: '36px' })], { content_width: '1200px', padding: '32px 30px', border_radius: '0' });
    };

    return [
        { id: 'store', name: __('Home store', 'navcanvas'), description: __('Categories, two picture cards and a service bar', 'navcanvas'), build: store },
        { id: 'product', name: __('Software product', 'navcanvas'), description: __('Links with icons and a feature highlight', 'navcanvas'), build: product },
        { id: 'travel', name: __('Travel', 'navcanvas'), description: __('Four picture cards and trip planning links', 'navcanvas'), build: travel },
        { id: 'restaurant', name: __('Restaurant', 'navcanvas'), description: __('Dark menu with prices, hours and booking', 'navcanvas'), build: restaurant },
        { id: 'services', name: __('Compact services', 'navcanvas'), description: __('Small panel with services and contact details', 'navcanvas'), build: services },
        { id: 'magazine', name: __('Magazine', 'navcanvas'), description: __('Your own categories and latest posts', 'navcanvas'), build: magazine },
    ];
};
