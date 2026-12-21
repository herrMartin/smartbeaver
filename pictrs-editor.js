(function (wp) {
    const text = (de, en) => window.smartBeaverPictrs?.language === 'en' ? en : de;
    const { createElement: el } = wp.element;
    const { useBlockProps } = wp.blockEditor;
    const { Notice, RangeControl, TextControl, ToggleControl } = wp.components;
    wp.blocks.registerBlockType('smartbeaver/pictrs', {
        apiVersion: 3, title: 'Pictrs', category: 'embed', icon: 'format-gallery',
        description: text('Einen Fotoshop oder eine Kundengalerie einbinden.', 'Embed a photography shop or a client gallery.'),
        supports: { html: false, align: ['wide', 'full'] },
        attributes: {
            url: { type: 'string', default: '' }, title: { type: 'string', default: '' },
            label: { type: 'string', default: '' }, embed: { type: 'boolean', default: true },
            height: { type: 'number', default: 700 },
        },
        edit: ({ attributes, setAttributes }) => {
            const props = useBlockProps({ style: { padding: '1rem', border: '1px solid #dcdcde' } });
            let valid = false;
            try {
                const url = new URL(attributes.url);
                valid = url.protocol === 'https:' && !url.username && !url.password;
            } catch {}
            return el('div', props, el('strong', null, 'Pictrs'),
                el(TextControl, {
                    label: text('URL des Shops oder der Kundengalerie', 'Shop or client gallery URL'),
                    type: 'url', value: attributes.url, placeholder: 'https://',
                    onChange: url => setAttributes({ url: url.trim() }),
                }),
                attributes.url && !valid && el(Notice, { status: 'warning', isDismissible: false },
                    text('Gib eine vollständige HTTPS-Adresse ein.', 'Enter a complete HTTPS URL.')),
                el(TextControl, {
                    label: text('Linktext', 'Link text'), value: attributes.label,
                    onChange: label => setAttributes({ label }),
                }),
                el(ToggleControl, {
                    label: text('Auf der Seite einbetten', 'Embed on the page'), checked: attributes.embed,
                    onChange: embed => setAttributes({ embed }),
                }),
                attributes.embed && el(TextControl, {
                    label: text('Titel der Einbettung', 'Embed title'), value: attributes.title,
                    onChange: title => setAttributes({ title }),
                }),
                attributes.embed && el(RangeControl, {
                    label: text('Höhe der Einbettung in Pixeln', 'Embed height in pixels'), min: 400, max: 1200,
                    value: attributes.height, onChange: height => setAttributes({ height }),
                }),
                el('p', null, text('Eine private Auswahlgalerie sollte den Zugangscode weiterhin bei Pictrs abfragen.',
                    'Keep access-code protection enabled in Pictrs for private client galleries.')));
        },
        save: () => null,
    });
})(window.wp);
