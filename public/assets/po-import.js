/* "นำเข้าจำนวนตาม PO": check the file first, show what will change, then save. */
(function () {
    'use strict';
    var dialog = document.getElementById('importPoDialog');
    var open = document.getElementById('importPoBtn');
    if (!dialog || !open) return;

    var form = document.getElementById('importPoForm');
    var file = document.getElementById('importPoFile');
    var preview = document.getElementById('importPoPreview');
    var restartRow = document.getElementById('importPoRestartRow');
    var restart = document.getElementById('importPoRestart');
    var restartText = document.getElementById('importPoRestartText');
    var submit = document.getElementById('importPoSubmit');
    var message = document.getElementById('importPoMsg');
    var checked = null;

    function number(value) { return Number(value).toLocaleString('en-US'); }

    function reset() {
        checked = null;
        preview.replaceChildren();
        restartRow.hidden = true;
        restart.checked = false;
        submit.textContent = 'ตรวจสอบไฟล์';
        submit.disabled = false;
        message.textContent = '';
    }

    function line(text, className) {
        var p = document.createElement('p');
        if (className) p.className = className;
        p.textContent = text;
        preview.append(p);
    }

    function list(title, rows) {
        if (!rows.length) return;
        var details = document.createElement('details');
        var summary = document.createElement('summary');
        summary.className = 'cursor-pointer font-semibold';
        summary.textContent = title + ' ' + number(rows.length) + ' รายการ';
        var ul = document.createElement('ul');
        ul.className = 'mt-1 list-disc px-5';
        rows.forEach(function (text) {
            var li = document.createElement('li');
            li.textContent = text;
            ul.append(li);
        });
        details.append(summary, ul);
        preview.append(details);
    }

    function showPlan(result) {
        var plan = result.plan;
        preview.replaceChildren();
        result.pos.forEach(function (po) {
            var total = plan.totals[po];
            line('PO ' + po + ': ' + number(total.items) + ' SKU รวม ' + number(total.qty) + ' ชิ้น', 'font-semibold');
        });
        list('จะเพิ่มจำนวน', plan.items.map(function (item) {
            return 'No. ' + item.no + ' · ' + item.sku + ': ' + Object.keys(item.add).map(function (po) {
                return po + ' +' + number(item.add[po]);
            }).join(', ');
        }));
        list('PO นี้เคยรับเข้าแล้ว จะไม่เพิ่มซ้ำ', plan.already.map(function (item) {
            return 'No. ' + item.no + ' · ' + item.sku + ': ' + item.po + ' ในระบบ ' + number(item.received) + ' ในไฟล์ ' + number(item.file);
        }));
        list('ไม่พบในระบบ จะข้าม', plan.missing.map(function (item) { return 'No. ' + item.no + ' · ' + item.sku; }));
        list('มีในระบบแต่ไม่มีในไฟล์ จะคงไว้', plan.extra.map(function (item) { return item.sku + ' คงเหลือ ' + number(item.qty); }));
        list('หมายเหตุจากไฟล์', result.notes);

        var old = plan.items.filter(function (item) { return item.restart; });
        restartRow.hidden = old.length === 0;
        restartText.textContent = 'เริ่มยอดใหม่ตามไฟล์ โดยตั้งยอดเดิมเป็น 0 ก่อน (' + old.map(function (item) {
            return 'No. ' + item.no + ' คงเหลือ ' + number(item.current);
        }).join(', ') + ') ถ้าไม่เลือก จำนวนในไฟล์จะบวกเพิ่มจากยอดเดิม';

        checked = plan.items.length ? result : null;
        submit.disabled = !plan.items.length;
        submit.textContent = plan.items.length ? 'ยืนยันนำเข้า' : 'ไม่มีจำนวนใหม่ให้นำเข้า';
    }

    open.addEventListener('click', function () { reset(); form.reset(); dialog.showModal(); });
    document.getElementById('closeImportPoDialog').addEventListener('click', function () { dialog.close(); });
    file.addEventListener('change', reset);

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var body = new FormData(form);
        body.append('action', 'import_po_quantities');
        if (checked) {
            body.append('confirm', '1');
            body.append('fingerprint', checked.fingerprint);
            body.append('restart', restart.checked && !restartRow.hidden ? '1' : '0');
        }
        submit.disabled = true;
        message.textContent = checked ? 'กำลังบันทึก...' : 'กำลังตรวจสอบ...';
        fetch('api.php', { method: 'POST', body: body }).then(function (response) {
            return response.json().catch(function () {
                throw new Error('เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่');
            }).then(function (result) {
                if (!response.ok) throw new Error([result.error || 'นำเข้าไม่สำเร็จ'].concat(result.errors || []).join(' · '));
                return result;
            });
        }).then(function (result) {
            message.textContent = '';
            if (result.plan) { showPlan(result); return; }
            message.textContent = 'นำเข้าแล้ว ' + number(result.items) + ' SKU · ' + number(result.rows) + ' รายการรับเข้า · รวม ' + number(result.units) + ' ชิ้น';
            setTimeout(function () { location.reload(); }, 1500);
        }).catch(function (error) {
            reset();
            message.textContent = error.message;
        });
    });
})();
