/* Hejazer Kafela editor blocks and design library. Plain JavaScript, no build step. */
(function (wp, config) {
    'use strict';

    var el = wp.element.createElement;
    var useState = wp.element.useState;
    var useEffect = wp.element.useEffect;
    var useMemo = wp.element.useMemo;
    var be = wp.blockEditor;
    var c = wp.components;
    var t = config.i18n;
    var Preview = wp.serverSideRender;

    function panel(children) {
        return el(be.InspectorControls, null, el(c.PanelBody, { title: t.settings }, children));
    }

    // The preview comes from the server and must not take clicks meant for the editor.
    function block(name, settings) {
        wp.blocks.registerBlockType(name, {
            icon: settings.icon,
            transforms: settings.transforms,
            edit: function (props) {
                return el('div', be.useBlockProps(),
                    panel(settings.controls(props.attributes, props.setAttributes)),
                    el(c.Disabled, null, el(Preview, {
                        block: name,
                        attributes: settings.attributes(props.attributes),
                        skipBlockSupportAttributes: true,
                        EmptyResponsePlaceholder: function () {
                            return el(c.Placeholder, { label: 'Hejazer Kafela' }, props.attributes.show === 'licence' ? t.emptyLicence : t.emptyOffice);
                        }
                    }))
                );
            },
            save: function () { return null; }
        });
    }

    function pick(attributes, keys) {
        var out = {};
        keys.forEach(function (key) { out[key] = attributes[key]; });
        return out;
    }

    function fromShortcode(tags, attributes) {
        return { from: [{ type: 'shortcode', tag: tags, attributes: attributes }] };
    }

    block('hejazer-kafela/catalog', {
        icon: 'grid-view',
        attributes: function (a) { return pick(a, ['finder', 'hero', 'columns', 'limit']); },
        transforms: fromShortcode(['hejazer_kafela_catalog', 'pothik_catalog'], {
            hero: { type: 'boolean', shortcode: function (a) { return !!a.named.hero && a.named.hero !== 'no'; } },
            finder: { type: 'boolean', shortcode: function (a) { return a.named.finder !== 'no'; } },
            columns: { type: 'integer', shortcode: function (a) { return a.named.columns === '2' ? 2 : 3; } },
            limit: { type: 'integer', shortcode: function (a) { return parseInt(a.named.limit, 10) || 0; } }
        }),
        controls: function (a, set) {
            return [
                el(c.ToggleControl, { key: 'f', label: t.finder, help: t.finderHelp, checked: a.finder, onChange: function (v) { set({ finder: v }); }, __nextHasNoMarginBottom: true }),
                el(c.ToggleControl, { key: 'h', label: t.hero, checked: a.hero, onChange: function (v) { set({ hero: v }); }, __nextHasNoMarginBottom: true }),
                el(c.RangeControl, { key: 'c', label: t.columns, min: 2, max: 3, value: a.columns, onChange: function (v) { set({ columns: v }); }, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true }),
                el(c.RangeControl, { key: 'l', label: t.limit, min: 0, max: 24, value: a.limit, onChange: function (v) { set({ limit: v }); }, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true })
            ];
        }
    });

    function packagePicker(a, set) {
        return el(c.SelectControl, {
            key: 'p',
            label: t.package,
            value: a.packageId,
            options: [{ value: '', label: t.fromLink }].concat(config.packages),
            onChange: function (v) { set({ packageId: v }); },
            __nextHasNoMarginBottom: true,
            __next40pxDefaultSize: true
        });
    }

    var partName = 'hejazer-kafela/package-part';
    // The same order as the standard package page.
    var layout = [
        ['core/columns', {}, [
            ['core/column', { width: '62%' }, [[partName, { part: 'title' }], [partName, { part: 'hotels' }]]],
            ['core/column', { width: '38%' }, [[partName, { part: 'prices' }]]]
        ]],
        ['core/columns', {}, [
            ['core/column', {}, [[partName, { part: 'days' }]]],
            ['core/column', {}, [[partName, { part: 'included' }]]]
        ]],
        [partName, { part: 'inquiry' }],
        [partName, { part: 'terms' }]
    ];

    wp.blocks.registerBlockType('hejazer-kafela/package', {
        icon: 'location-alt',
        transforms: fromShortcode(['hejazer_kafela_package', 'pothik_package', 'hejazer_kafela', 'pothik'], {
            packageId: { type: 'string', shortcode: function (a) { return a.named.id || ''; } }
        }),
        edit: function (props) {
            var id = props.clientId;
            var own = wp.data.useSelect(function (select) {
                return select('core/block-editor').getBlockCount(id) > 0;
            }, [id]);
            function toggle(on) {
                wp.data.dispatch('core/block-editor').replaceInnerBlocks(id, on ? wp.blocks.createBlocksFromInnerBlocksTemplate(layout) : []);
            }
            return el('div', be.useBlockProps(),
                panel([
                    packagePicker(props.attributes, props.setAttributes),
                    props.attributes.packageId ? null : el(c.TextControl, {
                        key: 'h', label: t.listHeading, help: t.listHeadingHelp, value: props.attributes.heading,
                        onChange: function (v) { props.setAttributes({ heading: v }); },
                        __nextHasNoMarginBottom: true, __next40pxDefaultSize: true
                    }),
                    el(c.ToggleControl, { key: 'o', label: t.ownLayout, help: t.ownLayoutHelp, checked: own, onChange: toggle, __nextHasNoMarginBottom: true })
                ]),
                own ? el(be.InnerBlocks) : el(c.Disabled, null, el(Preview, {
                    block: 'hejazer-kafela/package',
                    attributes: pick(props.attributes, ['packageId', 'heading']),
                    skipBlockSupportAttributes: true
                })));
        },
        save: function () { return el(be.InnerBlocks.Content); }
    });

    wp.blocks.registerBlockType(partName, {
        icon: 'editor-table',
        // One entry per part in the block inserter.
        variations: Object.keys(config.parts).map(function (part) {
            return {
                name: part,
                title: config.parts[part],
                attributes: { part: part },
                scope: ['inserter', 'transform'],
                isActive: ['part']
            };
        }),
        edit: function (props) {
            var a = props.attributes;
            var parent = (props.context || {})['hejazer-kafela/packageId'] || '';
            return el('div', be.useBlockProps(),
                panel([
                    el(c.SelectControl, {
                        key: 's', label: t.part, value: a.part, onChange: function (v) { props.setAttributes({ part: v }); },
                        options: Object.keys(config.parts).map(function (v) { return { value: v, label: config.parts[v] }; }),
                        __nextHasNoMarginBottom: true, __next40pxDefaultSize: true
                    }),
                    parent ? null : packagePicker(a, props.setAttributes)
                ]),
                el(c.Disabled, null, el(Preview, {
                    block: partName,
                    attributes: { part: a.part, packageId: a.packageId || parent },
                    skipBlockSupportAttributes: true,
                    EmptyResponsePlaceholder: function () {
                        return el(c.Placeholder, { label: config.parts[a.part] }, t.noPackage);
                    }
                })));
        },
        save: function () { return null; }
    });

    block('hejazer-kafela/office', {
        icon: 'phone',
        attributes: function (a) { return pick(a, ['show', 'justify']); },
        controls: function (a, set) {
            return [
                el(c.SelectControl, {
                    key: 's', label: t.show, value: a.show, onChange: function (v) { set({ show: v }); },
                    options: ['buttons', 'details', 'brand', 'licence'].map(function (v) { return { value: v, label: t[v] }; }),
                    __nextHasNoMarginBottom: true, __next40pxDefaultSize: true
                }),
                el(c.SelectControl, {
                    key: 'j', label: t.position, value: a.justify, onChange: function (v) { set({ justify: v }); },
                    options: ['left', 'center', 'right'].map(function (v) { return { value: v, label: t[v] }; }),
                    __nextHasNoMarginBottom: true, __next40pxDefaultSize: true
                })
            ];
        }
    });

    /* ---- Design library ---- */

    // Where a new section goes: after the selected top-level block, inside the page content
    // when the template around it is on screen too.
    function insert(blocks) {
        var store = wp.data.select('core/block-editor');
        var root = '';
        var holder = (store.getBlocksByName ? store.getBlocksByName('core/post-content') : [])[0];
        if (holder) {
            root = holder;
        }
        var order = store.getBlockOrder(root);
        var index = order.length;
        var selected = store.getSelectedBlockClientId();
        if (selected) {
            var chain = store.getBlockParents(selected).concat(selected);
            order.forEach(function (id, i) {
                if (chain.indexOf(id) !== -1) { index = i + 1; }
            });
        }
        var only = order.length === 1 ? store.getBlock(order[0]) : null;
        var dispatch = wp.data.dispatch('core/block-editor');
        if (only && wp.blocks.isUnmodifiedDefaultBlock(only)) {
            dispatch.replaceBlocks(only.clientId, blocks);
        } else {
            dispatch.insertBlocks(blocks, index, root || undefined);
        }
        wp.data.dispatch('core/notices').createSuccessNotice(t.inserted, { type: 'snackbar' });
    }

    function Card(props) {
        var blocks = useMemo(function () { return wp.blocks.parse(props.design.content); }, [props.design.content]);
        return el('div', { className: 'hk-lib-card' },
            el('div', { className: 'hk-lib-view', 'aria-hidden': true },
                el(be.BlockPreview, { blocks: blocks, viewportWidth: props.design.viewportWidth || 1280 })),
            el('div', { className: 'hk-lib-foot' },
                el('strong', null, props.design.title),
                el(c.Button, {
                    variant: 'primary',
                    size: 'compact',
                    'aria-label': t.insert + ': ' + props.design.title,
                    onClick: function () {
                        insert(blocks.map(function (b) { return wp.blocks.cloneBlock(b); }));
                        props.close();
                    }
                }, t.insert)));
    }

    function Library(props) {
        var group = useState('');
        var query = useState('');
        var designs = wp.data.useSelect(function (select) {
            return select('core').getBlockPatterns();
        }, []);
        var groups = Object.keys(config.groups);
        var mine = (designs || []).filter(function (d) {
            return place(d) !== -1;
        }).sort(function (a, b) { return place(a) - place(b); });
        // The position of a design's group; -1 for a pattern that is not one of these designs.
        function place(d) {
            return groups.findIndex(function (name) { return (d.categories || []).indexOf(name) !== -1; });
        }
        function inGroup(d, name) { return !name || (d.categories || []).indexOf(name) !== -1; }
        var needle = query[0].trim().toLowerCase();
        var shown = mine.filter(function (d) {
            return inGroup(d, group[0]) && (!needle || (d.title + ' ' + (d.keywords || []).join(' ')).toLowerCase().indexOf(needle) !== -1);
        });
        function tab(name, label) {
            var count = mine.filter(function (d) { return inGroup(d, name); }).length;
            if (!count) { return null; }
            return el(c.Button, {
                key: name || 'all',
                className: group[0] === name ? 'is-on' : '',
                'aria-pressed': group[0] === name,
                onClick: function () { group[1](name); }
            }, el('span', null, label), el('span', null, String(count)));
        }
        return el(c.Modal, { title: t.library, onRequestClose: props.close, isFullScreen: true, className: 'hk-lib' },
            el('div', { className: 'hk-lib-body' },
                el('div', { className: 'hk-lib-side' },
                    el(c.SearchControl, { label: t.search, placeholder: t.search, value: query[0], onChange: query[1], __nextHasNoMarginBottom: true }),
                    tab('', t.all),
                    groups.map(function (name) { return tab(name, config.groups[name]); })),
                el('div', { className: 'hk-lib-grid' },
                    !designs ? el(c.Spinner) : shown.length ? shown.map(function (d) {
                        return el(Card, { key: d.name, design: d, close: props.close });
                    }) : el('p', null, t.none))));
    }

    // WordPress has no slot for a labelled button in the editor header, so it is placed there by hand.
    // The same action is in the editor's options menu if the header ever changes.
    function Root() {
        var open = useState(false);
        var slot = useState(null);
        useEffect(function () {
            var node = document.createElement('div');
            node.className = 'hk-lib-slot';
            function place() {
                var bar = document.querySelector('.editor-header__toolbar, .edit-post-header__toolbar, .edit-site-header-edit-mode__start');
                if (bar && node.parentNode !== bar) {
                    bar.appendChild(node);
                    slot[1](node);
                }
            }
            place();
            var stop = wp.data.subscribe(function () { window.requestAnimationFrame(place); });
            return function () { stop(); node.remove(); };
        }, []);
        function show() { open[1](true); }
        var Item = (wp.editor && wp.editor.PluginMoreMenuItem) || (wp.editPost && wp.editPost.PluginMoreMenuItem);
        return el(wp.element.Fragment, null,
            slot[0] && wp.element.createPortal(el(c.Button, { className: 'hk-lib-open', size: 'compact', onClick: show }, t.library), slot[0]),
            Item && el(Item, { icon: 'layout', onClick: show }, t.library),
            open[0] && el(Library, { close: function () { open[1](false); } }));
    }

    wp.plugins.registerPlugin('hejazer-kafela-library', { render: Root, icon: 'layout' });
}(window.wp, window.hejazerKafelaBlocks));
