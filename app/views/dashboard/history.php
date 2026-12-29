<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
            <section id="history" class="dash-section" data-tab-history aria-labelledby="historyTitle">
                <div class="page-head">
                    <div>
                        <p class="eyebrow">ประวัติ</p>
                        <h1 id="historyTitle">รับเข้า–เบิกออก</h1>
                        <p id="transactionSummary" class="text-sm text-base-content/60" data-page="<?= (int) $transactionPage ?>" data-manager="<?= $manager ? '1' : '0' ?>"><span id="transactionPageInfo">หน้า <?= number_format($transactionPage) ?> / <?= number_format($transactionPages) ?><?= $manager ? ' · เลือกรายการในหน้านี้เพื่อลบ' : '' ?></span> <span id="transactionLiveStatus" role="status" aria-live="polite"></span></p>
                    </div>
                    <div class="log-actions flex flex-wrap gap-2">
                        <?php if ($manager): ?>
                            <a class="btn btn-outline" href="?export=transactions"><?= $icon('download', 'size-4') ?> Export</a>
                            <button class="btn btn-outline btn-error delete-selected-logs-btn" data-log-type="transactions" type="button" disabled><i class="fa-solid fa-trash-can" aria-hidden="true"></i> ลบที่เลือก</button>
                        <?php endif; ?>
                    </div>
                </div>

                <button class="back-to-top btn btn-circle btn-secondary fixed right-4 bottom-[calc(5.5rem+env(safe-area-inset-bottom))] z-30 shadow-lg lg:bottom-6" id="backToTop" type="button" aria-label="กลับไปด้านบน" title="กลับไปด้านบน" hidden>
                    <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
                </button>

                <div class="panel overflow-x-auto max-lg:border-0 max-lg:bg-transparent max-lg:p-0 max-lg:shadow-none">
                    <table class="table card-table" id="historyTable">
                        <thead>
                            <tr>
                                <?php if ($manager): ?>
                                    <th class="w-10"><input class="select-all-logs checkbox checkbox-sm" type="checkbox" aria-label="เลือกประวัติรับเข้าและเบิกออกทั้งหมดในหน้านี้"></th>
                                <?php endif; ?>
                                <th>วันเวลา</th>
                                <th>ประเภท</th>
                                <th>SKU</th>
                                <th>PO</th>
                                <th class="text-right">จำนวน</th>
                                <th class="w-28 whitespace-normal text-right">คงเหลือหลังทำรายการ</th>
                                <th>ผู้ทำรายการ</th>
                                <th>ใบงาน</th>
                            </tr>
                        </thead>
                        <tbody id="transactionRows">
                            <?php foreach ($recent as $r): ?>
                                <tr data-transaction-id="<?= (int) $r['id'] ?>" class="hover:bg-base-200/60">
                                    <?php if ($manager): ?>
                                        <td><input class="select-log-row checkbox checkbox-sm" type="checkbox" value="<?= h($r['id']) ?>" aria-label="เลือก log ประวัติรับเข้าและเบิกออก"></td>
                                    <?php endif; ?>
                                    <td class="whitespace-nowrap tabular-nums"><?= h($r['created_at']) ?></td>
                                    <td>
                                        <span class="badge <?= $r['txn_type'] === 'OUT' ? 'badge-warning' : ($r['txn_type'] === 'IN' ? 'badge-success' : 'badge-info') ?> badge-soft">
                                            <?= $r['txn_type'] === 'OUT' ? 'เบิกออก' : ($r['txn_type'] === 'IN' ? 'รับเข้า' : 'ปรับยอด') ?>
                                        </span>
                                    </td>
                                    <td class="font-semibold"><span class="sku-no"<?= sku_no_attr((string) $r['sku']) ?>><?= h($r['sku']) ?></span></td>
                                    <td class="log-po whitespace-nowrap font-semibold"><?= h($r['po_no']) ?></td>
                                    <td class="tabular-nums lg:text-right">
                                        <?= number_format($r['qty']) ?>
                                        <?php if ($r['note'] !== ''): ?>
                                            <small class="subcell"><?= h($r['note']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="tabular-nums lg:text-right"><?= number_format($r['balance_after']) ?></td>
                                    <td><?= h($r['full_name']) ?><small class="subcell"><?= h($r['username']) ?></small></td>
                                    <td><?= h($r['job_ref']) ?></td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (!$recent): ?>
                                <tr>
                                    <td colspan="<?= $manager ? '9' : '8' ?>" class="muted">ยังไม่มีประวัติรายการ</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <nav class="log-pagination" id="transactionPagination" aria-label="หน้าประวัติรับเข้าและเบิกออก" <?= $transactionPages <= 1 ? 'hidden' : '' ?>>
                    <?php if ($transactionPage > 1): ?>
                        <a class="btn btn-outline btn-sm" href="index.php?txn_page=<?= $transactionPage - 1 ?>#history"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i> ก่อนหน้า</a>
                    <?php endif; ?>
                    <span>หน้า <?= number_format($transactionPage) ?> จาก <?= number_format($transactionPages) ?></span>
                    <?php if ($transactionPage < $transactionPages): ?>
                        <a class="btn btn-outline btn-sm" href="index.php?txn_page=<?= $transactionPage + 1 ?>#history">ถัดไป <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                    <?php endif; ?>
                </nav>
            </section>

            
        </main>
    </div>
</div>
