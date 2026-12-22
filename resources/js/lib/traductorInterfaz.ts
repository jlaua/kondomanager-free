// Capa de traducción administrable desde base de datos (tabla `traducciones_interfaz`).
// Reemplaza textos visibles y atributos (placeholder, title, aria-label) que coincidan
// exactamente con un texto original registrado para el idioma activo.

type Mapa = Record<string, string>;

let mapa: Mapa = {};
let mapaNormalizado: Map<string, string> = new Map();
let prefijos: Array<[string, string]> = [];
let observer: MutationObserver | null = null;
const ATRIBUTOS = ['placeholder', 'title', 'aria-label'];
const IGNORAR = new Set(['SCRIPT', 'STYLE', 'TEXTAREA', 'CODE', 'PRE']);

const normalizar = (t: string) => t.replace(/\s+/g, ' ').trim();

function traducir(texto: string): string | null {
    const limpio = normalizar(texto);
    if (!limpio) return null;
    const exacto = mapaNormalizado.get(limpio);
    if (exacto) return exacto;
    const lower = limpio.toLowerCase();
    const matchLower = mapaNormalizado.get(lower);
    if (matchLower) {
        return limpio === limpio.toUpperCase() ? matchLower.toUpperCase() : matchLower;
    }
    for (const [pref, repl] of prefijos) {
        if (lower.startsWith(pref)) {
            return repl + limpio.slice(pref.length);
        }
    }
    return null;
}

function procesarNodo(nodo: Node): void {
    if (nodo.nodeType === Node.TEXT_NODE) {
        const padre = nodo.parentElement;
        if (!padre || IGNORAR.has(padre.tagName) || padre.isContentEditable) return;
        const actual = nodo.nodeValue ?? '';
        const nuevo = traducir(actual);
        if (nuevo !== null && nuevo !== actual) {
            const espIni = actual.match(/^\s*/)?.[0] ?? '';
            const espFin = actual.match(/\s*$/)?.[0] ?? '';
            nodo.nodeValue = espIni + normalizar(nuevo) + espFin;
        }
        return;
    }
    if (nodo.nodeType !== Node.ELEMENT_NODE) return;
    const el = nodo as Element;
    if (IGNORAR.has(el.tagName)) return;
    for (const attr of ATRIBUTOS) {
        const v = el.getAttribute(attr);
        if (v) {
            const nuevo = traducir(v);
            if (nuevo !== null && nuevo !== v) el.setAttribute(attr, normalizar(nuevo));
        }
    }
    el.childNodes.forEach(procesarNodo);
}

export function aplicarTraducciones(nuevoMapa: Mapa | null | undefined): void {
    mapa = nuevoMapa ?? {};
    mapaNormalizado = new Map();
    prefijos = [];
    for (const [orig, trad] of Object.entries(mapa)) {
        const o = normalizar(orig);
        mapaNormalizado.set(o, trad);
        mapaNormalizado.set(o.toLowerCase(), trad);
        if (o.endsWith(':')) {
            prefijos.push([o.toLowerCase(), trad]);
        }
    }
    if (typeof document === 'undefined' || mapaNormalizado.size === 0) return;
    procesarNodo(document.body);
}

export function iniciarTraductor(mapaInicial: Mapa | null | undefined): void {
    if (typeof window === 'undefined') return;
    aplicarTraducciones(mapaInicial);
    if (observer) return;
    observer = new MutationObserver((mutaciones) => {
        if (mapaNormalizado.size === 0) return;
        for (const m of mutaciones) {
            if (m.type === 'characterData') procesarNodo(m.target);
            else if (m.type === 'attributes') procesarNodo(m.target);
            else m.addedNodes.forEach(procesarNodo);
        }
    });
    observer.observe(document.body, {
        childList: true,
        subtree: true,
        characterData: true,
        attributes: true,
        attributeFilter: ATRIBUTOS,
    });
}
