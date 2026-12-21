import $ from 'jquery';
import select2 from 'select2';

select2(window, $);

export function initializeSelect2(root = document) {
    $(root).find('.js-select2').select2({
        width: '100%',
        allowClear: true,
    });
}
