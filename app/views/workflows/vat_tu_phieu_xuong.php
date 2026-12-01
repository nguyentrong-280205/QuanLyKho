<section class="wms-web-card space-y-3">
    <h3 class="font-semibold">Nguyên liệu xưởng yêu cầu</h3>
    <div class="overflow-x-auto">
        <table class="wms-table" aria-label="Nguyên liệu xưởng yêu cầu">
            <thead><tr><th scope="col">Mã nguyên liệu</th><th scope="col">Tên nguyên liệu</th><th scope="col">Số lượng yêu cầu</th><th scope="col">Đơn vị</th></tr></thead>
            <tbody>
                <?php foreach ($entry->materials as $material): ?>
                    <tr>
                        <td><?= $e($material->code) ?></td><td><?= $e($material->name) ?></td>
                        <td><?= $e(Kho\SoLuongHienThi::dinhDang($material->quantityBase)) ?></td><td><?= $e($material->unitName) ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($entry->materials === []): ?><tr><td colspan="4" class="wms-table-message">Phiếu chưa có dòng nguyên liệu.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</section>
