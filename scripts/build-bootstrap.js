#!/usr/bin/env node

/**
 * Genera css/bootstrap.theme.min.css, la copia recortada de css/bootstrap.min.css (el fichero oficial, que no se toca).
 *
 * Una regla se queda si todas sus clases aparecen en el PHP o el JS del tema, o son de una de las familias de FAMILIES.
 * Las reglas sin clases (reboot, :root, tablas, títulos, impresión...) se quedan siempre, y el orden no cambia.
 *
 * Uso: npm run build:bootstrap
 * Con --check no escribe: falla si el fichero no está al día (Bootstrap nuevo, o una clase que el tema usa y falta).
 */

const fs = require('fs');
const path = require('path');
const postcss = require('postcss');

const ROOT = path.join(__dirname, '..');
const SOURCE = path.join(ROOT, 'css/bootstrap.min.css');
const OUTPUT = path.join(ROOT, 'css/bootstrap.theme.min.css');

// Clases que un editor puede escribir en una entrada o una página aunque el tema no las use.
const FAMILIES = [
    /^(container|row|col|g[xy]?-\d|offset|order)/, // rejilla, en todos los anchos
    /^(table|caption)/,
    /^(btn(?!-check|-close)|alert|badge|card)/,
    /^[mp][tbsexy]?-(\d|auto)$/, // espaciados sin punto de ruptura
    /^(text|bg|fw|fst|fs|lh|h|display)-/,
    /^(border|rounded|shadow|lead|small|list-(un|in)|blockquote|img|figure|ratio|clearfix|visually-hidden)/,
    /^(d|float|w|align|justify-content)-[a-z0-9]+(-[a-z]{3,})?$/,
];

const classesOf = (selector) =>
    (selector.replace(/:not\([^)]*\)/g, '').match(/\.[a-z][\w-]*/gi) || []).map((name) => name.slice(1));

const themeFiles = ['.', 'inc', 'template-parts', 'js'].flatMap((dir) =>
    fs
        .readdirSync(path.join(ROOT, dir))
        .filter((file) => /\.(php|js)$/.test(file))
        .map((file) => path.join(ROOT, dir, file))
);
// Cualquier palabra del código cuenta como clase: sobra alguna regla, pero no se escapa ninguna clase escrita entera.
// shortcut: no ve las clases construidas por trozos ('col-' . $n); si una no es de FAMILIES, hay que añadirla ahí.
const words = new Set(themeFiles.flatMap((file) => fs.readFileSync(file, 'utf8').match(/[\w-]+/g) || []));
const isKept = (name) => words.has(name) || FAMILIES.some((family) => family.test(name));

const css = postcss.parse(fs.readFileSync(SOURCE, 'utf8'));
css.walkRules((rule) => {
    const selectors = rule.selectors.filter((selector) => classesOf(selector).every(isKept));
    if (!selectors.length) rule.remove();
    else if (selectors.length < rule.selectors.length) rule.selectors = selectors;
});
css.walkAtRules((atRule) => {
    if (atRule.nodes && !atRule.nodes.length) atRule.remove();
});
const result = css.toString();

if (!process.argv.includes('--check')) {
    fs.writeFileSync(OUTPUT, result);
} else if (!fs.existsSync(OUTPUT) || fs.readFileSync(OUTPUT, 'utf8') !== result) {
    console.error('css/bootstrap.theme.min.css no está al día: ejecuta «npm run build:bootstrap» y súbelo.');
    process.exit(1);
}
