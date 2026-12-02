<div class="card mb-4 print-hide">
    <form method="GET" action="<?= base_url('admin/reports') ?>" class="d-flex align-items-center" style="gap: 1rem;">
        <h4 style="margin:0; margin-right: 2rem;">Filter Laporan</h4>
        
        <select name="month" class="form-control" style="width: 150px;">
            <?php 
                $months = ['01'=>'Januari', '02'=>'Februari', '03'=>'Maret', '04'=>'April', '05'=>'Mei', '06'=>'Juni', '07'=>'Juli', '08'=>'Agustus', '09'=>'September', '10'=>'Oktober', '11'=>'November', '12'=>'Desember'];
                foreach($months as $k => $v): 
            ?>
                <option value="<?= $k ?>" <?= $month == $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
        </select>
        
        <select name="year" class="form-control" style="width: 120px;">
            <?php for($i = date('Y')-2; $i <= date('Y'); $i++): ?>
                <option value="<?= $i ?>" <?= $year == $i ? 'selected' : '' ?>><?= $i ?></option>
            <?php endfor; ?>
        </select>
        
        <button type="submit" class="btn btn-primary">Tampilkan</button>
        <button type="button" class="btn btn-secondary ml-auto" onclick="window.print()">Cetak Laporan</button>
    </form>
</div>

<div class="row d-flex flex-wrap mb-4" style="gap: 1.5rem;">
    <div class="col card flex-1 text-center py-4">
        <h3 style="margin-top:0; color: var(--text-secondary);">Total Pendapatan</h3>
        <h2 style="margin:0; color: var(--navy-900); font-size: 32px;"><?= format_rupiah($monthlyRevenue) ?></h2>
    </div>
    <div class="col card flex-1 text-center py-4">
        <h3 style="margin-top:0; color: var(--text-secondary);">Total Transaksi Selesai</h3>
        <h2 style="margin:0; color: var(--navy-900); font-size: 32px;"><?= number_format($monthlyTransactions) ?></h2>
    </div>
</div>

<div class="row d-flex flex-wrap" style="gap: 1.5rem;">
    <div class="col card flex-2" style="min-width: 300px;">
        <h4>Pendapatan Harian (<?= $months[$month] ?> <?= $year ?>)</h4>
        <div class="table-responsive mt-3">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jml Transaksi</th>
                        <th>Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($dailyData)): ?>
                        <?php foreach($dailyData as $d): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($d['date'])) ?></td>
                            <td><?= esc($d['count']) ?></td>
                            <td><strong><?= format_rupiah($d['total']) ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center">Belum ada data untuk periode ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="col card flex-1" style="min-width: 300px;">
        <h4>10 Menu Terlaris</h4>
        <div class="table-responsive mt-3">
            <table class="table">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Terjual</th>
                        <th>Total Rp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($bestSellers)): ?>
                        <?php foreach($bestSellers as $bs): ?>
                        <tr>
                            <td><?= esc($bs['product_name_snapshot']) ?></td>
                            <td><?= esc($bs['qty']) ?></td>
                            <td><?= format_rupiah($bs['total_sales']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center">Belum ada data.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    @media print {
        body { background: white !important; }
        .sidebar { display: none !important; }
        .main-content { margin-left: 0 !important; width: 100% !important; }
        .print-hide { display: none !important; }
        .card { box-shadow: none !important; border: 1px solid #ddd !important; }
        * { color: black !important; }
    }
</style>
