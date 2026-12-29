<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
<?php if ($manager): ?>
            <section id="stock-requests" class="panel mb-4 border-primary/30 ring-1 ring-primary/10" data-pending-count="<?= count($stockRequests) ?>" data-pending-ids="<?= h(implode(',', array_map(static fn(array $request): int => (int) $request['id'], $stockRequests))) ?>">
                <div class="panel-head">
                    <div>
                        <h2>คำขอรออนุมัติ</h2>
                        <p id="stockRequestSummary">มี <?= number_format(count($stockRequests)) ?> รายการรอการยืนยัน · อนุมัติแล้วระบบจึงเปลี่ยนยอดคงเหลือ</p>
                    </div>
                    <button class="btn btn-outline" id="refreshStockRequestsBtn" type="button"><i class="fa-solid fa-rotate" aria-hidden="true"></i> รีเฟรช</button>
                </div>

                <p id="stockRequestMsg" class="mb-2 text-sm text-error empty:hidden" role="status" aria-live="polite"></p>
                <div class="overflow-x-auto">
                    <table class="table card-table auto-label stock-requests-table">
                        <thead>
                            <tr>
                                <th>วันที่ขอ</th>
                                <th>ผู้ขอ</th>
                                <th>ประเภท</th>
                                <th>สินค้า</th>
                                <th>จำนวน / ยอดใหม่</th>
                                <th>คงเหลือปัจจุบัน</th>
                                <th>รายละเอียด</th>
                                <th>การยืนยัน</th>
                            </tr>
                        </thead>
                        <tbody id="stockRequestRows">
                            <?php foreach ($stockRequests as $request): ?>
                                <tr>
                                    <td><?= h($request['created_at']) ?></td>
                                    <td><?= h($request['requester_full_name']) ?><small class="subcell"><?= h($request['requester_username']) ?></small></td>
                                    <td><?= $request['request_type'] === 'OUT' ? 'เบิกออก' : ($request['request_type'] === 'IN' ? 'รับเข้า' : 'ปรับยอด') ?></td>
                                    <td>
                                        <b class="sku-no"<?= sku_no_attr((string) $request['sku']) ?>><?= h($request['sku']) ?></b>
                                        <small class="subcell"><?= h($request['description'] ?: ($request['size_mm'] . ' × ' . $request['length_mm'] . ' mm · ' . $request['grade'])) ?></small>
                                    </td>
                                    <td><?= number_format($request['qty']) ?> ชิ้น</td>
                                    <td><?= number_format($request['current_qty']) ?> ชิ้น</td>
                                    <td class="request-detail">
                                        <?php if ($request['po_no'] !== ''): ?>
                                            <small class="subcell">PO: <b><?= h($request['po_no']) ?></b></small>
                                        <?php endif; ?>
                                        <?php if ($request['job_ref'] !== ''): ?>
                                            <small class="subcell">ใบงาน: <b><?= h($request['job_ref']) ?></b></small>
                                        <?php endif; ?>
                                        <b class="request-note"><?= h($request['note'] !== '' ? $request['note'] : '-') ?></b>
                                    </td>
                                    <td>
                                        <div class="stock-request-actions">
                                            <button class="btn btn-primary btn-sm review-stock-request-btn" type="button" data-request-id="<?= (int) $request['id'] ?>" data-decision="approve"><i class="fa-solid fa-check" aria-hidden="true"></i> อนุมัติ</button>
                                            <button class="btn btn-error btn-sm review-stock-request-btn" type="button" data-request-id="<?= (int) $request['id'] ?>" data-decision="reject"><i class="fa-solid fa-xmark" aria-hidden="true"></i> ปฏิเสธ</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$stockRequests): ?>
                                <tr><td colspan="8" class="muted">ไม่มีคำขอที่รออนุมัติ</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
<?php endif; ?>
