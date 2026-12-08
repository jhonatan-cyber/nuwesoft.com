#!/usr/bin/env node
/**
 * Detecta botones/enlaces icon-only sin nombre accesible en los templates .vue.
 *
 * Un elemento interactivo (<button>, <a>, <Button>, <Link>, <DialogClose>)
 * necesita un nombre accesible: aria-label, aria-labelledby, texto visible o un
 * <span class="sr-only">. Si solo contiene iconos (o nada) y carece de todo lo
 * anterior, se reporta. El atributo `title` NO se considera suficiente
 * (fallback débil de la accesibilidad, no traducible).
 *
 * Uso: node scripts/check-icon-only-buttons.mjs [--fix-info]
 * Salida: lista de hallazgos + exit code 1 si hay alguno.
 */
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join, relative, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { parse } from '@vue/compiler-sfc';

const ROOT = resolve(fileURLToPath(new URL('..', import.meta.url)));
const SCAN_DIR = join(ROOT, 'resources', 'js');

// Etiquetas tratadas como controles interactivos (HTML nativo + componentes que renderizan botones/enlaces).
const INTERACTIVE_TAGS = new Set(['button', 'a', 'Button', 'Link', 'DialogClose']);

// Tipos de nodo de @vue/compiler-sfc (NodeTypes)
const ELEMENT = 1;
const TEXT = 2;
const INTERPOLATION = 5;
const ATTRIBUTE = 6;
const DIRECTIVE = 7;

function vueFiles(dir) {
    const out = [];
    for (const entry of readdirSync(dir)) {
        const full = join(dir, entry);
        if (statSync(full).isDirectory()) {
            out.push(...vueFiles(full));
        } else if (full.endsWith('.vue')) {
            out.push(full);
        }
    }
    return out;
}

// Iconos importados de librerías de iconos por archivo: esos tags NO aportan nombre accesible.
const ICON_LIBS = ['lucide-vue-next', 'lucide'];
const ICON_IMPORT_RE = /import\s*\{([^}]*)\}\s*from\s*['"](?:lucide-vue-next|lucide)['"]/g;

function iconImports(descriptor) {
    const source = [descriptor.script?.content, descriptor.scriptSetup?.content].filter(Boolean).join('\n');
    const icons = new Set();
    for (const match of source.matchAll(ICON_IMPORT_RE)) {
        for (const name of match[1].split(',')) {
            const clean = name.trim();
            if (clean) icons.add(clean);
        }
    }
    return icons;
}

function staticAttr(node, name) {
    for (const prop of node.props || []) {
        if (prop.type === ATTRIBUTE && prop.name === name) {
            return prop.value ? prop.value.content : '';
        }
    }
    return null;
}

function boundAttr(node, name) {
    return (node.props || []).some(
        (p) => p.type === DIRECTIVE && p.name === 'bind' && p.arg && p.arg.content === name,
    );
}

function hasDirective(node, name) {
    return (node.props || []).some((p) => p.type === DIRECTIVE && p.name === name);
}

function hasClass(node, token) {
    const cls = staticAttr(node, 'class');
    return cls !== null && cls.split(/\s+/).includes(token);
}

/**
 * Recoge las fuentes de nombre accesible del subárbol:
 * { text, srOnly, slot, vHtml, unknown }
 * - `img` con alt (estático o dinámico) aporta nombre.
 * - Componentes que no son iconos de librería conocida se tratan como
 *   desconocidos (info.unknown): podrían renderizar texto/alt internamente,
 *   así que no se marcan (evita falsos positivos; limitación documentada).
 */
function collectNameSources(node, info, icons) {
    for (const child of node.children || []) {
        if (child.type === TEXT) {
            if (child.content.trim() !== '') info.text = true;
        } else if (child.type === INTERPOLATION) {
            info.text = true;
        } else if (child.type === ELEMENT) {
            if (child.tag === 'slot') info.slot = true;
            if (hasClass(child, 'sr-only')) info.srOnly = true;
            if (hasDirective(child, 'html')) info.vHtml = true;
            if (child.tag === 'img' && (staticAttr(child, 'alt') !== null || boundAttr(child, 'alt'))) {
                info.text = true;
            }
            const isNative = /^[a-z]/.test(child.tag) || child.tag.includes('-');
            const isIcon = icons.has(child.tag);
            if (!isNative && !isIcon) {
                info.unknown = true;
            }
            collectNameSources(child, info, icons);
        }
    }
}

function walk(node, file, findings, icons) {
    if (node && node.type === ELEMENT) {
        if (INTERACTIVE_TAGS.has(node.tag)) {
            const hasAriaLabel = staticAttr(node, 'aria-label') !== null || boundAttr(node, 'aria-label');
            const hasAriaLabelledby = staticAttr(node, 'aria-labelledby') !== null || boundAttr(node, 'aria-labelledby');
            const info = { text: false, srOnly: false, slot: false, vHtml: false, unknown: false };
            collectNameSources(node, info, icons);
            const hasName = hasAriaLabel || hasAriaLabelledby || info.text || info.srOnly || info.slot || info.vHtml;
            if (!hasName && !info.unknown) {
                findings.push({ file, line: node.loc.start.line, tag: node.tag });
            }
        }
    }
    for (const child of node?.children || []) {
        walk(child, file, findings, icons);
    }
}

const findings = [];
let scanned = 0;

for (const file of vueFiles(SCAN_DIR)) {
    const source = readFileSync(file, 'utf8');
    const { descriptor, errors } = parse(source, { filename: file });
    if (errors.length > 0 || !descriptor.template) continue;
    scanned += 1;
    walk(descriptor.template.ast, file, findings, iconImports(descriptor));
}

if (findings.length === 0) {
    console.log(`✅ ${scanned} templates .vue analizados — sin botones icon-only sin nombre accesible.`);
    process.exit(0);
}

console.log(`❌ ${findings.length} botón(es)/enlace(s) icon-only sin nombre accesible (aria-label, aria-labelledby, texto o sr-only):\n`);
for (const f of findings) {
    const rel = relative(ROOT, f.file).replaceAll('\\', '/');
    console.log(`  ${rel}:${f.line}  <${f.tag}>`);
}
console.log(`\nTotal analizados: ${scanned} templates .vue`);
process.exit(1);
