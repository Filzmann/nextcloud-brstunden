import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';

/**
 * Liefert den vollstaendigen serverseitigen Template-Quelltext der App in
 * Render-Reihenfolge: index.php, dabei werden die require-Zeilen fuer
 * Partials (rekursiv) durch den jeweiligen Partial-Inhalt ersetzt.
 */
export function brstundenTemplateSource(appRoot) {
    const expand = (file) => {
        const source = readFileSync(file, 'utf8');
        const dir = dirname(file);
        return source.replace(/require __DIR__ \. '([^']+\.php)';/g, (_, rel) => expand(resolve(dir, '.' + rel)));
    };
    return expand(resolve(appRoot, 'templates/index.php'));
}
