/* Loaded before every other script on signed-in pages. When the session has ended or the server does not
 * answer, calls to api.php get a readable error, and a bar on top of the page offers the way back in. */
(function () {
    'use strict';
    const send = window.fetch.bind(window);
    let ended = null;

    const reply = (status, error) => new Response(JSON.stringify({ error }), {
        status, headers: { 'Content-Type': 'application/json' }
    });

    function end(message, action) {
        if (!ended) {
            ended = message;
            const bar = document.createElement('div');
            bar.id = 'sessionEndedBar';
            bar.setAttribute('role', 'alert');
            bar.className = 'fixed inset-x-0 top-0 z-[1000] flex flex-wrap items-center justify-center gap-3 bg-warning p-3 text-warning-content shadow-lg';
            const text = document.createElement('b');
            text.textContent = message;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-primary';
            button.textContent = action;
            button.addEventListener('click', () => window.location.reload());
            bar.append(text, button);
            document.body.append(bar);
        }
        return reply(401, ended);
    }

    window.fetch = async function (resource, options) {
        if (resource !== 'api.php') return send(resource, options);
        // This page's token no longer works, so asking again cannot succeed before a reload
        if (ended) return reply(401, ended);
        let response;
        try {
            response = await send(resource, options);
        } catch (error) {
            if (error.name === 'AbortError') throw error;
            throw new Error('เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ชั่วคราว ตรวจสอบรายการล่าสุดก่อนทำซ้ำ');
        }
        if (response.redirected || response.status === 401) {
            return end('ออกจากระบบแล้ว ข้อมูลที่กรอกค้างไว้ยังไม่ถูกบันทึก', 'เข้าสู่ระบบใหม่');
        }
        if (response.status === 403) {
            const body = await response.clone().json().catch(() => ({}));
            if (String(body.error || '').startsWith('คำขอหมดอายุ')) {
                return end('หน้านี้เปิดค้างไว้ก่อนเข้าสู่ระบบครั้งล่าสุด', 'โหลดหน้าใหม่');
            }
        }
        if (response.status >= 502 && response.status <= 504
            && !(response.headers.get('Content-Type') || '').includes('json')) {
            return reply(response.status, 'เซิร์ฟเวอร์ไม่ตอบชั่วคราว ตรวจสอบรายการล่าสุดก่อนทำซ้ำ');
        }
        return response;
    };
})();
