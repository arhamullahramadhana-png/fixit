/* FIXIT - validasi pencarian kabupaten/kota berbasis datalist */
(function () {
    'use strict';

    var inputs = document.querySelectorAll('[data-kota-input]');
    if (!inputs.length) {
        return;
    }

    function daftarUntuk(input) {
        var id = input.getAttribute('list');
        return id ? document.getElementById(id) : null;
    }

    function nilaiValid(input, daftar) {
        var nilai = input.value.trim();
        if (nilai === '') {
            return false;
        }

        return Array.prototype.some.call(daftar.options, function (opsi) {
            return opsi.value === nilai;
        });
    }

    function aturStatus(input, valid, sudahDiisi) {
        var hintId = input.getAttribute('data-kota-hint');
        var hint = hintId ? document.getElementById(hintId) : null;
        if (hint && !hint.dataset.defaultText) {
            hint.dataset.defaultText = hint.textContent;
        }

        input.classList.toggle('is-invalid', sudahDiisi && !valid);
        input.setAttribute('aria-invalid', sudahDiisi && !valid ? 'true' : 'false');

        if (hint) {
            hint.classList.toggle('is-invalid', sudahDiisi && !valid);
            hint.textContent = sudahDiisi && !valid
                ? 'Pilih nama kabupaten/kota dari saran daftar.'
                : (hint.dataset.defaultText || hint.textContent);
        }
    }

    inputs.forEach(function (input) {
        var daftar = daftarUntuk(input);
        if (!daftar) {
            return;
        }

        function validasi() {
            aturStatus(input, nilaiValid(input, daftar), input.value.trim() !== '');
        }

        input.addEventListener('input', function () {
            if (nilaiValid(input, daftar)) {
                aturStatus(input, true, true);
            } else {
                aturStatus(input, false, false);
            }
        });
        input.addEventListener('change', validasi);
        input.addEventListener('blur', validasi);
        if (input.value.trim() !== '') {
            validasi();
        }

        var form = input.closest('form');
        if (form) {
            form.addEventListener('submit', function (event) {
                if (!nilaiValid(input, daftar)) {
                    event.preventDefault();
                    aturStatus(input, false, true);
                    input.focus();
                }
            });
        }
    });
})();
