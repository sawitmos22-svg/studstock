/* Certificate page: reads the chosen PDFs in the browser, then sends one two-page PDF per stud + nut pair. */
(function () {
    'use strict';
    const script = document.getElementById('certUploadScript');
    const $ = (id) => document.getElementById(id);
    const { pageLines, parsePage, pairPages } = window.CertParser;
    window.pdfjsLib.GlobalWorkerOptions.workerSrc = script.dataset.worker;
    let ready = [];
    let run = 0;

    const say = (text) => { $('certMessage').textContent = text; };
    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };

    async function post(body) {
        const isForm = body instanceof FormData;
        const response = await fetch('api.php', {
            method: 'POST',
            headers: isForm ? {} : { 'Content-Type': 'application/json' },
            body: isForm ? body : JSON.stringify(body)
        });
        let json = null;
        try { json = await response.json(); } catch { /* reported below */ }
        if (!response.ok || !json) throw new Error(json?.error || `เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง (HTTP ${response.status})`);
        return json;
    }

    async function readFile(file) {
        const bytes = new Uint8Array(await file.arrayBuffer());
        // pdf.js takes over the buffer it is given, so hand it a copy
        const pdf = await window.pdfjsLib.getDocument({ data: bytes.slice(), isEvalSupported: false, verbosity: 0 }).promise;
        const pages = [];
        for (let n = 1; n <= pdf.numPages; n += 1) {
            const content = await (await pdf.getPage(n)).getTextContent();
            pages.push(parsePage(pageLines(content.items), n));
        }
        await pdf.destroy();
        const { groups, warnings } = pairPages(pages);
        const po = (pages.find((p) => p.po) || {}).po || file.name.replace(/\.pdf$/i, '').slice(0, 60);
        return { name: file.name, bytes, groups, warnings, po };
    }

    function preview(result) {
        const items = result.groups.reduce((sum, g) => sum + g.items.length, 0);
        const box = el('div', 'rounded-box border border-base-300 p-3');
        box.append(el('b', 'block', `PO ${result.po}`), el('small', 'text-xs text-base-content/60',
            `${result.name} · พบ ${items} รายการ · ${result.groups.length} คู่ stud + nut`));
        if (!items) result.warnings.push('ไม่พบใบเซอร์ stud และ nut ที่อ่านได้ ไฟล์อาจเป็นภาพสแกนหรือเป็นรูปแบบอื่น');
        result.warnings.forEach((w) => box.append(el('p', 'mt-1 text-sm text-error', w)));
        $('certPreview').append(box);
    }

    $('certFiles').addEventListener('change', async (event) => {
        const mine = ++run;
        ready = [];
        $('certPreview').replaceChildren();
        $('certSaveBtn').disabled = true;
        for (const file of event.target.files) {
            say(`กำลังอ่าน ${file.name}...`);
            try {
                const result = await readFile(file);
                if (mine !== run) return;
                preview(result);
                if (result.groups.length) ready.push(result);
            } catch (error) {
                if (mine !== run) return;
                console.error(error);
                $('certPreview').append(el('p', 'text-sm text-error', `อ่านไฟล์ ${file.name} ไม่ได้`));
            }
        }
        $('certSaveBtn').disabled = !ready.length;
        say(ready.length ? 'ตรวจจำนวนรายการแล้วกดบันทึก' : '');
    });

    $('certSaveBtn').addEventListener('click', async () => {
        $('certSaveBtn').disabled = true;
        $('certFiles').disabled = true;
        const total = ready.reduce((sum, r) => sum + r.groups.length, 0);
        let done = 0;
        try {
            for (const result of ready) {
                const source = await window.PDFLib.PDFDocument.load(result.bytes, { updateMetadata: false });
                for (const { stud, nut, items } of result.groups) {
                    say(`กำลังบันทึก ${done + 1} / ${total}...`);
                    const pair = await window.PDFLib.PDFDocument.create();
                    (await pair.copyPages(source, [stud.page - 1, nut.page - 1])).forEach((p) => pair.addPage(p));
                    pair.setTitle(`${result.po} ${stud.certNo} + ${nut.certNo}`);
                    const form = new FormData();
                    form.append('action', 'save_certificate');
                    form.append('csrf_token', script.dataset.csrf);
                    form.append('meta', JSON.stringify({
                        po_no: result.po,
                        source_name: result.name,
                        stud_cert_no: stud.certNo,
                        nut_cert_no: nut.certNo,
                        stud_heat: stud.heat || '',
                        nut_heat: nut.heat || '',
                        stud_grade: stud.grade,
                        nut_grade: nut.grade,
                        coating: stud.coating,
                        diameter_in: items[0].diameter,
                        size_text: stud.sizeText || '',
                        items: items.map((i) => ({ no: i.no, length: i.length, length_text: i.lengthText, qty: i.qty }))
                    }));
                    form.append('file', new Blob([await pair.save()], { type: 'application/pdf' }), 'cert.pdf');
                    await post(form);
                    done += 1;
                }
            }
            say(`บันทึกแล้ว ${done} คู่`);
            setTimeout(() => window.location.reload(), 1000);
        } catch (error) {
            say(`บันทึกได้ ${done} จาก ${total} คู่ · ${error.message} · กดบันทึกอีกครั้งเพื่อทำต่อได้`);
            $('certSaveBtn').disabled = false;
            $('certFiles').disabled = false;
        }
    });

    document.querySelectorAll('[data-cert-po]').forEach((button) => button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            await post({
                action: 'set_certificate_active',
                csrf_token: script.dataset.csrf,
                po_no: button.dataset.certPo,
                active: Number(button.dataset.certActive)
            });
            window.location.reload();
        } catch (error) {
            button.disabled = false;
            say(error.message);
        }
    }));
})();
