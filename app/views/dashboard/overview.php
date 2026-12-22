<?php if (!defined('APP_BOOTSTRAPPED')) { http_response_code(404); exit; } ?>
            <section id="home" class="dash-section" data-tab-home aria-label="หน้าหลัก">
                <div class="page-head">
                    <div>
                        <p class="eyebrow"><?= date('d/m/Y') ?> · <?= date('H:i') ?> น.</p>
                        <h1>สวัสดี <?= h($u['full_name']) ?></h1>
                        <p class="text-sm text-base-content/60"><?= $manager ? 'ภาพรวมคลังสินค้าและงานที่รอคุณอยู่' : ($stockStaff ? 'สแกนสินค้าเพื่อรับเข้า เบิกออก หรือปรับยอด' : 'สแกน QR หรือค้นหาสินค้าเพื่อเบิก') ?></p>
                    </div>
                </div>

                <div class="grid gap-3 lg:grid-cols-3">
                    <a href="index.php#issue" data-nav-tab="issue" data-nav-scan class="scan-tile group flex min-h-24 items-center gap-4 rounded-box bg-gradient-to-br from-neutral to-primary p-5 text-primary-content shadow-lg shadow-primary/20 transition active:scale-[0.99] lg:col-span-2">
                        <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-primary-content/15"><?= $icon('scan', 'size-8') ?></span>
                        <span class="min-w-0">
                            <b class="block text-xl">สแกน QR <?= $canViewStock ? 'เพื่อทำรายการ' : 'เพื่อเบิกสินค้า' ?></b>
                            <small class="text-sm text-primary-content/75">เปิดกล้องแล้วส่องที่ฉลากสินค้า ระบบจะเลือกสินค้าให้ทันที</small>
                        </span>
                        <span class="ml-auto hidden text-2xl transition group-hover:translate-x-1 sm:block" aria-hidden="true"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                    </a>
                    <a href="index.php#issue" data-nav-tab="issue" data-nav-search class="flex min-h-24 items-center gap-4 rounded-box border border-base-300 bg-base-100 p-5 transition hover:border-primary/40">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-primary/10 text-primary"><?= $icon('search', 'size-7') ?></span>
                        <span><b class="block text-lg">ค้นหาสินค้า</b><small class="text-sm text-base-content/60">พิมพ์ SKU / JDE / ขนาด</small></span>
                    </a>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <?php if ($canViewStock): ?>
                        <a href="index.php#lowStock" data-nav-tab="lowStock" class="rounded-box border border-base-300 bg-base-100 p-4 transition hover:border-warning/50">
                            <small class="flex items-center gap-1.5 text-xs text-base-content/60"><?= $icon('alert', 'size-4 text-warning') ?> สินค้าใกล้หมด</small>
                            <b class="mt-1 block text-2xl text-warning tabular-nums"><?= number_format($totals['low_count']) ?></b>
                        </a>
                    <?php endif; ?>
                    <?php if ($manager): ?>
                        <a href="index.php?page=accounts#stock-requests" class="rounded-box border p-4 transition <?= $pendingStockRequestCount > 0 ? 'border-error/30 bg-error/5 hover:border-error/60' : 'border-base-300 bg-base-100 hover:border-primary/40' ?>">
                            <small class="flex items-center gap-1.5 text-xs text-base-content/60"><?= $icon('check', 'size-4 text-error') ?> คำขอรออนุมัติ</small>
                            <b class="mt-1 block text-2xl tabular-nums <?= $pendingStockRequestCount > 0 ? 'text-error' : '' ?>"><?= number_format($pendingStockRequestCount) ?></b>
                        </a>
                    <?php endif; ?>
                    <?php if ($canViewStock): ?>
                        <a href="index.php#inventory" data-nav-tab="inventory" class="rounded-box border border-base-300 bg-base-100 p-4 transition hover:border-primary/40">
                            <small class="flex items-center gap-1.5 text-xs text-base-content/60"><?= $icon('box', 'size-4 text-primary') ?> รายการสินค้า</small>
                            <b class="mt-1 block text-2xl tabular-nums"><?= number_format($totals['skus']) ?></b>
                        </a>
                    <?php endif; ?>
                    <a href="index.php#history" data-nav-tab="history" class="rounded-box border border-base-300 bg-base-100 p-4 transition hover:border-primary/40">
                        <small class="flex items-center gap-1.5 text-xs text-base-content/60"><?= $icon('history', 'size-4 text-accent') ?> ประวัติล่าสุด</small>
                        <b class="mt-1 block text-lg">ดูรายการ <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i></b>
                    </a>
                </div>

                <?php if ($manager): ?>
                    <div class="stats stats-vertical mt-3 w-full border border-base-300 bg-base-100 sm:stats-horizontal">
                        <div class="stat">
                            <div class="stat-title">SKU ทั้งหมด</div>
                            <div class="stat-value text-2xl text-heading sm:text-3xl" data-live-stat="skus"><?= number_format($totals['skus']) ?></div>
                            <div class="stat-desc whitespace-normal">Master <?= number_format(count($awardedItems)) ?> รายการ · <?= number_format($masterItemsWithoutSku) ?> ไม่มี Part Number/JDE</div>
                        </div>
                        <div class="stat">
                            <div class="stat-title">จำนวนคงเหลือรวม</div>
                            <div class="stat-value text-2xl text-heading sm:text-3xl" data-live-stat="pieces"><?= number_format($totals['pieces']) ?></div>
                            <div class="stat-desc">ชิ้น รวมทุก SKU</div>
                        </div>
                        <div class="stat">
                            <div class="stat-title">ใกล้หมด / หมดสต๊อก</div>
                            <div class="stat-value text-2xl text-warning sm:text-3xl" data-live-stat="low"><?= number_format($totals['low_count']) ?></div>
                            <div class="stat-desc">ถึงจุดขั้นต่ำหรือหมด</div>
                        </div>
                        <div class="stat">
                            <div class="stat-title">รายการทั้งหมด</div>
                            <div class="stat-value text-2xl text-heading sm:text-3xl" id="transactionTotalCount"><?= number_format($transactionTotal) ?></div>
                            <div class="stat-desc">รับเข้า เบิกออก ปรับยอด</div>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
