import $ from 'jquery';
import registerSelect2 from 'select2';
import 'select2/dist/css/select2.css';
import '../css/destination-select.css';

export function enhanceDestinationSelect(select) {
    registerSelect2(window, $);

    const field = select.closest('.listing-destination');
    const error = field.querySelector('[data-destination-error]');
    const control = $(select);
    control.select2({
        placeholder: 'Choose a destination',
        width: '100%',
        dropdownParent: $(field),
    });
    const selection = field.querySelector('.select2-selection');
    const currentLabel = selection.getAttribute('aria-labelledby');
    selection.setAttribute('aria-labelledby', 'listing-destination-label ' + currentLabel);
    selection.setAttribute('aria-required', 'true');

    control.on('select2:open', () => {
        field.querySelector('.select2-search__field')?.setAttribute('aria-label', 'Search destinations');
    });
    control.on('change', () => {
        error.hidden = true;
        selection.removeAttribute('aria-invalid');
    });
    select.addEventListener('invalid', event => {
        event.preventDefault();
        error.hidden = false;
        selection.setAttribute('aria-invalid', 'true');
        selection.focus();
        control.select2('open');
    });
}
