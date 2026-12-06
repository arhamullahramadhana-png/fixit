/* FIXIT - chat konsultasi dengan polling */
(function () {
    'use strict';

    var thread = document.querySelector('[data-chat-thread]');
    if (!thread) {
        return;
    }

    var form = document.querySelector('[data-chat-form]');
    var api = thread.getAttribute('data-api');
    var offerId = thread.getAttribute('data-offer-id');
    var csrf = thread.getAttribute('data-csrf');
    var status = thread.getAttribute('data-status') || 'diterima';
    var errorEl = document.querySelector('[data-chat-error]');
    var polling = null;

    function nearBottom() {
        return (thread.scrollHeight - thread.scrollTop - thread.clientHeight) < 90;
    }

    function scrollBottom() {
        thread.scrollTop = thread.scrollHeight;
    }

    function clearEmpty() {
        var empty = thread.querySelector('[data-chat-empty]');
        if (empty) {
            empty.remove();
        }
    }

    function showError(message) {
        if (errorEl) {
            errorEl.textContent = message || '';
        }
    }

    function buildBubble(message) {
        var row = document.createElement('div');
        row.className = 'chat-bubble-row' + (message.mine ? ' is-mine' : '');
        row.setAttribute('data-message-id', String(message.id));

        var bubble = document.createElement('div');
        bubble.className = 'chat-bubble';

        var text = document.createElement('div');
        text.className = 'chat-bubble-text';
        text.textContent = message.isi;

        var time = document.createElement('span');
        time.className = 'chat-bubble-time';
        time.textContent = message.jam;

        bubble.appendChild(text);
        bubble.appendChild(time);
        row.appendChild(bubble);
        return row;
    }

    function appendMessages(messages) {
        if (!Array.isArray(messages) || !messages.length) {
            return false;
        }

        var stick = nearBottom();
        var lastId = parseInt(thread.getAttribute('data-after-id'), 10) || 0;

        messages.forEach(function (message) {
            if (!message || !message.id) {
                return;
            }
            if (thread.querySelector('[data-message-id="' + message.id + '"]')) {
                return;
            }
            clearEmpty();
            thread.appendChild(buildBubble(message));
            lastId = Math.max(lastId, parseInt(message.id, 10) || 0);
        });

        thread.setAttribute('data-after-id', String(lastId));
        if (stick) {
            scrollBottom();
        }
        return true;
    }

    function handleStatus(baru) {
        if (baru && baru !== status) {
            window.location.reload();
        }
    }

    function poll() {
        if (document.visibilityState === 'hidden') {
            return;
        }

        var afterId = thread.getAttribute('data-after-id') || '0';
        var url = api + '?offer_id=' + encodeURIComponent(offerId) + '&after_id=' + encodeURIComponent(afterId);

        fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) {
                return response.json().catch(function () { return null; });
            })
            .then(function (payload) {
                if (!payload || !payload.ok) {
                    return;
                }
                handleStatus(payload.data.status);
                appendMessages(payload.data.messages);
            })
            .catch(function () {
                // Abaikan gangguan jaringan sementara; polling akan mencoba lagi.
            });
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var textarea = form.querySelector('textarea[name="isi"]');
            var button = form.querySelector('button[type="submit"]');
            if (!textarea) {
                return;
            }

            var isi = textarea.value.trim();
            if (isi === '') {
                showError('Pesan tidak boleh kosong.');
                textarea.focus();
                return;
            }

            showError('');
            if (button) {
                button.disabled = true;
            }

            fetch(api, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrf
                },
                body: JSON.stringify({ offer_id: offerId, isi: isi })
            })
                .then(function (response) {
                    return response.json().catch(function () { return null; });
                })
                .then(function (payload) {
                    if (!payload || !payload.ok) {
                        showError((payload && payload.error) || 'Pesan gagal dikirim.');
                        return;
                    }

                    if (payload.data && payload.data.message) {
                        appendMessages([payload.data.message]);
                        scrollBottom();
                    }
                    textarea.value = '';
                    textarea.focus();
                    handleStatus(payload.data ? payload.data.status : status);
                })
                .catch(function () {
                    showError('Koneksi terputus. Pesan belum terkirim.');
                })
                .finally(function () {
                    if (button) {
                        button.disabled = false;
                    }
                });
        });
    }

    scrollBottom();
    polling = window.setInterval(poll, 4000);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            poll();
        }
    });

    window.addEventListener('beforeunload', function () {
        if (polling) {
            window.clearInterval(polling);
        }
    });
})();
