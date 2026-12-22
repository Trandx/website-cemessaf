// Copie dans resources/icons/lucide/ les icônes Lucide listées dans resources/icons/icons.json.
// Usage : npm run icons   (après avoir ajouté un nom d'icône dans icons.json)
// Catalogue : https://lucide.dev/icons — licence ISC (voir resources/icons/LICENSE-lucide.txt).
import { readFileSync, writeFileSync, mkdirSync, existsSync, copyFileSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const source = join(root, 'node_modules', 'lucide-static', 'icons');
const target = join(root, 'resources', 'icons', 'lucide');
const names = JSON.parse(readFileSync(join(root, 'resources', 'icons', 'icons.json'), 'utf8'));

mkdirSync(target, { recursive: true });
const missing = [];
for (const name of names) {
    const file = join(source, `${name}.svg`);
    if (!existsSync(file)) { missing.push(name); continue; }
    // On retire le commentaire de licence et les attributs de taille : le composant Blade les fixe.
    const svg = readFileSync(file, 'utf8')
        .replace(/<!--[\s\S]*?-->/g, '')
        .replace(/<svg[^>]*>/, (tag) => tag.replace(/\s(class|width|height)="[^"]*"/g, ''))
        .replace(/\s+/g, ' ').replace(/> </g, '><').trim();
    writeFileSync(join(target, `${name}.svg`), svg + '\n');
}
copyFileSync(join(root, 'node_modules', 'lucide-static', 'LICENSE'), join(root, 'resources', 'icons', 'LICENSE-lucide.txt'));
console.log(`${names.length - missing.length} icônes synchronisées.`);
if (missing.length) { console.error('Introuvables :', missing.join(', ')); process.exitCode = 1; }
