import DataTable from 'datatables.net-dt';
import $ from 'jquery';
import { dataGridRenderers } from './renderers';

function columnsFor(table) {
    return Array.from(table.querySelectorAll('thead th')).map((header) => {
        const key = header.dataset.gridColumn;

        if (!key) {
            throw new Error('Every DataGrid column needs a data-grid-column value.');
        }

        const column = {
            data: key,
            name: header.dataset.gridName || key,
            searchable: header.dataset.searchable !== 'false',
            orderable: header.dataset.orderable !== 'false',
        };

        const renderer = dataGridRenderers[header.dataset.renderer];

        if (renderer) {
            column.render = renderer;
        }

        return column;
    });
}

function createDataGrid(table) {
    const filters = Array.from(document.querySelectorAll('[data-grid-filter]'))
        .filter((filter) => filter.dataset.gridFilter === table.dataset.gridName);

    const grid = new DataTable(table, {
        processing: true,
        serverSide: true,
        ajax: {
            url: table.dataset.source,
            data: (request) => {
                filters.forEach((filter) => {
                    request[filter.dataset.filterName] = filter.value;
                });
            },
        },
        columns: columnsFor(table),
        pageLength: Number(table.dataset.pageLength || 15),
        lengthMenu: [10, 15, 25, 50],
        order: [[Number(table.dataset.orderColumn || 0), table.dataset.orderDirection || 'asc']],
        language: {
            search: `Search ${table.dataset.gridName || 'records'}:`,
            emptyTable: 'No records found.',
        },
    });

    filters.forEach((filter) => {
        $(filter).on('change.dataGrid', () => grid.ajax.reload());
    });

    return grid;
}

export function initializeDataGrids(root = document) {
    return Array.from(root.querySelectorAll('[data-data-grid]')).map(createDataGrid);
}
