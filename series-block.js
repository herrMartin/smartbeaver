(function (wp) {
    const names = { series: 'smartbeaver/series-gallery', home: 'smartbeaver/home-gallery' };
    const field = 'smartbeaver_series_gallery';
    const english = window.smartBeaverSeriesBlock?.language === 'en';
    const text = (de, en) => english ? en : de;
    const { createElement: el, Fragment, useEffect, useRef } = wp.element;
    const { useBlockProps, InspectorControls, MediaUpload, MediaUploadCheck } = wp.blockEditor;
    const { Button, Notice, PanelBody, SelectControl, Spinner, ToggleControl } = wp.components;
    const { useSelect, useDispatch } = wp.data;
    const { useEntityProp } = wp.coreData;
    const devices = [
        ['desktop', 'Desktop', 8],
        ['tablet', 'Tablet', 6],
        ['mobile', text('Mobil', 'Mobile'), 4],
    ];

    function EditGallery({ context = {}, kind }) {
        const type = useSelect(select => select('core/editor').getCurrentPostType(), []);
        const postId = useSelect(select => select('core/editor').getCurrentPostId(), []);
        const props = useBlockProps({ className: 'sb-edit-gallery' });
        if (!['page', 'post'].includes(type) || (context.postId && Number(context.postId) !== Number(postId))) {
            return el('div', props, text('Die Galerie gehört in eine Seite oder einen Beitrag.', 'Insert the gallery in a page or post.'));
        }
        return el('div', props, el(GalleryControls, { type, postId, kind }));
    }

    function GalleryControls({ type, postId, kind }) {
        const [state, setState] = useEntityProp('postType', type, field, postId);
        const { device, title } = useSelect(select => {
            const editor = select('core/editor');
            return {
                device: (editor.getDeviceType?.() || 'Desktop').toLowerCase(),
                title: editor.getEditedPostAttribute('title'),
            };
        }, []);
        const home = kind === 'home';
        const defaultAlt = (typeof title === 'string' ? title.trim() : '') ||
            (home ? text('Startseite', 'Homepage') : text('Galerie', 'Gallery'));
        const layout = home ? 'grid' : state?.layout || state?.defaultLayout;
        const columns = home ? (device === 'mobile' ? 2 : 3) : state?.columns[device] || state?.defaultColumns[device] || 1;
        const ids = state?.ids || [];
        const loaded = useSelect(select => {
            const result = {};
            for (let first = 0; first < ids.length; first += 100) {
                const include = ids.slice(first, first + 100);
                const images = select('core').getEntityRecords('postType', 'attachment', {
                    include, per_page: include.length, context: 'view',
                });
                for (const image of images || []) result[image.id] = image;
            }
            return result;
        }, [ids.join(',')]);

        if (state === undefined) return el(Spinner);
        if (!state?.eligible || state.kind !== kind) {
            return el(Notice, { status: 'warning', isDismissible: false },
                home ? text('Ordne diese Seite unter SmartBeaver → Website → Einrichtung als Portfolio-Startseite zu.',
                    'Assign this page as the portfolio homepage in SmartBeaver → Website → Setup.') :
                    text('Für diese Seite ist keine SmartBeaver-Serie verfügbar. Prüfe die Seitenzuordnung und deine Berechtigungen.',
                        'A SmartBeaver series is unavailable for this page. Check the page assignment and your permissions.'));
        }
        function change(patch) {
            setState({ ...state, ...patch });
        }
        function move(index, offset) {
            const sorted = [...ids];
            const [selected] = sorted.splice(index, 1);
            sorted.splice(index + offset, 0, selected);
            change({ ids: sorted });
        }
        const add = el(MediaUploadCheck, { fallback: el('p', null, text('Du kannst hier keine Bilder aus der Mediathek auswählen.', 'You cannot select images from the Media Library.')) },
            el(MediaUpload, {
                allowedTypes: ['image'], multiple: true, gallery: true, value: ids,
                onSelect: images => change({ ids: [...new Set(images.map(image => image.id))] }),
                render: ({ open }) => el(Button, { variant: 'secondary', onClick: open },
                    ids.length ? text('Galerie bearbeiten', 'Edit gallery') : text('Fotos auswählen', 'Select photos')),
            }));

        const seriesSettings = !home && [
            el(SelectControl, {
                label: text('Ansicht', 'Layout'), value: state.layout,
                options: [
                    { label: text('Studio-Standard', 'Studio default'), value: '' },
                    { label: 'Masonry', value: 'masonry' },
                    { label: text('Raster', 'Grid'), value: 'grid' },
                ],
                onChange: value => change({ layout: value }),
            }),
            ...devices.map(([key, label, max]) => el(SelectControl, {
                key, label: text('Spalten · ', 'Columns · ') + label, value: String(state.columns[key]),
                options: [
                    { label: text('Studio-Standard', 'Studio default') + ' (' + state.defaultColumns[key] + ')', value: '0' },
                    ...Array.from({ length: max }, (_, i) => ({ label: String(i + 1), value: String(i + 1) })),
                ],
                onChange: value => change({ columns: { ...state.columns, [key]: Number(value) } }),
            })),
            el(ToggleControl, {
                label: text('Einspaltige Galerie am Menü ausrichten', 'Align single-column gallery with menu'),
                checked: state.align, onChange: align => change({ align }),
            }),
        ];
        const free = { label: text('Leuchttisch · Frei', 'Light table · Free'), value: 'table' };
        const offset = { label: text('Leuchttisch · Versetzt', 'Light table · Staggered'), value: 'offset' };
        const homeSettings = home && devices.map(([key, label]) => el(SelectControl, {
            key, label, value: state.homeLayout[key],
            options: key === 'desktop' ? [
                free, offset,
                { label: text('Wäscheleine', 'Clothesline'), value: 'line' },
                { label: text('Ausstellung', 'Exhibition'), value: 'exhibition' },
            ] : [
                { label: key === 'tablet' ? text('Wie Desktop', 'Use desktop layout') : text('Einzelbilder untereinander', 'Single column'), value: 'auto' },
                free, offset,
            ],
            onChange: value => change({ homeLayout: { ...state.homeLayout, [key]: value } }),
        }));
        const settings = el(InspectorControls, null,
            el(PanelBody, { title: text('Galerielayout', 'Gallery layout') }, ...(home ? homeSettings : seriesSettings)));

        const preview = el('ol', {
            className: 'sb-series-preview is-' + layout,
            style: { '--sb-editor-cols': columns },
        }, ids.map((id, index) => {
            const image = loaded[id];
            const source = image?.media_details?.sizes?.medium?.source_url || image?.source_url;
            const label = image?.alt_text?.trim() || defaultAlt;
            return el('li', { key: id },
                source ? el('img', { src: source, alt: label }) : el('div', { className: 'sb-series-missing' }, '#' + id),
                el('div', { className: 'sb-series-photo-actions' },
                    el(Button, { size: 'small', disabled: index === 0, onClick: () => move(index, -1), label: text('Foto nach vorne verschieben', 'Move photo earlier') }, '↑'),
                    el(Button, { size: 'small', disabled: index === ids.length - 1, onClick: () => move(index, 1), label: text('Foto nach hinten verschieben', 'Move photo later') }, '↓'),
                    el(Button, { size: 'small', onClick: () => change({ ids: ids.filter(photo => photo !== id) }), label: text('Foto entfernen', 'Remove photo') }, '×')));
        }));
        return el(Fragment, null, settings, ids.length > 0 && preview, add);
    }

    function LegacyGallery() {
        const data = useSelect(select => {
            const editor = select('core/editor');
            const type = editor.getCurrentPostType();
            const id = editor.getCurrentPostId();
            if (!id || !['page', 'post'].includes(type)) return null;
            const state = editor.getEditedPostAttribute(field);
            if (!state?.legacy) return null;
            const parsed = select('core/block-editor');
            const name = names[state.kind];
            return { id, state, name, hasGallery: parsed.getBlocksByName(name).length > 0, ready: editor.getEditedPostAttribute('content') !== undefined };
        }, []);
        const adopted = useRef();
        const { insertBlock } = useDispatch('core/block-editor');
        const { editPost } = useDispatch('core/editor');
        useEffect(() => {
            if (!data?.ready || data.hasGallery || adopted.current === data.id) return;
            adopted.current = data.id;
            insertBlock(wp.blocks.createBlock(data.name), undefined, undefined, false);
            editPost({ [field]: { ...data.state, placed: true } });
        }, [data, insertBlock, editPost]);
        return null;
    }

    for (const [kind, name] of Object.entries(names)) {
        wp.blocks.registerBlockType(name, {
            apiVersion: 3,
            title: kind === 'home' ? text('SmartBeaver-Startgalerie', 'SmartBeaver Homepage Gallery') :
                text('SmartBeaver-Seriengalerie', 'SmartBeaver Series Gallery'),
            icon: 'format-gallery',
            category: 'media',
            supports: { html: false, multiple: false, reusable: false },
            usesContext: ['postId'],
            edit: props => el(EditGallery, { ...props, kind }),
            save: () => null,
        });
    }
    wp.plugins.registerPlugin('smartbeaver-series-gallery', { render: LegacyGallery });
})(window.wp);
