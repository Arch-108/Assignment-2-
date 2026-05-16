// StockSmart – Client-side validation
// assets/js/validate.js

document.addEventListener('DOMContentLoaded', () => {
    // Generic: highlight empty required fields on submit
    document.querySelectorAll('form[novalidate]').forEach(form => {
        form.addEventListener('submit', e => {
            let valid = true;
            form.querySelectorAll('[required]').forEach(el => {
                el.classList.remove('input-error');
                if (el.value.trim() === '') {
                    el.classList.add('input-error');
                    valid = false;
                }
            });
            if (!valid) {
                e.preventDefault();
                // Show first error
                const first = form.querySelector('.input-error');
                if (first) first.focus();
            }
        });
    });

    // Product form: named field validation with error spans
    const productForm = document.getElementById('productForm');
    if (productForm) {
        const rules = [
            { field: 'name',        msg: 'Product name is required.',          check: v => v.trim() !== '' },
            { field: 'category',    msg: 'Category is required.',              check: v => v.trim() !== '' },
            { field: 'unit_price',  msg: 'Unit price must be greater than 0.', check: v => parseFloat(v) > 0 },
        ];
        productForm.addEventListener('submit', e => {
            let valid = true;
            rules.forEach(r => {
                const el    = document.getElementById(r.field);
                const errEl = document.getElementById(r.field + '-error');
                if (el && !r.check(el.value)) {
                    if (errEl) errEl.textContent = r.msg;
                    el.classList.add('input-error');
                    valid = false;
                } else {
                    if (errEl) errEl.textContent = '';
                    if (el) el.classList.remove('input-error');
                }
            });
            if (!valid) e.preventDefault();
        });
    }
});
