const recordsTable = document.getElementById('records-table');
const recordsFilter = document.getElementById('records-filter');
const recordsCount = document.getElementById('records-count');
const recordsEmpty = document.getElementById('records-empty');
const mobileSort = document.getElementById('records-mobile-sort');
const recordsBody = recordsTable.tBodies[0];
const recordRows = Array.from(recordsBody.querySelectorAll('[data-record-row]'));
const sortButtons = recordsTable.querySelectorAll('[data-sort-column]');
const collator = new Intl.Collator(undefined, { sensitivity: 'base', numeric: true });

let sortColumn = Number(recordsTable.dataset.defaultSort);
let ascending = true;

function filterRecords() {
    const terms = recordsFilter.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
    let visibleCount = 0;

    for (const row of recordRows) {
        const text = Array.from(row.cells, cell => cell.textContent.trim()).join(' ').toLocaleLowerCase();
        const matches = terms.every(term => text.includes(term));
        row.hidden = !matches;
        if (matches) {
            visibleCount++;
        }
    }

    recordsEmpty.hidden = visibleCount !== 0;
    recordsCount.textContent = `${visibleCount} of ${recordRows.length} ${recordsTable.dataset.recordLabel}`;
}

function sortRecords(column, direction = sortColumn === column ? !ascending : true) {
    ascending = direction;
    sortColumn = column;

    recordRows.sort((first, second) => {
        const left = first.cells[column].textContent.trim();
        const right = second.cells[column].textContent.trim();
        const comparison = collator.compare(left, right);
        return ascending ? comparison : -comparison;
    });

    for (const row of recordRows) {
        recordsBody.insertBefore(row, recordsEmpty);
    }

    for (const button of sortButtons) {
        const active = Number(button.dataset.sortColumn) === sortColumn;
        button.closest('th').setAttribute('aria-sort', active ? (ascending ? 'ascending' : 'descending') : 'none');
        const icon = button.querySelector('i');
        icon.classList.remove('fa-sort', 'fa-sort-up', 'fa-sort-down');
        icon.classList.add(active ? (ascending ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort');
    }

    mobileSort.value = `${sortColumn}:${ascending ? 'asc' : 'desc'}`;
}

recordsFilter.addEventListener('input', filterRecords);
mobileSort.addEventListener('change', () => {
    const [column, direction] = mobileSort.value.split(':');
    sortRecords(Number(column), direction === 'asc');
});

for (const button of sortButtons) {
    button.addEventListener('click', () => sortRecords(Number(button.dataset.sortColumn)));
}

for (const row of recordRows) {
    if (row.classList.contains('record-link-row')) {
        row.addEventListener('click', event => {
            if (!event.target.closest('a') && !window.getSelection().toString()) {
                row.querySelector('.record-link').click();
            }
        });
    }
}
