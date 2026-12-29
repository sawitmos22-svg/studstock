/*
 * Reads supplier certificates (WINJOIN MTC PDFs) from their text layer and pairs every
 * stud item with the nut page that carries the same item number.
 * No DOM access, so it also runs in Node for checks.
 */
(function (root) {
    'use strict';

    function inch(text) {
        const m = String(text).trim().match(/^(?:(\d+)(?:-|\s+))?(\d+)\/(\d+)$|^(\d+(?:\.\d+)?)$/);
        if (!m) return null;
        if (m[4] !== undefined) return Number(m[4]);
        return Number(m[3]) === 0 ? null : Number(m[1] || 0) + Number(m[2]) / Number(m[3]);
    }

    /** Text items of one pdf.js page -> lines, columns separated by two spaces. */
    function pageLines(items) {
        const glyphs = items.filter((i) => i.str && i.str.trim())
            .map((i) => ({ s: i.str, x: i.transform[4], y: i.transform[5], w: i.width }))
            .sort((a, b) => b.y - a.y || a.x - b.x);
        const rows = [];
        glyphs.forEach((g) => {
            const row = rows.find((r) => Math.abs(r.y - g.y) <= 2.5);
            if (row) row.items.push(g);
            else rows.push({ y: g.y, items: [g] });
        });
        return rows.map((row) => {
            row.items.sort((a, b) => a.x - b.x);
            let text = '';
            let end = null;
            row.items.forEach((g) => {
                if (end !== null) text += g.x - end > 6 ? '  ' : (g.x - end > 1.2 ? ' ' : '');
                text += g.s;
                end = g.x + g.w;
            });
            return text;
        });
    }

    const SIZE = '(\\d+(?:-\\d+\\/\\d+|\\/\\d+)?)\\s*["″”]';
    const DASH = '\\s*[-–—]\\s*';

    function parsePage(lines, number) {
        const text = lines.join('\n');
        const kind = /Continuous\s+Thread\s+Stud|Stud\s+Bolt/i.test(text) ? 'stud'
            : (/Hex\s+Nut/i.test(text) ? 'nut' : 'other');
        const page = { page: number, kind, items: [] };
        page.certNo = (text.match(/\b20\d\d-\d{3,}-\d+\b/) || [''])[0];
        page.po = ((text.match(/PO-?\s*([A-Z]{1,4}\d{4,}(?:\s*\([^)\n]{1,12}\))?)/) || [])[1] || '').replace(/\s+/g, ' ');
        // "A193- B7" is the material cell; the standard is written "A193/A193M" and never matches
        page.grade = ((text.match(/\bA(?:193|194|320)\s*-\s*([A-Z0-9]+)/) || [])[1] || '').toUpperCase();
        const xylan = text.match(/Xylan\s*\d+\s*(Blue|Black)/i);
        page.coating = xylan ? xylan[0].replace(/\s+/g, ' ')
            : (/Zinc\s*Plated/i.test(text) ? 'Zinc Plated' : (/Xylan|PTFE|Fluoropolymer/i.test(text) ? '' : 'No Coating'));

        const header = new RegExp('^' + SIZE + '(?:' + DASH + '(\\d+\\s*UNC?|\\d+\\s*UNF))?\\s+([\\d,]+)\\s+([A-Z0-9][A-Z0-9-]{4,})\\b', 'i');
        const studRow = new RegExp('^(\\d{1,4})\\s+' + SIZE + DASH + '(\\d+)\\s*(UNC?|UNF|UNEF)' + DASH + '([\\d\\/ -]*\\d)\\s*["″”]?\\s+([\\d,]+)\\s+\\d[AB]\\b', 'i');
        const nutRow = new RegExp('^(\\d{1,4})\\s+' + SIZE + '(?:' + DASH + '(\\d+)\\s*(UNC?|UNF|UNEF))?\\s+([\\d,]+)\\s+\\d[AB]\\b', 'i');
        lines.forEach((raw) => {
            const line = raw.trim();
            const head = !page.heat && line.match(header);
            if (head) {
                page.sizeText = head[1];
                page.diameter = inch(head[1]);
                page.heat = head[4];
            }
            const row = kind === 'stud' ? line.match(studRow) : (kind === 'nut' ? line.match(nutRow) : null);
            if (!row) return;
            const item = { no: Number(row[1]), diameter: inch(row[2]), thread: row[3] ? row[3] + ' ' + row[4].toUpperCase() : '' };
            if (kind === 'stud') {
                item.lengthText = row[5].trim();
                item.length = inch(item.lengthText);
                item.qty = Number(row[6].replace(/,/g, ''));
                if (item.length === null) return;
            } else {
                item.qty = Number(row[5].replace(/,/g, ''));
            }
            page.items.push(item);
        });
        // The quantity of the page is the sum of its items: a gap means a row was not read
        const total = lines.map((l) => l.trim().match(header)).find(Boolean);
        page.total = total ? Number(total[3].replace(/,/g, '')) : null;
        page.sum = page.items.reduce((sum, i) => sum + i.qty, 0);
        return page;
    }

    /** One group per (stud page, nut page): that is one two-page print. */
    function pairPages(pages) {
        const groups = new Map();
        const warnings = [];
        const nuts = pages.filter((p) => p.kind === 'nut');
        pages.filter((p) => p.kind === 'stud').forEach((stud) => {
            if (!stud.certNo || !stud.grade || !stud.items.length) {
                warnings.push(`หน้า ${stud.page}: อ่านข้อมูลใบเซอร์ stud ไม่ครบ`);
                return;
            }
            if (stud.total !== null && stud.total !== stud.sum) {
                warnings.push(`หน้า ${stud.page}: จำนวนรวมในตารางไม่ตรงกับหัวใบเซอร์ (${stud.sum} / ${stud.total})`);
            }
            stud.items.forEach((item) => {
                const nut = nuts.find((n) => n.certNo && n.items.some((i) => i.no === item.no
                    && Math.abs(i.diameter - item.diameter) < 0.001));
                if (!nut) {
                    warnings.push(`หน้า ${stud.page} Item ${item.no}: ไม่พบใบเซอร์ nut ที่คู่กัน`);
                    return;
                }
                const key = stud.page + ':' + nut.page;
                if (!groups.has(key)) groups.set(key, { stud, nut, items: [] });
                groups.get(key).items.push(item);
            });
        });
        return { groups: [...groups.values()], warnings };
    }

    const api = { inch, pageLines, parsePage, pairPages };
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    else root.CertParser = api;
})(typeof window !== 'undefined' ? window : globalThis);
