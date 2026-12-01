<section class="wms-web-card overflow-x-auto">
    <h2 class="wms-section-title"><?= $e($sectionTitle) ?></h2>
    <table class="wms-table responsive-records" aria-label="<?= $e($sectionTitle) ?>">
        <thead><tr><?php foreach ($headers as $header): ?><th scope="col"><?= $e($header) ?></th><?php endforeach ?></tr></thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
                <tr><?php foreach ($headers as $field => $header): ?><td data-label="<?= $e($header) ?>"><?= $e($format($field, $row->{$field} ?? null)) ?></td><?php endforeach ?></tr>
            <?php endforeach ?>
            <?php if ($rows === []): ?><tr><td class="wms-table-message" colspan="<?= count($headers) ?>">Không có dữ liệu.</td></tr><?php endif ?>
        </tbody>
    </table>
</section>
