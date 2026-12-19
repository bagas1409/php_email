/**
 * public/assets/js/app.js
 * Logika frontend: generate prefix acak, copy alamat email, auto-refresh inbox, dan modal baca email.
 */

document.addEventListener('DOMContentLoaded', () => {
    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    };

    // 0. Toggle menu mobile di header
    const btnMobileMenu = document.getElementById('btnMobileMenu');
    const mobileMenu = document.getElementById('mobileMenu');
    if (btnMobileMenu && mobileMenu) {
        btnMobileMenu.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });
    }

    // 1. Generate prefix acak di halaman Menu Email (emails.php)
    const btnRandomPrefix = document.getElementById('btnRandomPrefix');
    const prefixInput = document.getElementById('prefixInput');
    if (btnRandomPrefix && prefixInput) {
        btnRandomPrefix.addEventListener('click', () => {
            const chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
            let result = '';
            for (let i = 0; i < 10; i++) {
                result += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            prefixInput.value = result;
        });
    }

    // 2. Tombol Copy alamat email
    document.querySelectorAll('.copy-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-copy') || '';
            if (!text) return;

            try {
                await navigator.clipboard.writeText(text);
                const original = btn.textContent;
                btn.textContent = 'Tersalin!';
                setTimeout(() => {
                    btn.textContent = original;
                }, 1500);
            } catch {
                alert('Gagal menyalin: ' + text);
            }
        });
    });

    // 3. Logika Inbox (inbox.php)
    const inboxContainer = document.getElementById('inboxContainer');
    if (!inboxContainer) return;

    const csrfToken = inboxContainer.getAttribute('data-csrf') || '';
    const initialOpenId = Number(inboxContainer.getAttribute('data-open-id') || '0');
    const mailboxFilter = document.getElementById('mailboxFilter');
    const btnRefresh = document.getElementById('btnRefreshInbox');
    const tableBody = document.getElementById('inboxTableBody');
    const mobileList = document.getElementById('inboxMobileList');

    const modal = document.getElementById('messageModal');
    const modalSubject = document.getElementById('modalSubject');
    const modalFrom = document.getElementById('modalFrom');
    const modalTo = document.getElementById('modalTo');
    const modalDate = document.getElementById('modalDate');
    const modalHtmlWrapper = document.getElementById('modalHtmlWrapper');
    const modalIframe = document.getElementById('modalIframe');
    const modalTextBody = document.getElementById('modalTextBody');
    const btnCloseModal = document.getElementById('btnCloseModal');

    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modalIframe.srcdoc = '';
    };

    if (btnCloseModal && modal) {
        btnCloseModal.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
    }

    const renderRows = (messages) => {
        if (!messages || messages.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="6" class="py-10 text-center text-sm text-[#202734]/65">
                        Belum ada email masuk untuk pilihan ini.
                    </td>
                </tr>
            `;
            if (mobileList) {
                mobileList.innerHTML = `
                    <div class="py-10 px-4 text-center text-sm text-[#202734]/65">
                        Belum ada email masuk untuk pilihan ini.
                    </div>
                `;
            }
            return;
        }

        tableBody.innerHTML = messages.map((msg) => {
            const statusBadge = msg.is_read
                ? '<span class="inline-block px-2 py-0.5 text-xs font-medium rounded-full bg-slate-200 text-slate-600">Dibaca</span>'
                : '<span class="inline-block px-2 py-0.5 text-xs font-semibold rounded-full bg-[#EC5F0A]/15 text-[#EC5F0A]">Baru</span>';

            const sender = msg.from_name
                ? `${escapeHtml(msg.from_name)} <span class="text-xs text-[#202734]/60">&lt;${escapeHtml(msg.from_address)}&gt;</span>`
                : escapeHtml(msg.from_address);

            const rowWeight = msg.is_read ? '' : 'bg-[#EFECD7]/35 font-semibold';

            return `
                <tr class="hover:bg-slate-50 transition ${rowWeight}">
                    <td class="py-3 px-4">${statusBadge}</td>
                    <td class="py-3 px-4 text-[#202734]">${sender}</td>
                    <td class="py-3 px-4 text-[#202734]/80">${escapeHtml(msg.to_address)}</td>
                    <td class="py-3 px-4">
                        <button type="button" data-open-msg="${msg.id}" class="text-left text-[#202734] hover:text-[#EC5F0A] hover:underline cursor-pointer">
                            ${escapeHtml(msg.subject)}
                        </button>
                    </td>
                    <td class="py-3 px-4 text-xs text-[#202734]/65 whitespace-nowrap">${escapeHtml(msg.received_at)}</td>
                    <td class="py-3 px-4 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-2">
                            <button type="button" data-open-msg="${msg.id}" class="px-3 py-1 rounded-lg bg-[#25343F] hover:bg-[#EC5F0A] text-[#F3F4F4] text-xs font-semibold transition cursor-pointer">
                                Baca
                            </button>
                            <button type="button" data-del-msg="${msg.id}" class="px-3 py-1 rounded-lg border border-red-300 text-red-600 hover:bg-red-600 hover:text-white text-xs font-semibold transition cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        if (mobileList) {
            mobileList.innerHTML = messages.map((msg) => {
                const statusBadge = msg.is_read
                    ? '<span class="inline-block px-2 py-0.5 text-xs font-medium rounded-full bg-slate-200 text-slate-600">Dibaca</span>'
                    : '<span class="inline-block px-2 py-0.5 text-xs font-semibold rounded-full bg-[#EC5F0A]/15 text-[#EC5F0A]">Baru</span>';

                const cardBg = msg.is_read ? '' : 'bg-[#EFECD7]/35';
                const senderText = msg.from_name ? `${msg.from_name} (${msg.from_address})` : msg.from_address;

                return `
                    <div class="p-4 space-y-2.5 ${cardBg}">
                        <div class="flex items-center justify-between gap-2">
                            ${statusBadge}
                            <span class="text-xs text-[#202734]/65">${escapeHtml(msg.received_at)}</span>
                        </div>
                        <div>
                            <button type="button" data-open-msg="${msg.id}" class="text-left text-sm font-semibold text-[#202734] hover:text-[#EC5F0A] break-words cursor-pointer">
                                ${escapeHtml(msg.subject)}
                            </button>
                            <p class="text-xs text-[#202734]/80 mt-0.5 break-all">Dari: ${escapeHtml(senderText)}</p>
                            <p class="text-xs text-[#202734]/65 break-all">Ke: ${escapeHtml(msg.to_address)}</p>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <button type="button" data-open-msg="${msg.id}" class="flex-1 px-3 py-2 rounded-lg bg-[#25343F] hover:bg-[#EC5F0A] text-[#F3F4F4] text-xs font-semibold transition cursor-pointer">
                                Baca
                            </button>
                            <button type="button" data-del-msg="${msg.id}" class="px-3 py-2 rounded-lg border border-red-300 text-red-600 hover:bg-red-600 hover:text-white text-xs font-semibold transition cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }
    };

    const loadMessages = async () => {
        const mailboxId = mailboxFilter ? mailboxFilter.value : '0';
        try {
            const res = await fetch(`./api/get_messages.php?mailbox_id=${encodeURIComponent(mailboxId)}`);
            const data = await res.json();
            if (data.ok) {
                renderRows(data.messages);
            }
        } catch {
            // Abaikan error jaringan sementara saat auto-refresh
        }
    };

    const openMessage = async (id) => {
        try {
            const res = await fetch(`./api/read_message.php?id=${encodeURIComponent(id)}`);
            const data = await res.json();
            if (!data.ok || !data.message) {
                alert(data.error || 'Gagal membuka email.');
                return;
            }

            const m = data.message;
            modalSubject.textContent = m.subject || '(Tanpa Subjek)';
            modalFrom.textContent = m.from_name ? `${m.from_name} <${m.from_address}>` : m.from_address;
            modalTo.textContent = m.to_address;
            modalDate.textContent = m.received_at;

            if (m.body_html && m.body_html.trim() !== '') {
                modalHtmlWrapper.classList.remove('hidden');
                modalTextBody.classList.add('hidden');
                modalIframe.srcdoc = m.body_html;
            } else {
                modalHtmlWrapper.classList.add('hidden');
                modalTextBody.classList.remove('hidden');
                modalTextBody.textContent = m.body_text || '(Isi email kosong)';
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            loadMessages();
        } catch {
            alert('Terjadi kesalahan saat memuat email.');
        }
    };

    const deleteMessage = async (id) => {
        if (!confirm('Hapus pesan email ini?')) return;

        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', String(id));
        formData.append('csrf_token', csrfToken);

        try {
            const res = await fetch('./api/read_message.php', {
                method: 'POST',
                body: formData,
            });
            const data = await res.json();
            if (data.ok) {
                loadMessages();
            } else {
                alert(data.error || 'Gagal menghapus pesan.');
            }
        } catch {
            alert('Terjadi kesalahan saat menghapus pesan.');
        }
    };

    inboxContainer.addEventListener('click', (e) => {
        const openBtn = e.target.closest('[data-open-msg]');
        if (openBtn) {
            openMessage(openBtn.getAttribute('data-open-msg'));
            return;
        }

        const delBtn = e.target.closest('[data-del-msg]');
        if (delBtn) {
            deleteMessage(delBtn.getAttribute('data-del-msg'));
        }
    });

    if (mailboxFilter) {
        mailboxFilter.addEventListener('change', loadMessages);
    }

    if (btnRefresh) {
        btnRefresh.addEventListener('click', loadMessages);
    }

    loadMessages();
    if (initialOpenId > 0) {
        openMessage(initialOpenId);
    }

    setInterval(() => {
        if (!document.hidden) {
            loadMessages();
        }
    }, 12000);
});
