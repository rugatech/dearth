<?php

$recordCount = count($records);
$columnLabels = array_values($columns);
?>
        <div class="card records-card">
            <div class="card-body border-bottom d-flex flex-wrap align-items-end justify-content-between gap-3">
                <div class="records-search flex-grow-1">
                    <label for="records-filter" class="form-label fw-semibold">Search <?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                        <input type="search" class="form-control" id="records-filter" placeholder="Search any column" aria-controls="records-table">
                    </div>
                </div>
                <div class="d-md-none w-100">
                    <label for="records-mobile-sort" class="form-label fw-semibold">Sort by</label>
                    <select class="form-select" id="records-mobile-sort" aria-controls="records-table">
                        <?php foreach ($columnLabels as $column => $columnLabel): ?>
                            <option value="<?= $column ?>:asc"<?= $column === $defaultSort ? ' selected' : '' ?>><?= htmlspecialchars($columnLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (ascending)</option>
                            <option value="<?= $column ?>:desc"><?= htmlspecialchars($columnLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (descending)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <span id="records-count" class="small text-body-secondary" role="status"><?= $recordCount ?> of <?= $recordCount ?> <?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="records-table" data-record-label="<?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-default-sort="<?= $defaultSort ?>">
                    <thead class="table-light">
                        <tr>
                            <?php foreach ($columnLabels as $column => $columnLabel): ?>
                                <th scope="col" aria-sort="<?= $column === $defaultSort ? 'ascending' : 'none' ?>">
                                    <button type="button" class="btn btn-sm text-body fw-semibold text-nowrap px-0 d-flex align-items-center gap-2" data-sort-column="<?= $column ?>">
                                        <?= htmlspecialchars($columnLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        <i class="fa-solid <?= $column === $defaultSort ? 'fa-sort-up' : 'fa-sort' ?> text-body-secondary" aria-hidden="true"></i>
                                    </button>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $record): ?>
                            <?php $recordUrl = $rowLink === null ? null : $rowLink($record); ?>
                            <tr data-record-row<?= $recordUrl !== null ? ' class="record-link-row"' : '' ?>>
                                <?php foreach ($columns as $field => $columnLabel): ?>
                                    <td data-label="<?= htmlspecialchars($columnLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <?php if ($recordUrl !== null && $field === array_key_first($columns)): ?>
                                            <a class="record-link" href="<?= htmlspecialchars($recordUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
                                        <?php else: ?>
                                            <?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="records-empty"<?= $records === [] ? '' : ' hidden' ?>><td colspan="<?= count($columns) ?>" class="text-center text-body-secondary py-4">No <?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> found.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <script src="/js/records-table.js" defer></script>
