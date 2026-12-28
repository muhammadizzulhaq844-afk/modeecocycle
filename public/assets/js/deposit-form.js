(function () {
    'use strict';

    // Form pengajuan setoran: pilih bank sampah, tambah/hapus item kategori, estimasi poin (tanpa inline script, patuh CSP).
    var form = document.getElementById('submissionForm');
    if (!form) {
        return;
    }

    var bankSelect = document.getElementById('bankSelect');
    var container = document.getElementById('itemsContainer');
    var addButton = document.getElementById('addItemButton');
    var template = document.getElementById('itemRowTemplate');
    var estimateOutput = document.getElementById('depositEstimate');
    var emptyBankHint = document.getElementById('bankEmptyHint');
    var submitButton = document.getElementById('submitSubmission');
    var countOutput = document.getElementById('itemCount');
    var MAX_ITEMS = 10;
    var nextIndex = container ? container.querySelectorAll('.item-row').length : 0;

    function bankCategories() {
        if (!bankSelect || bankSelect.selectedIndex < 0) {
            return [];
        }
        var option = bankSelect.options[bankSelect.selectedIndex];
        if (!option || option.value === '') {
            return [];
        }
        try {
            var parsed = JSON.parse(option.getAttribute('data-categories') || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    }

    function formatNumber(value) {
        try {
            return Math.round(value).toLocaleString('id-ID');
        } catch (error) {
            return String(Math.round(value));
        }
    }

    function findCategory(id) {
        var categories = bankCategories();
        for (var i = 0; i < categories.length; i++) {
            if (String(categories[i].id) === String(id)) {
                return categories[i];
            }
        }
        return null;
    }

    function fillRow(row, categories, keepValue) {
        var select = row.querySelector('.item-category');
        if (!select) {
            return;
        }
        var current = keepValue ? select.value : '';
        select.innerHTML = '';
        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = categories.length > 0 ? '— Pilih kategori —' : '— Tidak ada kategori aktif —';
        select.appendChild(placeholder);

        categories.forEach(function (category) {
            var option = document.createElement('option');
            option.value = String(category.id);
            option.textContent = category.name + ' (' + Number(category.rate).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' poin/' + category.unit + ')';
            if (current !== '' && current === String(category.id)) {
                option.selected = true;
            }
            select.appendChild(option);
        });
        updateRowUnit(row);
    }

    function updateRowUnit(row) {
        var select = row.querySelector('.item-category');
        var hint = row.querySelector('.item-unit');
        if (!select || !hint) {
            return;
        }
        var category = findCategory(select.value);
        hint.textContent = category ? 'Satuan: ' + category.unit + ' (maks. 1000)' : 'Pilih kategori untuk melihat satuan.';
    }

    function updateRowButtons() {
        var rows = container ? container.querySelectorAll('.item-row') : [];
        rows.forEach(function (row) {
            var removeButton = row.querySelector('.remove-item');
            if (removeButton) {
                removeButton.disabled = rows.length <= 1;
            }
        });
        if (addButton) {
            addButton.disabled = rows.length >= MAX_ITEMS;
        }
    }

    function updateEstimate() {
        if (!container) {
            return;
        }
        var total = 0;
        var rows = container.querySelectorAll('.item-row');
        rows.forEach(function (row) {
            var select = row.querySelector('.item-category');
            var weightInput = row.querySelector('.item-weight');
            var category = select ? findCategory(select.value) : null;
            var weight = weightInput ? parseFloat(weightInput.value) : NaN;
            if (category && isFinite(weight) && weight > 0) {
                total += Math.floor(weight * Number(category.rate) + 0.5);
            }
        });
        if (estimateOutput) {
            estimateOutput.textContent = formatNumber(total);
        }
        if (countOutput) {
            countOutput.textContent = rows.length + '/' + MAX_ITEMS;
        }
    }

    function refreshRows() {
        if (!container) {
            return;
        }
        var categories = bankCategories();
        var rows = container.querySelectorAll('.item-row');
        rows.forEach(function (row) {
            fillRow(row, categories, true);
        });
        var bankChosen = !!(bankSelect && bankSelect.value !== '');
        if (emptyBankHint) {
            emptyBankHint.classList.toggle('d-none', !(bankChosen && categories.length === 0));
        }
        if (submitButton) {
            submitButton.disabled = !bankChosen || categories.length === 0;
        }
        updateRowButtons();
        updateEstimate();
    }

    function addRow() {
        if (!template || !container || container.querySelectorAll('.item-row').length >= MAX_ITEMS) {
            return;
        }
        var fragment = template.content.cloneNode(true);
        var row = fragment.querySelector('.item-row');
        if (!row) {
            return;
        }
        var index = nextIndex++;
        var select = row.querySelector('.item-category');
        var input = row.querySelector('.item-weight');
        var selectLabel = row.querySelector('.item-category-label');
        var weightLabel = row.querySelector('.item-weight-label');
        if (select) {
            select.name = 'items[' + index + '][category_id]';
            select.id = 'itemCategory' + index;
        }
        if (input) {
            input.name = 'items[' + index + '][estimated_weight]';
            input.id = 'itemWeight' + index;
        }
        if (selectLabel) {
            selectLabel.setAttribute('for', 'itemCategory' + index);
        }
        if (weightLabel) {
            weightLabel.setAttribute('for', 'itemWeight' + index);
        }
        container.appendChild(fragment);
        var appended = container.lastElementChild;
        if (appended) {
            fillRow(appended, bankCategories(), false);
        }
        updateRowButtons();
        updateEstimate();
    }

    if (bankSelect) {
        bankSelect.addEventListener('change', refreshRows);
    }
    if (addButton) {
        addButton.addEventListener('click', addRow);
    }
    if (container) {
        container.addEventListener('input', function (event) {
            if (event.target.classList.contains('item-weight')) {
                updateEstimate();
            }
        });
        container.addEventListener('change', function (event) {
            if (event.target.classList.contains('item-category')) {
                updateRowUnit(event.target.closest('.item-row'));
                updateEstimate();
            }
        });
        container.addEventListener('click', function (event) {
            var removeButton = event.target.closest('.remove-item');
            if (!removeButton) {
                return;
            }
            var rows = container.querySelectorAll('.item-row');
            if (rows.length <= 1) {
                return;
            }
            var row = removeButton.closest('.item-row');
            if (row) {
                row.remove();
            }
            updateRowButtons();
            updateEstimate();
        });
    }

    refreshRows();
})();
