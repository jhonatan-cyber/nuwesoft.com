#!/usr/bin/env node
/**
 * Audita llamadas a t() que resuelven a OBJETOS/ARRAYS intermedios del JSON de
 * i18n — patrón que NO funciona en este vue-i18n (t() devuelve el literal de la
 * clave para no-hojas). Las claves deben ser planas/hoja.
 *
 * Uso: node scripts/audit-t-object.cjs
 * Exit code 1 si hay hallazgos.
 */
const fs = require('fs');
const path = require('path');

const ROOT = path.join(__dirname, '..');
const es = require(path.join(ROOT, 'resources', 'js', 'i18n', 'es.json'));

function leafPaths(node, prefix, out) {
    for (const [k, v] of Object.entries(node)) {
        const p = prefix ? `${prefix}.${k}` : k;
        if (v && typeof v === 'object' && !Array.isArray(v)) {
            leafPaths(v, p, out);
        } else {
            out.add(p);
        }
    }
}

const leaves = new Set();
leafPaths(es, '', leaves);
const isIntermediate = (key) =>
    !leaves.has(key) && [...leaves].some((l) => l.startsWith(`${key}.`));

function scan(dir, results) {
    for (const f of fs.readdirSync(dir)) {
        const p = path.join(dir, f);
        if (fs.statSync(p).isDirectory()) {
            scan(p, results);
            continue;
        }
        if (!/\.(vue|js)$/.test(f) || f.endsWith('.spec.js')) continue;
        const src = fs.readFileSync(p, 'utf8');
        const re = /(?:t|\$t|tm)\(\s*(['"`])([^'"`]+)\1/g;
        let m;
        while ((m = re.exec(src)) !== null) {
            const key = m[2];
            if (isIntermediate(key)) {
                results.push({ file: path.relative(ROOT, p), key });
            }
        }
    }
}

const hits = [];
scan(path.join(ROOT, 'resources', 'js'), hits);

console.log(`claves-hoja en es.json: ${leaves.size}`);
if (hits.length === 0) {
    console.log('OK — ninguna t() resuelve a objeto/array intermedio.');
    process.exit(0);
}
console.log(`HALLAZGOS (${hits.length}):`);
for (const h of hits) console.log(`  ${h.file} -> ${h.key}`);
process.exit(1);
