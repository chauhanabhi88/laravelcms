/**
 * Builds the stylesheet that lets Filament forms and tables sit inside the
 * Bootstrap pages of the classic admin.
 *
 * Filament ships one compiled stylesheet. Loading it as it is would restyle the
 * whole page (it resets every heading, link and button), and Bootstrap would in
 * turn override Filament, because Filament keeps its rules in CSS layers and
 * rules outside a layer always win over those.
 *
 * So every rule is limited to elements inside `.fi-scope`, and each layer is
 * replaced by a number of ids in `:is(#_, .fi-scope)`. No element has the id: it
 * only raises the specificity, which keeps the layers in order and puts all of
 * them above the classic theme.
 *
 * Run `npm run build:filament` after every Filament update.
 */
import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import postcss from 'postcss';

const source = fileURLToPath(new URL('../../../public/css/filament/filament/app.css', import.meta.url));
const target = fileURLToPath(new URL('../resources/assets/css/filament-scoped.css', import.meta.url));

const idsPerLayer = { properties: 0, theme: 0, base: 1, components: 2, utilities: 3 };

const scopeFor = (layer) => (idsPerLayer[layer] ? `:is(${'#_'.repeat(idsPerLayer[layer])},.fi-scope)` : '.fi-scope');

// Editors with styles of their own, which have to win over Filament's reset: the code editor adds
// them at runtime, and `.fi-unscoped` marks a part of the classic theme inside the scope.
const outsideReset = ':where(:not(.cm-editor *,.fi-unscoped *))';

const scopeSelector = (selector, scope, layer) => {
    // Tooltips are attached to <body>, outside the scope. Nothing else uses these names.
    if (selector.includes('tippy')) {
        return selector;
    }

    if ([':root', ':host', 'html'].includes(selector)) {
        return scope;
    }

    if (selector.startsWith(':root.')) {
        return `${selector} ${scope}`;
    }

    const universal = selector.match(/^\*?(::?(before|after))?$/);

    if (universal) {
        return `${scope} ${outsideReset}${universal[1] ?? ''}`;
    }

    // The rest of the reset addresses plain elements: "button", "h1", "::placeholder".
    if (layer === 'base') {
        const [, element, pseudo = ''] = selector.match(/^(.*?)(::.+)?$/);

        return `${scope} ${element}${outsideReset}${pseudo}`;
    }

    return `${scope} ${selector.replace(/^:scope\s+/, '')}`;
};

// Git may change the line endings of the source on checkout.
const css = readFileSync(source, 'utf8').replaceAll('\r', '');
const root = postcss.parse(css);

root.walkAtRules('layer', (layer) => {
    if (!(layer.params in idsPerLayer)) {
        throw new Error(`Unknown CSS layer "${layer.params}": add it to idsPerLayer.`);
    }

    const scope = scopeFor(layer.params);

    layer.walkRules((rule) => {
        if (rule.parent.type === 'atrule' && rule.parent.name.endsWith('keyframes')) {
            return;
        }

        rule.selectors = [...new Set(rule.selectors.map((selector) => scopeSelector(selector, scope, layer.params)))];
    });

    layer.replaceWith(layer.nodes);
});

// Animation names are global, and the classic theme has a "spin" and a "pulse" as well.
const animations = new Set();

root.walkAtRules(/keyframes$/, (keyframes) => {
    animations.add(keyframes.params);
    keyframes.params = `fi-scope-${keyframes.params}`;
});

root.walkDecls(/animat/, (declaration) => {
    declaration.value = declaration.value.replace(/[\w-]+/g, (word) => (animations.has(word) ? `fi-scope-${word}` : word));
});

// Undo what the page's own theme does to elements inside the scope, before any rule of
// Filament applies. "revert" would also drop the attributes that draw icons and size
// images, and the styles that the rich editor, code editor and color picker add at runtime.
const keep = [
    'svg,svg *,img,video,canvas,iframe',
    '.ProseMirror,.ProseMirror pre,.ProseMirror [contenteditable],[class*=ProseMirror-]',
    '.cm-editor,.cm-editor *',
    '.fi-unscoped,.fi-unscoped *',
    'hex-color-picker,hsl-string-color-picker,rgb-string-color-picker,rgba-string-color-picker',
].join();

const reverted = ['', '::before', '::after'].map((pseudo) => `${scopeFor('base')} :where(:not(${keep}))${pseudo}`);

root.prepend(`${reverted.join()}{all:revert}`, `${scopeFor('base')} svg{touch-action:auto}`);

// Livewire hides these with plain rules, which the scoped rules would beat.
const hiddenByLivewire = [
    ...['', '.list-item', '.inline-block', '.inline', '.block', '.flex', '.table', '.grid', '.inline-flex'].map((display) => `loading${display}`),
    ...['', '.none', '.shortest', '.shorter', '.short', '.default', '.long', '.longer', '.longest'].map((delay) => `loading.delay${delay}`),
    'offline',
].map((directive) => `[wire\\:${directive.replaceAll('.', '\\.')}]`);

root.append(`${scopeFor('utilities')} :is(${hiddenByLivewire.join()}){display:none}`);

// The scope takes the place of Filament's <body>, but keeps the font of the page. The top
// bar height keeps an invalid field clear of the fixed header and page title when it is scrolled into view.
root.append(
    `${scopeFor('base')}{--topbar-height:120px;font-family:inherit;font-size:1rem;font-weight:400;color:var(--gray-950);` +
        'text-align:start;text-transform:none;letter-spacing:normal;white-space:normal;overflow-wrap:normal;' +
        '-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale}',
);

// Popups and toasts belong above the fixed header of the classic admin, which has z-index 1030.
const classicHeader = 1030;

root.append(
    `${scopeFor('utilities')} :is(.fi-modal-close-overlay,.fi-modal-window-ctn){z-index:${classicHeader + 20}}`,
    `${scopeFor('utilities')} .fi-no{z-index:${classicHeader + 30}}`,
);

const hash = createHash('sha1').update(css).digest('hex');

writeFileSync(target, `/*! Generated by "npm run build:filament" from Filament's app.css, sha1 ${hash}. Do not edit. */\n${root.toString()}\n`);

console.log(`Wrote ${target}`);
