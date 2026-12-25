(function (wp, config, icons) {
    'use strict';
    const { createElement: el, useEffect, useMemo, useRef, useState } = wp.element;
    const { useBlockProps, MediaUpload, MediaUploadCheck } = wp.blockEditor;
    const { Button, Spinner } = wp.components;
    const { title, language, layouts, attributes, supports } = config;
    const t = (de, en) => language === 'en' ? en : de;
    const photoId = value => Number.isSafeInteger(value) && value > 0 ? value : 0;
    const photoIds = values => [...new Set(values.map(photoId).filter(Boolean))];
    const pairRows = rows => rows.map(row => ({
        left: photoId(row?.left), right: photoId(row?.right),
        title: typeof row?.title === 'string' ? row.title : '',
    }));
    function groupPhotos(ids) {
        const rows = [];
        for (let i = 0; i < ids.length; i += 2) {
            rows.push({ left: ids[i], right: ids[i + 1] || 0, title: '' });
        }
        return rows;
    }

    function symbol(layout) {
        // Only the plugin's static SVG paths are used here, never block content.
        return el('svg', {
            viewBox: '0 0 96 48', fill: 'currentColor', 'aria-hidden': true, focusable: false,
            dangerouslySetInnerHTML: { __html: icons[layout] },
        });
    }

    function Picker({ value, choose }) {
        return el('div', {
            className: 'sb-lb-picker', role: 'group', 'aria-label': t('Layout auswählen', 'Select a layout'),
        }, Object.entries(layouts).map(([key, label]) => el('button', {
            key, type: 'button', 'aria-pressed': value === key, onClick: () => choose(key),
        }, symbol(key), label)));
    }

    let request;
    function useHomepage(enabled) {
        const [home, setHome] = useState();
        useEffect(() => {
            if (!enabled) return;
            let active = true;
            request ||= wp.apiFetch({ path: '/smartbeaver/v1/layout-source' }).catch(() => {
                request = null;
                return null;
            });
            request.then(value => { if (active) setHome(value); });
            return () => { active = false; };
        }, [enabled]);
        return home;
    }

    // Load only the photos needed for the preview or the open ordering panel.
    function usePhotos(ids) {
        return wp.data.useSelect(select => {
            const photos = {};
            for (let i = 0; i < ids.length; i += 100) {
                const include = ids.slice(i, i + 100);
                const records = select('core').getEntityRecords('postType', 'attachment', {
                    include, per_page: include.length, context: 'view',
                    _fields: 'id,alt_text,media_details,source_url',
                });
                for (const record of records || []) photos[record.id] = record;
            }
            return photos;
        }, [ids.join(',')]);
    }

    function Photo({ id, photos }) {
        const photo = photos[id];
        const sizes = photo?.media_details?.sizes;
        const src = sizes?.medium?.source_url || sizes?.medium_large?.source_url || photo?.source_url;
        return src && /^https?:\/\//i.test(src)
            ? el('img', { src, alt: photo.alt_text || '', loading: 'lazy', draggable: false })
            : el('span', { className: 'sb-lb-missing' }, '#' + id);
    }

    function Preview({ layout, items }) {
        const paired = layout === 'pairs';
        const pair = paired && items.find(row => row.left && row.right);
        const limit = { clean: 6, table: 6, offset: 6, line: 4, exhibition: 3 }[layout];
        const ids = paired ? (pair ? [pair.left, pair.right] : []) : items.slice(0, limit);
        const photos = usePhotos(ids);
        if (!ids.length) return null;
        return el('div', { className: 'sb-lb-preview', 'aria-label': t('Vorschau', 'Preview'), role: 'group' },
            el('div', { className: 'sb-lb-stage is-' + layout, style: { '--sb-count': Math.min(ids.length, layout === 'line' ? 4 : 3) } },
                ids.map((id, i) => el('div', { key: i }, el(Photo, { id, photos })))),
            pair && pair.title && el('div', { className: 'sb-lb-caption' }, pair.title));
    }

    function PairEditor({ pairs, onChange }) {
        const node = useRef(null);
        const widget = useRef(null);
        const change = useRef(onChange);
        change.current = onChange;
        useEffect(() => {
            widget.current = window.SmartBeaverPairEditor.mount(node.current, {
                language, pairs, onChange: rows => change.current(pairRows(rows)),
            });
            return () => widget.current.destroy();
        }, []);
        // Also reflect block undo/redo and restored post revisions in the widget.
        useEffect(() => widget.current.setPairs(pairs), [pairs]);
        return el('div', { ref: node });
    }

    function OrderPhotos({ ids, onChange }) {
        const photos = usePhotos(ids);
        const [message, announce] = useState('');
        function move(index, to) {
            if (to < 0 || to >= ids.length) return;
            const next = ids.slice();
            next.splice(to, 0, next.splice(index, 1)[0]);
            onChange(next);
            announce(t('Neue Position ', 'New position ') + (to + 1) + ' / ' + ids.length);
        }
        function replace(index, image) {
            const id = photoId(image?.id);
            if (!id) return;
            // If already present, swap the photos instead of losing one.
            const next = ids.slice();
            const old = ids.indexOf(id);
            if (old >= 0) next[old] = ids[index];
            next[index] = id;
            onChange(next);
        }
        return el('div', null,
            el('span', { className: 'screen-reader-text', role: 'status' }, message),
            el('ol', { className: 'sb-lb-order' }, ids.map((id, index) => {
                const label = t('Foto ', 'Photo ') + (index + 1);
                return el('li', { key: id },
                    el('span', null, index + 1), el(Photo, { id, photos }),
                    el(Button, { label: label + t(' nach vorne', ' earlier'), disabled: !index,
                        onClick: () => move(index, index - 1) }, '↑'),
                    el(Button, { label: label + t(' nach hinten', ' later'), disabled: index === ids.length - 1,
                        onClick: () => move(index, index + 1) }, '↓'),
                    el(MediaUpload, { allowedTypes: ['image'], value: id, onSelect: image => replace(index, image),
                        render: ({ open }) => el(Button, { onClick: open }, t('Ersetzen', 'Replace')) }),
                    el(Button, { label: label + t(' entfernen', ' · Remove'), isDestructive: true,
                        onClick: () => onChange(ids.filter(value => value !== id)) }, '×'));
            })));
    }

    function PhotosEditor({ ids, onChange }) {
        const [sorting, setSorting] = useState(false);
        return el('div', null,
            el('div', { className: 'sb-lb-row' },
                el(MediaUpload, {
                    multiple: true, gallery: true, allowedTypes: ['image'], value: ids,
                    onSelect: images => onChange(photoIds(images.map(image => image.id))),
                    render: ({ open }) => el(Button, { variant: 'primary', onClick: open },
                        ids.length ? t('Auswahl bearbeiten', 'Edit selection') : t('Fotos auswählen', 'Choose photos')),
                }),
                !!ids.length && el(Button, {
                    variant: 'secondary', 'aria-expanded': sorting, onClick: () => setSorting(!sorting),
                }, sorting ? t('Fertig', 'Done') : t('Sortieren & ersetzen', 'Reorder & replace'))),
            sorting && !!ids.length && el(OrderPhotos, { ids, onChange }));
    }

    function Edit({ attributes: attrs, setAttributes, isSelected }) {
        const props = useBlockProps({ className: 'sb-layout-block' });
        const [choosing, setChoosing] = useState(false);
        const layout = attrs.photoLayout;
        const paired = layout === 'pairs';
        const linked = attrs.source === 'home';
        const field = paired ? 'pairs' : 'ids';
        const local = useMemo(() => paired ? pairRows(attrs.pairs) : photoIds(attrs.ids), [paired, attrs.pairs, attrs.ids]);
        const home = useHomepage(!!layout && (linked || (isSelected && !local.length)));
        const shared = home?.[field] || [];
        const items = linked ? shared : local;
        const editing = isSelected || !items.length;
        const count = items.length === 1 ? (paired ? t('1 Bildpaar', '1 picture pair') : t('1 Foto', '1 photo')) :
            items.length + (paired ? t(' Bilderpaare', ' picture pairs') : t(' Fotos', ' photos'));
        const update = value => setAttributes({ [field]: value });
        const picker = el(Picker, {
            value: layout, choose: value => { setAttributes({ photoLayout: value }); setChoosing(false); },
        });
        if (!layouts[layout]) {
            return el('div', props, el('strong', null, title),
                el('p', null, t('Wähle ein Layout für deine Fotos.', 'Choose a layout for your photos.')), picker);
        }
        return el('div', props,
            el('div', { className: 'sb-lb-row sb-lb-head' },
                symbol(layout), el('strong', null, layouts[layout]),
                !!items.length && el('span', null, count),
                editing && el(Button, { variant: 'tertiary', 'aria-expanded': choosing,
                    onClick: () => setChoosing(!choosing) }, t('Layout wechseln', 'Change layout'))),
            editing && choosing && picker,
            editing && el('div', { className: 'sb-lb-row sb-lb-source', role: 'group',
                'aria-label': t('Bildquelle', 'Photo source') },
                ['local', 'home'].map(source => el('button', {
                    type: 'button', key: source, 'aria-pressed': attrs.source === source,
                    onClick: () => setAttributes({ source }),
                }, source === 'local' ? t('Eigene Auswahl', 'Custom selection') : t('Von der Startseite', 'From homepage')))),
            linked && home === undefined && el(Spinner),
            linked && home !== undefined && !items.length && el('p', { role: 'status' },
                home === null ? t('Die Startseite konnte nicht geladen werden.', 'Could not load the homepage.') :
                    paired ? t('Hier erscheinen vollständige Paare, sobald das Layout „Bilderpaare“ auf der Startseite oder über das Menü veröffentlicht ist.',
                        'Complete pairs appear here when the Picture pairs layout is published on the homepage or in the menu.') :
                        t('Auf der Startseite sind keine öffentlichen Fotos verfügbar.', 'No public photos are available on the homepage.')),
            linked && !!items.length && el('p', null, t('Die Auswahl folgt der Startseite. Dieses Layout gilt nur hier.',
                'The selection follows the homepage. This layout applies only here.')),
            !!items.length && el(Preview, { layout, items }),
            editing && el(MediaUploadCheck, {
                fallback: !linked && el('p', null, t('Für eigene Fotos brauchst du Zugriff auf die Mediathek.',
                    'Media library access is required for a custom selection.')),
            }, el('div', null,
                !local.length && !!shared.length && el(Button, { variant: 'secondary', className: 'sb-lb-copy',
                    onClick: () => setAttributes({ source: 'local', [field]: paired ? pairRows(shared) : photoIds(shared) }),
                }, paired ? t('Bilderpaare der Startseite kopieren', 'Copy homepage picture pairs') :
                    t('Startseitenfotos kopieren', 'Copy homepage photos')),
                paired && !local.length && !shared.length && !!home?.ids?.length && el(Button, {
                    variant: 'secondary', className: 'sb-lb-copy',
                    onClick: () => setAttributes({ source: 'local', pairs: groupPhotos(photoIds(home.ids)) }),
                }, t('Aus Startseitenfotos eigene Paare bilden', 'Make custom pairs from homepage photos')),
                !linked && (paired ? el(PairEditor, { pairs: local, onChange: update }) :
                    el(PhotosEditor, { ids: local, onChange: update })))));
    }

    wp.blocks.registerBlockType('smartbeaver/portfolio-layout', {
        apiVersion: 3, title, category: 'media', attributes, supports,
        icon: symbol('table'),
        description: t('Zeige eigene Fotos oder die Startseitenauswahl in einem von sechs Layouts.',
            'Display your own photos or the homepage selection in one of six layouts.'),
        keywords: [t('Fotolayout', 'Photo layout'), t('Galerie', 'Gallery'), t('Startseitenlayout', 'Homepage layout'), ...Object.values(layouts)],
        edit: Edit, save: () => null,
    });
})(window.wp, window.smartBeaverLayoutBlock, window.smartBeaverLayoutIcons);
