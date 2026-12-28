(function () {
    'use strict';

    var container = document.getElementById('questionOptionsContainer');
    var addBtn = document.getElementById('addOptionBtn');
    if (!container || !addBtn) {
        return;
    }

    var LETTERS = ['A', 'B', 'C', 'D'];

    function syncLetters() {
        var rows = container.querySelectorAll('.option-row');
        rows.forEach(function (row, idx) {
            var label = row.querySelector('.option-letter-label');
            var radio = row.querySelector('input[type="radio"]');
            var input = row.querySelector('input[type="text"]');
            var removeBtn = row.querySelector('.remove-option-btn');
            if (label) {
                label.textContent = LETTERS[idx] || String(idx + 1);
            }
            if (radio) {
                radio.value = String(idx);
            }
            if (input) {
                input.name = 'options[' + idx + ']';
                input.placeholder = 'Teks opsi ' + (LETTERS[idx] || idx + 1);
            }
            if (removeBtn) {
                removeBtn.disabled = rows.length <= 2;
            }
        });
        addBtn.disabled = rows.length >= 4;
    }

    addBtn.addEventListener('click', function () {
        var rows = container.querySelectorAll('.option-row');
        if (rows.length >= 4) {
            return;
        }
        var clone = rows[0].cloneNode(true);
        var radio = clone.querySelector('input[type="radio"]');
        var text = clone.querySelector('input[type="text"]');
        if (radio) {
            radio.checked = false;
        }
        if (text) {
            text.value = '';
        }
        container.appendChild(clone);
        syncLetters();
    });

    container.addEventListener('click', function (event) {
        var btn = event.target.closest('.remove-option-btn');
        if (!btn) {
            return;
        }
        var rows = container.querySelectorAll('.option-row');
        if (rows.length <= 2) {
            return;
        }
        var row = btn.closest('.option-row');
        if (row) {
            row.remove();
            syncLetters();
        }
    });

    syncLetters();
})();
