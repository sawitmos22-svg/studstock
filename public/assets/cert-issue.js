/* Issue page: shows the stud + nut certificates of the chosen product, ready to print. */
(function () {
    'use strict';
    const panel = document.getElementById('certPanel');
    if (!panel) return;
    const list = document.getElementById('certList');
    const csrf = panel.dataset.csrf;
    let request = 0;

    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };

    function printCertificate(url) {
        // Phones and tablets cannot print a framed PDF: open it and print from the viewer
        if (!navigator.pdfViewerEnabled || window.matchMedia('(pointer: coarse)').matches) {
            window.open(url, '_blank', 'noopener');
            return;
        }
        document.getElementById('certPrintFrame')?.remove();
        const frame = el('iframe', 'cert-print-frame');
        frame.id = 'certPrintFrame';
        frame.title = 'ใบเซอร์สำหรับปริ้น';
        frame.addEventListener('load', () => {
            try {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            } catch {
                window.open(url, '_blank', 'noopener');
            }
        });
        frame.src = url;
        document.body.append(frame);
    }

    function card(cert) {
        const url = `index.php?cert=${cert.id}`;
        const box = el('div', 'rounded-box border border-base-300 bg-base-100 p-3');
        box.append(el('b', 'block', `PO ${cert.po_no} · Item ${cert.item_no}`));
        const facts = el('div', 'mt-1 grid gap-0.5 text-sm');
        facts.append(
            el('span', '', `Stud ${cert.stud_grade} · ${cert.stud_cert_no} · Heat ${cert.stud_heat || '-'}`),
            el('span', '', `Nut ${cert.nut_grade} · ${cert.nut_cert_no} · Heat ${cert.nut_heat || '-'}`)
        );
        box.append(facts);
        cert.notes.forEach((note) => box.append(el('p', 'mt-1 text-sm text-error', note)));
        const actions = el('div', 'mt-3 flex flex-wrap gap-2');
        const print = el('button', 'btn btn-primary btn-sm', 'ปริ้นใบเซอร์ 2 ใบ');
        print.type = 'button';
        print.addEventListener('click', () => printCertificate(url));
        const open = el('a', 'btn btn-outline btn-sm', 'เปิดดู');
        open.href = url;
        open.target = '_blank';
        open.rel = 'noopener';
        actions.append(print, open);
        box.append(actions);
        return box;
    }

    window.showCertificates = async (productId) => {
        const mine = ++request;
        panel.hidden = false;
        list.replaceChildren(el('p', 'small-note', 'กำลังค้นหาใบเซอร์...'));
        try {
            const response = await fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'product_certificates', csrf_token: csrf, product_id: productId })
            });
            const json = await response.json();
            if (mine !== request) return;
            if (!response.ok) throw new Error(json.error);
            if (!json.certificates.length) {
                list.replaceChildren(el('p', 'small-note', 'ยังไม่มีใบเซอร์ของสินค้านี้ในระบบ'));
                return;
            }
            const nodes = json.certificates.map(card);
            if (nodes.length > 1) nodes.unshift(el('p', 'small-note', 'สินค้านี้มีใบเซอร์หลาย PO เลือกปริ้นเฉพาะ PO ของของที่เบิกจริง'));
            list.replaceChildren(...nodes);
        } catch (error) {
            if (mine !== request) return;
            list.replaceChildren(el('p', 'text-sm text-error', error.message || 'ค้นหาใบเซอร์ไม่สำเร็จ'));
        }
    };
})();
