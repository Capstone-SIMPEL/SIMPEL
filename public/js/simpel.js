/**
 * SIMPEL — Interaksi UI ringan (tanpa bundler / npm run dev)
 */
document.addEventListener('DOMContentLoaded', () => {
    initMobileNav();
    initCustomSelects();
    initPasswordToggles();
    initPasswordRules();
    initDigitsOnlyInputs();
    initOtpVerification();
    initAdminWorkspace();
    initToasts();
});

function initMobileNav() {
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.getElementById('main-nav');

    if (!toggle || !nav) {
        return;
    }

    const setMenuState = (open) => {
        nav.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
    };

    toggle.addEventListener('click', () => {
        const isOpen = toggle.getAttribute('aria-expanded') === 'true';
        setMenuState(!isOpen);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && nav.classList.contains('is-open')) {
            setMenuState(false);
            toggle.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 900 && nav.classList.contains('is-open')) {
            setMenuState(false);
        }
    });
}

function initCustomSelects() {
    const containers = Array.from(document.querySelectorAll('[data-custom-select]'));

    if (!containers.length) {
        return;
    }

    const instances = [];

    const closeAll = (exceptInstance = null) => {
        instances.forEach((inst) => {
            if (inst !== exceptInstance) {
                inst.close(false);
            }
        });
    };

    const chevronSvg = `
        <svg class="custom-select-chevron" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M5.5 7.75L10 12.25L14.5 7.75" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    `;

    const checkSvg = `
        <svg class="custom-select-check" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M4.5 10.5L8.25 14.25L15.5 6.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    `;

    containers.forEach((container, index) => {
        const select = container.querySelector('select');
        if (!select) {
            return;
        }

        const menuId = `custom-select-menu-${index}`;
        const ariaLabel = select.getAttribute('aria-label') || 'Pilih opsi';

        // Trigger button
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'custom-select-trigger';
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', menuId);
        trigger.setAttribute('aria-label', ariaLabel);

        const labelSpan = document.createElement('span');
        labelSpan.className = 'custom-select-label';
        trigger.appendChild(labelSpan);
        trigger.insertAdjacentHTML('beforeend', chevronSvg);

        // Dropdown menu
        const menu = document.createElement('ul');
        menu.id = menuId;
        menu.className = 'custom-select-menu';
        menu.setAttribute('role', 'listbox');
        menu.setAttribute('aria-label', ariaLabel);

        let optionElements = [];

        const buildOptions = () => {
            menu.innerHTML = '';
            optionElements = Array.from(select.options).map((option, optIdx) => {
                const li = document.createElement('li');
                li.className = 'custom-select-option';
                li.setAttribute('role', 'option');
                li.dataset.value = option.value;
                li.dataset.index = String(optIdx);

                const textSpan = document.createElement('span');
                textSpan.textContent = option.textContent.trim();
                li.appendChild(textSpan);
                li.insertAdjacentHTML('beforeend', checkSvg);

                li.addEventListener('click', () => selectByIndex(optIdx));
                li.addEventListener('mouseenter', () => setFocused(optIdx));

                menu.appendChild(li);
                return li;
            });
        };

        container.classList.add('is-enhanced');
        container.appendChild(trigger);
        container.appendChild(menu);

        let focusedIndex = Math.max(0, select.selectedIndex);

        const syncUI = () => {
            const selectedOption = select.options[select.selectedIndex];
            labelSpan.textContent = selectedOption ? selectedOption.textContent.trim() : '';
            container.classList.toggle('has-value', select.value !== '');

            optionElements.forEach((li, idx) => {
                const isSelected = idx === select.selectedIndex;
                li.classList.toggle('is-selected', isSelected);
                li.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            });
        };

        const setFocused = (nextIdx) => {
            const total = optionElements.length;
            if (!total) {
                return;
            }
            focusedIndex = ((nextIdx % total) + total) % total;
            optionElements.forEach((li, idx) => {
                li.classList.toggle('is-focused', idx === focusedIndex);
            });
            optionElements[focusedIndex].scrollIntoView({ block: 'nearest' });
        };

        const open = () => {
            closeAll(instance);
            container.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            setFocused(Math.max(0, select.selectedIndex));
        };

        const close = (returnFocus = false) => {
            if (!container.classList.contains('is-open')) {
                return;
            }
            container.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            optionElements.forEach((li) => li.classList.remove('is-focused'));
            if (returnFocus) {
                trigger.focus();
            }
        };

        const selectByIndex = (idx) => {
            if (idx < 0 || idx >= select.options.length) {
                return;
            }
            const changed = select.selectedIndex !== idx;
            select.selectedIndex = idx;
            syncUI();
            close(true);

            if (changed) {
                select.dispatchEvent(new Event('change', { bubbles: true }));
                if (select.hasAttribute('data-auto-submit') && select.form) {
                    select.form.submit();
                }
            }
        };

        trigger.addEventListener('click', () => {
            if (container.classList.contains('is-open')) {
                close(false);
            } else {
                open();
            }
        });

        trigger.addEventListener('keydown', (event) => {
            const isOpen = container.classList.contains('is-open');

            switch (event.key) {
                case 'ArrowDown':
                    event.preventDefault();
                    if (!isOpen) {
                        open();
                    } else {
                        setFocused(focusedIndex + 1);
                    }
                    break;
                case 'ArrowUp':
                    event.preventDefault();
                    if (!isOpen) {
                        open();
                    } else {
                        setFocused(focusedIndex - 1);
                    }
                    break;
                case 'Home':
                    if (isOpen) {
                        event.preventDefault();
                        setFocused(0);
                    }
                    break;
                case 'End':
                    if (isOpen) {
                        event.preventDefault();
                        setFocused(optionElements.length - 1);
                    }
                    break;
                case 'Enter':
                case ' ':
                    event.preventDefault();
                    if (!isOpen) {
                        open();
                    } else {
                        selectByIndex(focusedIndex);
                    }
                    break;
                case 'Escape':
                    if (isOpen) {
                        event.preventDefault();
                        close(true);
                    }
                    break;
                case 'Tab':
                    close(false);
                    break;
            }
        });

        buildOptions();
        select.tabIndex = -1;
        select.addEventListener('customselect:refresh', () => {
            buildOptions();
            syncUI();
        });

        if (select.id) {
            const labelSelector = `label[for="${select.id.replace(/["\\]/g, '\\$&')}"]`;
            const associatedLabel = document.querySelector(labelSelector);
            if (associatedLabel) {
                associatedLabel.addEventListener('click', (event) => {
                    event.preventDefault();
                });
            }
        }

        const instance = { container, close };
        instances.push(instance);
        syncUI();
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-custom-select]')) {
            closeAll();
        }
    });
}

function initPasswordToggles() {
    const toggles = document.querySelectorAll('[data-password-toggle]');

    toggles.forEach((button) => {
        const targetId = button.getAttribute('data-password-toggle');
        const input = targetId ? document.getElementById(targetId) : null;

        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            button.setAttribute(
                'aria-label',
                isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
            );
        });
    });
}

function initPasswordRules() {
    const ruleLists = document.querySelectorAll('[data-password-rules]');

    ruleLists.forEach((list) => {
        const inputId = list.getAttribute('data-password-rules');
        const input = inputId ? document.getElementById(inputId) : null;
        if (!input) {
            return;
        }

        const checks = {
            length: (val) => val.length >= 8,
            upper: (val) => /[A-Z]/.test(val),
            lower: (val) => /[a-z]/.test(val),
            number: (val) => /[0-9]/.test(val),
            special: (val) => /[^A-Za-z0-9]/.test(val),
        };

        const update = () => {
            const value = input.value;
            const hasTyped = value.length > 0;

            list.querySelectorAll('[data-rule]').forEach((item) => {
                const key = item.getAttribute('data-rule');
                const icon = item.querySelector('.rule-icon');
                const met = key && checks[key] ? checks[key](value) : false;

                item.classList.toggle('is-met', hasTyped && met);
                item.classList.toggle('is-unmet', hasTyped && !met);

                if (icon) {
                    icon.textContent = hasTyped ? (met ? '✓' : '✕') : '•';
                }
            });
        };

        input.addEventListener('input', update);
        update();
    });

    document.querySelectorAll('[data-password-match]').forEach((hint) => {
        const pair = (hint.getAttribute('data-password-match') || '').split(':');
        const passInput = pair[0] ? document.getElementById(pair[0]) : null;
        const confirmInput = pair[1] ? document.getElementById(pair[1]) : null;

        if (!passInput || !confirmInput) {
            return;
        }

        const updateMatch = () => {
            const pass = passInput.value;
            const confirm = confirmInput.value;

            hint.classList.remove('is-match', 'is-mismatch');

            if (!confirm) {
                hint.textContent = 'Harus sama dengan kata sandi.';
                return;
            }

            if (pass === confirm) {
                hint.classList.add('is-match');
                hint.textContent = '✓ Konfirmasi kata sandi cocok.';
            } else {
                hint.classList.add('is-mismatch');
                hint.textContent = 'Konfirmasi kata sandi belum sama.';
            }
        };

        passInput.addEventListener('input', updateMatch);
        confirmInput.addEventListener('input', updateMatch);
    });
}

function initDigitsOnlyInputs() {
    document.querySelectorAll('[data-digits-only]').forEach((input) => {
        input.addEventListener('input', () => {
            const cleaned = input.value.replace(/\D+/g, '');
            if (input.value !== cleaned) {
                input.value = cleaned;
            }
        });
    });
}

function initOtpVerification() {
    const box = document.querySelector('[data-otp-box]');
    if (!box) {
        return;
    }

    const otpInput = document.getElementById('otp_code');
    const feedback = box.querySelector('[data-otp-feedback]');
    const timerPill = box.querySelector('[data-otp-timer-pill]');
    const resendBtn = box.querySelector('[data-resend-btn]');
    const attemptsPill = box.querySelector('[data-attempts-pill]');
    const checkUrl = box.getAttribute('data-check-url');
    const maxAttempts = Number(box.getAttribute('data-max-attempts') || 3);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let emailVerified = box.getAttribute('data-email-verified') === 'true';
    let otpRemaining = Math.max(0, Number(box.getAttribute('data-otp-remaining') || 0));
    let resendRemaining = Math.max(0, Number(box.getAttribute('data-resend-remaining') || 0));
    let isChecking = false;
    let lastCheckedValue = '';
    let timerId = null;

    const formatTimer = (totalSeconds) => {
        const mins = String(Math.floor(totalSeconds / 60)).padStart(2, '0');
        const secs = String(totalSeconds % 60).padStart(2, '0');
        return `${mins}:${secs}`;
    };

    const renderTimerState = () => {
        if (emailVerified) {
            if (timerPill) {
                timerPill.classList.remove('is-expired');
                timerPill.classList.add('is-verified');
                timerPill.innerHTML = '<span>&#10003; Email terverifikasi</span>';
            }
            if (resendBtn) {
                resendBtn.disabled = true;
                resendBtn.textContent = 'Email sudah terverifikasi';
            }
            return;
        }

        if (timerPill) {
            if (otpRemaining > 0) {
                timerPill.classList.remove('is-expired', 'is-verified');
                timerPill.innerHTML = `<span>Berlaku:</span> <strong>${formatTimer(otpRemaining)}</strong>`;
            } else {
                timerPill.classList.remove('is-verified');
                timerPill.classList.add('is-expired');
                timerPill.innerHTML = '<span>Kode OTP kedaluwarsa</span>';
            }
        }

        if (resendBtn) {
            if (resendRemaining > 0) {
                resendBtn.disabled = true;
                resendBtn.textContent = `Kirim ulang OTP (${resendRemaining} dtk)`;
            } else {
                resendBtn.disabled = false;
                resendBtn.textContent = 'Kirim ulang kode OTP';
            }
        }
    };

    const setFeedback = (state, message) => {
        if (!feedback) {
            return;
        }
        feedback.classList.remove('is-checking', 'is-success', 'is-error');
        if (state) {
            feedback.classList.add(`is-${state}`);
        }
        feedback.textContent = message;
    };

    const startCountdown = () => {
        renderTimerState();

        if (emailVerified || (otpRemaining <= 0 && resendRemaining <= 0)) {
            return;
        }

        timerId = window.setInterval(() => {
            if (emailVerified) {
                window.clearInterval(timerId);
                return;
            }

            if (otpRemaining > 0) {
                otpRemaining -= 1;
            }

            if (resendRemaining > 0) {
                resendRemaining -= 1;
            }

            renderTimerState();

            if (otpRemaining <= 0 && resendRemaining <= 0) {
                window.clearInterval(timerId);
            }
        }, 1000);
    };

    const verifyOtpCode = async (code) => {
        if (!checkUrl || isChecking || emailVerified || code.length !== 6) {
            return;
        }

        isChecking = true;
        lastCheckedValue = code;
        otpInput?.classList.remove('is-invalid', 'is-valid');
        setFeedback('checking', 'Memeriksa kode OTP...');

        try {
            const response = await fetch(checkUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ otp_code: code }),
            });

            const data = await response.json();

            if (data.valid && data.verified) {
                emailVerified = true;
                if (timerId) {
                    window.clearInterval(timerId);
                }
                if (otpInput) {
                    otpInput.readOnly = true;
                    otpInput.classList.remove('is-invalid');
                    otpInput.classList.add('is-valid');
                }
                renderTimerState();
                setFeedback('success', `✓ ${data.message}`);
                return;
            }

            if (typeof data.remaining_attempts === 'number' && attemptsPill) {
                attemptsPill.textContent = `Sisa percobaan: ${data.remaining_attempts}/${maxAttempts}`;
                attemptsPill.classList.toggle('is-low', data.remaining_attempts <= 1);
            }

            if (otpInput) {
                otpInput.classList.remove('is-valid');
                otpInput.classList.add('is-invalid');
            }

            setFeedback('error', data.message || 'Kode OTP salah.');

            if (data.expired) {
                otpRemaining = 0;
                resendRemaining = 0;
                renderTimerState();
            }

            if (data.exhausted && data.redirect) {
                window.setTimeout(() => {
                    window.location.href = data.redirect;
                }, 900);
            }
        } catch {
            setFeedback('error', 'Gagal memeriksa kode OTP. Silakan coba lagi atau klik tombol Buat Akun Vendor.');
        } finally {
            isChecking = false;
        }
    };

    if (otpInput && !emailVerified) {
        otpInput.addEventListener('input', () => {
            const cleaned = otpInput.value.replace(/\D/g, '').slice(0, 6);
            if (otpInput.value !== cleaned) {
                otpInput.value = cleaned;
            }

            if (cleaned.length < 6) {
                lastCheckedValue = '';
                otpInput.classList.remove('is-invalid', 'is-valid');
                setFeedback(null, '');
                return;
            }

            if (cleaned.length === 6 && cleaned !== lastCheckedValue) {
                verifyOtpCode(cleaned);
            }
        });
    }

    startCountdown();
}

function initAdminWorkspace() {
    const sidebar = document.getElementById('admin-sidebar');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');

    const setSidebarOpen = (open) => {
        if (!sidebar || !sidebarToggle) {
            return;
        }
        sidebar.classList.toggle('is-open', open);
        backdrop?.classList.toggle('is-open', open);
        sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            const isOpen = sidebar.classList.contains('is-open');
            setSidebarOpen(!isOpen);
        });

        backdrop?.addEventListener('click', () => setSidebarOpen(false));

        window.addEventListener('resize', () => {
            if (window.innerWidth > 1024 && sidebar.classList.contains('is-open')) {
                setSidebarOpen(false);
            }
        });
    }

    // Modal handlers (+ Tambah pengguna)
    const openTriggers = document.querySelectorAll('[data-modal-open]');
    const modals = document.querySelectorAll('[data-modal]');

    const closeModal = (modal) => {
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    };

    openTriggers.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-modal-open');
            const modal = targetId ? document.getElementById(targetId) : null;
            if (!modal) {
                return;
            }
            modal.classList.add('is-open');
            document.body.style.overflow = 'hidden';
            modal.querySelector('input:not([type="hidden"])')?.focus();
        });
    });

    modals.forEach((modal) => {
        modal.querySelectorAll('[data-modal-close]').forEach((closeBtn) => {
            closeBtn.addEventListener('click', () => closeModal(modal));
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    // Document preview modal (Data vendor -> Legalitas tersimpan)
    const docModal = document.getElementById('doc-preview-modal');
    if (docModal) {
        document.querySelectorAll('[data-doc-preview]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const setText = (selector, attr) => {
                    const el = docModal.querySelector(selector);
                    if (el) {
                        el.textContent = btn.getAttribute(attr) || '-';
                    }
                };

                setText('[data-preview-title]', 'data-doc-title');
                setText('[data-preview-company]', 'data-doc-company');
                setText('[data-preview-number]', 'data-doc-number');
                setText('[data-preview-date]', 'data-doc-date');
                setText('[data-preview-status]', 'data-doc-status');
                setText('[data-preview-note]', 'data-doc-note');

                docModal.classList.add('is-open');
                document.body.style.overflow = 'hidden';
            });
        });
    }

    // Format unggah chip picker (Master data & pengaturan)
    const formatPicker = document.querySelector('[data-format-picker]');
    if (formatPicker) {
        const activeWrap = formatPicker.querySelector('[data-format-active]');
        const poolWrap = formatPicker.querySelector('[data-format-pool]');

        const syncPoolButton = (fmt, isActive) => {
            const btn = poolWrap?.querySelector(`[data-format-add="${fmt}"]`);
            if (btn) {
                btn.style.display = isActive ? 'none' : '';
            }
        };

        const addChip = (fmt) => {
            if (!activeWrap || activeWrap.querySelector(`[data-format-chip="${fmt}"]`)) {
                return;
            }
            const chip = document.createElement('span');
            chip.className = 'format-chip';
            chip.setAttribute('data-format-chip', fmt);
            chip.innerHTML = `${fmt} <button type="button" data-format-remove="${fmt}" aria-label="Hapus format ${fmt}">&times;</button><input type="hidden" name="format_unggah[]" value="${fmt}">`;
            activeWrap.appendChild(chip);
            syncPoolButton(fmt, true);
        };

        formatPicker.addEventListener('click', (event) => {
            const removeBtn = event.target.closest('[data-format-remove]');
            if (removeBtn) {
                const fmt = removeBtn.getAttribute('data-format-remove');
                const chips = activeWrap?.querySelectorAll('[data-format-chip]') || [];
                if (chips.length <= 1) {
                    window.SimpelToast?.show('error', 'Minimal satu format unggah harus tetap aktif.');
                    return;
                }
                removeBtn.closest('[data-format-chip]')?.remove();
                if (fmt) {
                    syncPoolButton(fmt, false);
                }
                return;
            }

            const addBtn = event.target.closest('[data-format-add]');
            if (addBtn) {
                const fmt = addBtn.getAttribute('data-format-add');
                if (fmt) {
                    addChip(fmt);
                }
            }
        });
    }

    // Edit evaluation aspect modal (Master data & pengaturan)
    const editAspectModal = document.getElementById('edit-aspect-modal');
    const editAspectForm = document.getElementById('edit-aspect-form');
    if (editAspectModal && editAspectForm) {
        document.querySelectorAll('[data-aspect-edit]').forEach((btn) => {
            btn.addEventListener('click', () => {
                editAspectForm.setAttribute('action', btn.getAttribute('data-aspect-action') || '#');
                const nameInput = document.getElementById('edit-aspect-name');
                const reqSelect = document.getElementById('edit-aspect-required');
                const statusSelect = document.getElementById('edit-aspect-status');

                if (nameInput) {
                    nameInput.value = btn.getAttribute('data-aspect-name') || '';
                }
                if (reqSelect) {
                    reqSelect.value = btn.getAttribute('data-aspect-required') || '1';
                }
                if (statusSelect) {
                    statusSelect.value = btn.getAttribute('data-aspect-status') || 'aktif';
                }

                editAspectModal.classList.add('is-open');
                document.body.style.overflow = 'hidden';
                nameInput?.focus();
            });
        });
    }

    const deleteDocModal = document.getElementById('delete-document-modal');
    const deleteDocForm = document.getElementById('delete-document-form');
    const deleteDocName = document.getElementById('delete-document-name');
    if (deleteDocModal && deleteDocForm) {
        document.querySelectorAll('[data-delete-doc-trigger]').forEach((btn) => {
            btn.addEventListener('click', () => {
                deleteDocForm.setAttribute('action', btn.getAttribute('data-delete-doc-action') || '#');
                if (deleteDocName) {
                    deleteDocName.textContent = btn.getAttribute('data-delete-doc-name') || 'dokumen ini';
                }
                deleteDocModal.classList.add('is-open');
                document.body.style.overflow = 'hidden';
            });
        });
    }

    const deleteMasterModal = document.getElementById('delete-master-item-modal');
    const deleteMasterForm = document.getElementById('delete-master-item-form');
    const deleteMasterTitle = document.getElementById('delete-master-item-title');
    const deleteMasterName = document.getElementById('delete-master-item-name');
    const deleteMasterHint = document.getElementById('delete-master-item-hint');
    if (deleteMasterModal && deleteMasterForm) {
        document.querySelectorAll('[data-delete-master-trigger]').forEach((btn) => {
            btn.addEventListener('click', () => {
                deleteMasterForm.setAttribute('action', btn.getAttribute('data-delete-master-action') || '#');
                if (deleteMasterTitle) {
                    deleteMasterTitle.textContent = btn.getAttribute('data-delete-master-title') || 'Hapus data master';
                }
                if (deleteMasterName) {
                    deleteMasterName.textContent = btn.getAttribute('data-delete-master-name') || 'data ini';
                }
                if (deleteMasterHint) {
                    deleteMasterHint.textContent = btn.getAttribute('data-delete-master-hint') || '';
                }
                deleteMasterModal.classList.add('is-open');
                document.body.style.overflow = 'hidden';
            });
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        if (sidebar?.classList.contains('is-open')) {
            setSidebarOpen(false);
        }
        modals.forEach((modal) => {
            if (modal.classList.contains('is-open')) {
                closeModal(modal);
            }
        });
    });
}

function initToasts() {
    const stack = document.querySelector('[data-toast-stack]');
    if (!stack) {
        return;
    }

    const bindToast = (toast) => {
        const duration = Math.max(1500, Number(toast.getAttribute('data-toast-duration') || 4200));
        let remaining = duration;
        let startedAt = Date.now();
        let timerId = null;
        let dismissed = false;

        const dismiss = () => {
            if (dismissed) {
                return;
            }
            dismissed = true;
            if (timerId) {
                window.clearTimeout(timerId);
            }
            toast.classList.add('is-leaving');
            window.setTimeout(() => toast.remove(), 260);
        };

        const startTimer = () => {
            startedAt = Date.now();
            timerId = window.setTimeout(dismiss, remaining);
        };

        const pauseTimer = () => {
            if (timerId) {
                window.clearTimeout(timerId);
                timerId = null;
            }
            remaining = Math.max(400, remaining - (Date.now() - startedAt));
        };

        toast.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);
        toast.addEventListener('mouseenter', pauseTimer);
        toast.addEventListener('mouseleave', () => {
            if (!dismissed) {
                startTimer();
            }
        });

        startTimer();
    };

    stack.querySelectorAll('[data-toast]').forEach(bindToast);

    // Helper global untuk menampilkan toast secara dinamis dari JS jika diperlukan
    window.SimpelToast = {
        show(type, message, duration = 4200) {
            const titles = {
                success: 'Berhasil',
                info: 'Informasi',
                error: 'Perhatian',
            };
            const icons = {
                success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
                error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12.5"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
                info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="12" y1="11" x2="12" y2="16"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
            };

            const safeType = titles[type] ? type : 'info';
            const toast = document.createElement('div');
            toast.className = `toast toast-${safeType}`;
            toast.setAttribute('data-toast', '');
            toast.setAttribute('data-toast-duration', String(duration));
            toast.setAttribute('role', safeType === 'error' ? 'alert' : 'status');

            const iconDiv = document.createElement('div');
            iconDiv.className = 'toast-icon';
            iconDiv.setAttribute('aria-hidden', 'true');
            iconDiv.innerHTML = icons[safeType];

            const contentDiv = document.createElement('div');
            contentDiv.className = 'toast-content';
            const titleEl = document.createElement('strong');
            titleEl.className = 'toast-title';
            titleEl.textContent = titles[safeType];
            const msgEl = document.createElement('p');
            msgEl.className = 'toast-message';
            msgEl.textContent = message;
            contentDiv.appendChild(titleEl);
            contentDiv.appendChild(msgEl);

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'toast-close';
            closeBtn.setAttribute('data-toast-close', '');
            closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
            closeBtn.innerHTML = '&times;';

            const progress = document.createElement('div');
            progress.className = 'toast-progress';
            progress.setAttribute('aria-hidden', 'true');
            progress.innerHTML = `<div class="toast-progress-bar" style="animation-duration: ${duration}ms;"></div>`;

            toast.appendChild(iconDiv);
            toast.appendChild(contentDiv);
            toast.appendChild(closeBtn);
            toast.appendChild(progress);

            stack.appendChild(toast);
            bindToast(toast);
        },
    };
}
