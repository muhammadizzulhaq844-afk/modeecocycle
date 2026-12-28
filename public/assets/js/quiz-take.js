(function () {
    'use strict';

    var form = document.getElementById('quizAttemptForm');
    if (!form) {
        return;
    }

    var totalQuestions = parseInt(form.getAttribute('data-total-questions') || '0', 10);
    var progressBar = document.getElementById('quizProgressBar');
    var answeredText = document.getElementById('quizAnsweredCount');
    var percentText = document.getElementById('quizAnsweredPercent');

    function updateProgress() {
        var answered = 0;
        var cards = form.querySelectorAll('[data-question-id]');
        cards.forEach(function (card) {
            var qId = card.getAttribute('data-question-id');
            var checked = card.querySelector('input[type="radio"]:checked');
            var chip = document.querySelector('[data-nav-chip="' + qId + '"]');
            if (checked) {
                answered++;
                if (chip) {
                    chip.classList.add('answered');
                }
            } else if (chip) {
                chip.classList.remove('answered');
            }
        });

        var pct = totalQuestions > 0 ? Math.round((answered / totalQuestions) * 100) : 0;
        if (answeredText) {
            answeredText.textContent = answered + ' / ' + totalQuestions;
        }
        if (percentText) {
            percentText.textContent = pct + '%';
        }
        if (progressBar) {
            progressBar.style.width = pct + '%';
            progressBar.setAttribute('aria-valuenow', String(pct));
        }
    }

    form.addEventListener('change', updateProgress);
    updateProgress();

    // Konfirmasi sebelum submit jika masih ada soal yang belum dijawab.
    form.addEventListener('submit', function (event) {
        var answered = form.querySelectorAll('input[type="radio"]:checked').length;
        if (answered === 0) {
            event.preventDefault();
            window.alert('Pilih minimal satu jawaban sebelum mengirim kuis.');
            return;
        }
        if (answered < totalQuestions) {
            var ok = window.confirm('Masih ada ' + (totalQuestions - answered) + ' soal belum dijawab. Tetap kirim jawaban sekarang?');
            if (!ok) {
                event.preventDefault();
            }
        }
    });

    // Timer tampilan (batas waktu tetap diverifikasi di server saat submit).
    var timerEl = document.getElementById('quizTimer');
    if (timerEl) {
        var remaining = parseInt(timerEl.getAttribute('data-remaining-seconds') || '0', 10);
        function renderTimer() {
            var mins = Math.floor(remaining / 60);
            var secs = remaining % 60;
            timerEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
            if (remaining <= 60) {
                timerEl.classList.add('text-bg-danger');
                timerEl.classList.remove('text-bg-light');
            }
        }
        renderTimer();
        var interval = window.setInterval(function () {
            remaining--;
            if (remaining <= 0) {
                window.clearInterval(interval);
                timerEl.textContent = '00:00';
                return;
            }
            renderTimer();
        }, 1000);
    }
})();
