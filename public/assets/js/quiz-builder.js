(function () {
    'use strict';

    var countInput = document.getElementById('question_count');
    var container = document.getElementById('quizQuestionsContainer');
    var generateBtn = document.getElementById('generateQuestionsBtn');
    if (!countInput || !container) {
        return;
    }

    var optionLetters = ['A', 'B', 'C', 'D'];
    var state = {};

    function saveCurrentState() {
        var cards = container.querySelectorAll('[data-q-index]');
        for (var i = 0; i < cards.length; i++) {
            var idx = cards[i].getAttribute('data-q-index');
            var textEl = cards[i].querySelector('textarea[name="questions[' + idx + '][text]"]');
            var correctEl = cards[i].querySelector('input[name="questions[' + idx + '][correct]"]:checked');
            var opts = [];
            for (var o = 0; o < 4; o++) {
                var optEl = cards[i].querySelector('input[name="questions[' + idx + '][options][' + o + ']"]');
                opts.push(optEl ? optEl.value : '');
            }
            state[idx] = {
                text: textEl ? textEl.value : '',
                options: opts,
                correct: correctEl ? correctEl.value : '0'
            };
        }
    }

    function createQuestionCard(num) {
        var idx = String(num);
        var saved = state[idx] || { text: '', options: ['', '', '', ''], correct: '0' };

        var card = document.createElement('div');
        card.className = 'card border rounded-3 shadow-sm mb-3';
        card.setAttribute('data-q-index', idx);

        var body = document.createElement('div');
        body.className = 'card-body p-3 p-md-4';

        var header = document.createElement('div');
        header.className = 'd-flex align-items-center justify-content-between mb-3';
        var badge = document.createElement('span');
        badge.className = 'badge text-bg-success px-3 py-2';
        badge.textContent = 'Soal No. ' + idx;
        var hint = document.createElement('span');
        hint.className = 'small text-muted';
        hint.textContent = 'Pilih 1 jawaban benar';
        header.appendChild(badge);
        header.appendChild(hint);
        body.appendChild(header);

        var qGroup = document.createElement('div');
        qGroup.className = 'mb-3';
        var qLabel = document.createElement('label');
        qLabel.className = 'form-label fw-semibold';
        qLabel.setAttribute('for', 'q_text_' + idx);
        qLabel.textContent = 'Pertanyaan No. ' + idx + ' ';
        var req = document.createElement('span');
        req.className = 'text-danger';
        req.textContent = '*';
        qLabel.appendChild(req);

        var qTextarea = document.createElement('textarea');
        qTextarea.className = 'form-control';
        qTextarea.id = 'q_text_' + idx;
        qTextarea.name = 'questions[' + idx + '][text]';
        qTextarea.rows = 2;
        qTextarea.required = true;
        qTextarea.placeholder = 'Tulis pertanyaan untuk nomor ' + idx + '...';
        qTextarea.value = saved.text;

        qGroup.appendChild(qLabel);
        qGroup.appendChild(qTextarea);
        body.appendChild(qGroup);

        var optsLabel = document.createElement('div');
        optsLabel.className = 'form-label fw-semibold mb-2';
        optsLabel.textContent = 'Pilihan Jawaban & Kunci Jawaban Benar';
        body.appendChild(optsLabel);

        var grid = document.createElement('div');
        grid.className = 'row g-2';

        for (var o = 0; o < 4; o++) {
            var col = document.createElement('div');
            col.className = 'col-md-6';

            var group = document.createElement('div');
            group.className = 'input-group';

            var radioWrap = document.createElement('div');
            radioWrap.className = 'input-group-text bg-white';
            radioWrap.title = 'Tandai ' + optionLetters[o] + ' sebagai jawaban benar';

            var radio = document.createElement('input');
            radio.className = 'form-check-input mt-0';
            radio.type = 'radio';
            radio.name = 'questions[' + idx + '][correct]';
            radio.value = String(o);
            radio.id = 'q_correct_' + idx + '_' + o;
            radio.checked = saved.correct === String(o);
            radio.setAttribute('aria-label', 'Jawaban benar pilihan ' + optionLetters[o]);
            radioWrap.appendChild(radio);

            var letter = document.createElement('span');
            letter.className = 'input-group-text fw-semibold';
            letter.textContent = optionLetters[o];

            var optInput = document.createElement('input');
            optInput.type = 'text';
            optInput.className = 'form-control';
            optInput.name = 'questions[' + idx + '][options][' + o + ']';
            optInput.placeholder = 'Pilihan ' + optionLetters[o] + (o < 2 ? ' (wajib)' : ' (opsional)');
            optInput.required = o < 2;
            optInput.value = saved.options[o] || '';

            group.appendChild(radioWrap);
            group.appendChild(letter);
            group.appendChild(optInput);
            col.appendChild(group);
            grid.appendChild(col);
        }

        body.appendChild(grid);
        card.appendChild(body);
        return card;
    }

    function renderQuestions() {
        var count = parseInt(countInput.value, 10);
        if (isNaN(count) || count < 1) {
            count = 1;
        } else if (count > 30) {
            count = 30;
        }
        countInput.value = String(count);

        saveCurrentState();
        container.innerHTML = '';
        for (var i = 1; i <= count; i++) {
            container.appendChild(createQuestionCard(i));
        }
    }

    countInput.addEventListener('change', renderQuestions);
    if (generateBtn) {
        generateBtn.addEventListener('click', renderQuestions);
    }

    renderQuestions();
})();
