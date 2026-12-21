<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<?php if ($manager): ?>
            <section id="accounts" class="panel mb-4">
                <div class="panel-head">
                    <div>
                        <h2>บัญชีผู้ใช้</h2>
                        <p>สร้างบัญชีแยกตามบุคคล เพื่อให้ตรวจสอบผู้เข้าใช้งานและผู้ทำรายการได้</p>
                    </div>
                    <a class="btn btn-outline" href="index.php?export=accounts"><i class="fa-solid fa-download" aria-hidden="true"></i> ส่งออก CSV</a>
                </div>

                <form id="userForm" class="grid items-end gap-3 rounded-box bg-base-200/60 p-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="field-label" for="newUsername">ชื่อผู้ใช้</label>
                        <input class="input w-full" id="newUsername" name="username" minlength="3" maxlength="80" pattern="[A-Za-z0-9._-]+" autocomplete="off" required>
                    </div>
                    <div>
                        <label class="field-label" for="newFullName">ชื่อ-นามสกุล</label>
                        <input class="input w-full" id="newFullName" name="full_name" maxlength="160" required>
                    </div>
                    <div>
                        <label class="field-label" for="newPassword">รหัสผ่านเริ่มต้น (อย่างน้อย 8 ตัว)</label>
                        <div class="join w-full">
                            <input class="input join-item w-full" id="newPassword" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                            <button class="btn join-item toggle-password-visibility-btn" type="button" data-password-target="newPassword" aria-label="แสดงรหัสผ่าน" aria-pressed="false">แสดงรหัสผ่าน</button>
                        </div>
                    </div>
                    <div>
                        <label class="field-label" for="newRole">สิทธิ์การใช้งาน</label>
                        <select class="select w-full" id="newRole" name="role">
                            <option value="manager">ผู้จัดการ</option>
                            <option value="stock_staff">พนักงานคลัง (รับเข้า / เบิกออก / ปรับยอด โดยรออนุมัติ)</option>
                            <option value="employee">พนักงานเบิกสินค้า</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4">
                        <button class="btn btn-primary w-full sm:w-auto" type="submit"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> สร้างบัญชี</button>
                    </div>
                </form>
                <p id="userMsg" class="mt-2 text-sm empty:hidden" role="status"></p>

                <div class="overflow-x-auto">
                    <table class="table card-table auto-label mt-4">
                        <thead>
                            <tr>
                                <th>ชื่อ-นามสกุล</th>
                                <th>ชื่อผู้ใช้</th>
                                <th>สิทธิ์</th>
                                <th>สถานะ</th>
                                <th>สร้างเมื่อ</th>
                                <th>การจัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($accounts as $account): ?>
                                <tr>
                                    <td class="font-semibold"><?= h($account['full_name']) ?></td>
                                    <td><?= h($account['username']) ?></td>
                                    <td><?= $account['role'] === 'manager' ? 'ผู้จัดการ' : ($account['role'] === 'stock_staff' ? 'พนักงานคลัง' : 'พนักงานเบิกสินค้า') ?></td>
                                    <td><span class="badge badge-soft <?= (int) $account['active'] === 1 ? 'badge-success' : 'badge-ghost' ?>"><?= (int) $account['active'] === 1 ? 'ใช้งาน' : 'ปิดใช้งาน' ?></span></td>
                                    <td><?= h($account['created_at']) ?></td>
                                    <td>
                                        <div class="account-actions flex flex-wrap gap-1.5">
                                            <button
                                                class="btn btn-outline btn-sm change-user-password-btn"
                                                type="button"
                                                data-user-id="<?= (int) $account['id'] ?>"
                                                data-user-name="<?= h($account['full_name']) ?>"
                                            >เปลี่ยนรหัสผ่าน</button>
                                            <?php if ((int) $account['id'] !== (int) $u['id']): ?>
                                                <button
                                                    class="btn btn-outline btn-sm set-user-active-btn"
                                                    type="button"
                                                    data-user-id="<?= (int) $account['id'] ?>"
                                                    data-user-name="<?= h($account['full_name']) ?>"
                                                    data-active="<?= (int) $account['active'] ?>"
                                                    aria-label="<?= (int) $account['active'] === 1 ? 'ระงับบัญชี ' : 'เปิดใช้งานบัญชี ' ?><?= h($account['full_name']) ?>"
                                                ><?= (int) $account['active'] === 1 ? 'ระงับบัญชี' : 'เปิดใช้งาน' ?></button>
                                                <button
                                                    class="btn btn-error btn-sm delete-user-btn"
                                                    type="button"
                                                    data-user-id="<?= (int) $account['id'] ?>"
                                                    data-user-name="<?= h($account['full_name']) ?>"
                                                    data-username="<?= h($account['username']) ?>"
                                                >ลบบัญชี</button>
                                            <?php else: ?>
                                                <span class="muted">บัญชีปัจจุบัน</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
<?php endif; ?>
