<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
            <section class="page-head">
                <div>
                    <p class="eyebrow">USER ADMINISTRATION</p>
                    <h1>บัญชีผู้ใช้และประวัติการเข้าใช้งาน</h1>
                    <p class="muted">จัดการบัญชี ตรวจสอบกิจกรรม และอนุมัติคำขอทำรายการสต๊อกจากหน้าเฉพาะสำหรับผู้จัดการ</p>
                </div>
                <a class="btn btn-ghost" href="index.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> กลับหน้าหลัก</a>
            </section>



            <?php require __DIR__ . '/dashboard/approvals.php'; ?>
            <?php require __DIR__ . '/dashboard/accounts.php'; ?>
            <?php require __DIR__ . '/dashboard/activity.php'; ?>
            <section class="panel mb-4">
                <div class="panel-head">
                    <div>
                        <h2>ส่งออกข้อมูลที่เลือก</h2>
                        <p>เลือกชุดข้อมูลที่ต้องการ แล้วดาวน์โหลดเป็น ZIP ซึ่งภายในแยกเป็นไฟล์ CSV</p>
                    </div>
                </div>
                <form id="selectedExportForm" action="index.php" method="get">
                    <input type="hidden" name="export" value="selected">
                    <div class="export-datasets mb-3 flex flex-wrap gap-x-5 gap-y-2">
                        <label class="flex cursor-pointer items-center gap-2 text-sm"><input class="select-export-dataset checkbox checkbox-sm checkbox-primary" type="checkbox" name="datasets[]" value="products"> สินค้าทั้งหมด</label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm"><input class="select-export-dataset checkbox checkbox-sm checkbox-primary" type="checkbox" name="datasets[]" value="accounts"> บัญชีผู้ใช้</label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm"><input class="select-export-dataset checkbox checkbox-sm checkbox-primary" type="checkbox" name="datasets[]" value="activity"> ประวัติการเข้าใช้งาน</label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm"><input class="select-export-dataset checkbox checkbox-sm checkbox-primary" type="checkbox" name="datasets[]" value="transactions"> ประวัติรับเข้า-เบิกออก</label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold"><input id="selectAllExportDatasets" class="checkbox checkbox-sm" type="checkbox"> เลือกทั้งหมด</label>
                    </div>
                    <button id="exportSelectedDatasetsBtn" class="btn btn-primary" type="submit" disabled>ดาวน์โหลดข้อมูลที่เลือก</button>
                </form>
            </section>

            <dialog id="changeUserPasswordDialog" class="modal modal-bottom sm:modal-middle">
                <form id="changeUserPasswordForm" class="modal-box grid w-full max-w-md gap-3">
                    <div class="panel-head">
                        <div>
                            <h2>เปลี่ยนรหัสผ่าน</h2>
                            <p id="changePasswordUserName"></p>
                        </div>
                        <button class="btn btn-ghost btn-sm" id="closeChangePasswordDialog" type="button" aria-label="ปิดหน้าต่าง"><i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i></button>
                    </div>
                    <input type="hidden" id="changePasswordUserId">
                    <div>
                        <label class="field-label" for="newUserPassword">รหัสผ่านใหม่ (8–72 ไบต์)</label>
                        <div class="join w-full">
                            <input class="input join-item w-full" id="newUserPassword" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                            <button class="btn join-item toggle-password-visibility-btn" type="button" data-password-target="newUserPassword" aria-label="แสดงรหัสผ่าน" aria-pressed="false">แสดงรหัสผ่าน</button>
                        </div>
                    </div>
                    <div>
                        <label class="field-label" for="confirmUserPassword">ยืนยันรหัสผ่านใหม่</label>
                        <div class="join w-full">
                            <input class="input join-item w-full" id="confirmUserPassword" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                            <button class="btn join-item toggle-password-visibility-btn" type="button" data-password-target="confirmUserPassword" aria-label="แสดงรหัสผ่าน" aria-pressed="false">แสดงรหัสผ่าน</button>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-block mt-2" id="changeUserPasswordSubmit" type="submit">บันทึก</button>
                    <p id="changeUserPasswordMsg" class="text-sm empty:hidden" role="status" aria-live="polite"></p>
                </form>
                <form method="dialog" class="modal-backdrop"><button aria-label="ปิด">ปิด</button></form>
            </dialog>
        </main>
    </div>
</div>
