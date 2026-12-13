(() => {
    const DRAFT_STORAGE_KEY = 'pivot_pending_draft';

    const csrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // -------------------------------------------------------------------------
    // Dismissible alerts
    // -------------------------------------------------------------------------
    document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alertEl = btn.closest('.pivot-alert');
            if (alertEl) {
                alertEl.style.display = 'none';
            }
        });
    });

    // -------------------------------------------------------------------------
    // Modals (Google Sign-In Gate & Clear-All Confirmation)
    // -------------------------------------------------------------------------
    const openModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('is-open');
        }
    };

    const closeModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('is-open');
        }
    };

    document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            openModal(trigger.getAttribute('data-open-modal'));
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((closer) => {
        closer.addEventListener('click', () => {
            closeModal(closer.getAttribute('data-close-modal'));
        });
    });

    document.querySelectorAll('.pivot-modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (event) => {
            if (event.target === backdrop) {
                backdrop.classList.remove('is-open');
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.pivot-modal-backdrop.is-open').forEach((modal) => {
                modal.classList.remove('is-open');
            });
        }
    });

    // -------------------------------------------------------------------------
    // Copy Action Statement (Result Page)
    // -------------------------------------------------------------------------
    document.querySelectorAll('[data-copy-statement]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-copy-statement') || '';
            try {
                await navigator.clipboard.writeText(text);
                const originalLabel = btn.textContent;
                btn.textContent = 'Copied';
                setTimeout(() => {
                    btn.textContent = originalLabel;
                }, 1800);
            } catch {
                // Fallback for older/non-HTTPS contexts
                const helper = document.createElement('textarea');
                helper.value = text;
                helper.style.position = 'fixed';
                helper.style.opacity = '0';
                document.body.appendChild(helper);
                helper.select();
                document.execCommand('copy');
                document.body.removeChild(helper);
                const originalLabel = btn.textContent;
                btn.textContent = 'Copied';
                setTimeout(() => {
                    btn.textContent = originalLabel;
                }, 1800);
            }
        });
    });

    // -------------------------------------------------------------------------
    // Pivot Input Form (Category Pills, Counter, Loading State, Option B Auth)
    // -------------------------------------------------------------------------
    const pivotForm = document.getElementById('pivot-form');
    if (pivotForm) {
        const categoryInput = document.getElementById('pivot-category-input');
        const thoughtInput = document.getElementById('pivot-thought-input');
        const charCounter = document.getElementById('pivot-char-counter');
        const submitBtn = document.getElementById('pivot-submit-btn');
        const labelIdle = submitBtn?.querySelector('.btn-label-idle');
        const labelLoading = submitBtn?.querySelector('.btn-label-loading');
        const categoryPills = pivotForm.querySelectorAll('[data-category-pill]');
        const modalContinueBtn = document.getElementById('modal-google-continue-btn');
        const inlineErrorBox = document.getElementById('pivot-inline-error');
        const inlineErrorText = document.getElementById('pivot-inline-error-text');

        const isAuthenticated = pivotForm.dataset.authenticated === '1';
        const pendingUrl = pivotForm.dataset.pendingUrl;
        const googleRedirectUrl = pivotForm.dataset.googleRedirect;
        const shouldAutoSubmit = pivotForm.dataset.autoSubmit === '1';

        const showInlineError = (message) => {
            if (inlineErrorBox && inlineErrorText) {
                inlineErrorText.textContent = message;
                inlineErrorBox.style.display = 'flex';
            }
        };

        const selectCategory = (category) => {
            if (!categoryInput) return;
            categoryInput.value = category;
            categoryPills.forEach((pill) => {
                const isSelected = pill.getAttribute('data-category-pill') === category;
                pill.classList.toggle('is-selected', isSelected);
                pill.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            });
        };

        const syncCounterAndButton = () => {
            if (!thoughtInput || !charCounter || !submitBtn) return;
            const len = thoughtInput.value.length;
            charCounter.textContent = `${len}/1500`;
            if (!submitBtn.dataset.loading) {
                submitBtn.disabled = thoughtInput.value.trim().length === 0;
            }
        };

        const setLoadingState = (loading) => {
            if (!submitBtn) return;
            submitBtn.dataset.loading = loading ? '1' : '';
            submitBtn.disabled = loading || (thoughtInput ? thoughtInput.value.trim().length === 0 : true);
            if (labelIdle) labelIdle.style.display = loading ? 'none' : 'inline-flex';
            if (labelLoading) labelLoading.style.display = loading ? 'inline-flex' : 'none';
        };

        // Restore local sessionStorage draft if server field is empty
        if (thoughtInput && thoughtInput.value.trim() === '') {
            try {
                const rawDraft = sessionStorage.getItem(DRAFT_STORAGE_KEY);
                if (rawDraft) {
                    const parsed = JSON.parse(rawDraft);
                    if (parsed?.category) {
                        selectCategory(parsed.category);
                    }
                    if (typeof parsed?.original_text === 'string' && parsed.original_text.length > 0) {
                        thoughtInput.value = parsed.original_text.slice(0, 1500);
                    }
                }
            } catch {
                // Ignore storage errors
            }
        }

        const persistLocalDraft = () => {
            if (!categoryInput || !thoughtInput) return;
            try {
                if (thoughtInput.value.trim() === '') {
                    sessionStorage.removeItem(DRAFT_STORAGE_KEY);
                } else {
                    sessionStorage.setItem(
                        DRAFT_STORAGE_KEY,
                        JSON.stringify({
                            category: categoryInput.value,
                            original_text: thoughtInput.value,
                        })
                    );
                }
            } catch {
                // Ignore storage errors
            }
        };

        categoryPills.forEach((pill) => {
            pill.addEventListener('click', () => {
                if (submitBtn?.dataset.loading) return;
                selectCategory(pill.getAttribute('data-category-pill'));
                persistLocalDraft();
            });
        });

        thoughtInput?.addEventListener('input', () => {
            syncCounterAndButton();
            persistLocalDraft();
        });

        syncCounterAndButton();

        // Intercept submission
        pivotForm.addEventListener('submit', (event) => {
            if (!thoughtInput || thoughtInput.value.trim().length === 0) {
                event.preventDefault();
                return;
            }

            if (!isAuthenticated) {
                event.preventDefault();
                persistLocalDraft();
                openModal('google-signin-modal');
                return;
            }

            // Authenticated submission: show exact "Listening..." state
            try {
                sessionStorage.removeItem(DRAFT_STORAGE_KEY);
            } catch {
                // Ignore storage errors
            }
            setLoadingState(true);
        });

        // Continue with Google inside Option B modal
        modalContinueBtn?.addEventListener('click', async () => {
            if (!categoryInput || !thoughtInput) return;

            modalContinueBtn.disabled = true;
            const span = modalContinueBtn.querySelector('span');
            if (span) span.textContent = 'Redirecting to Google...';

            try {
                const response = await fetch(pendingUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify({
                        category: categoryInput.value,
                        original_text: thoughtInput.value,
                    }),
                });

                if (!response.ok) {
                    throw new Error('Could not save your thought before signing in.');
                }

                const data = await response.json();
                window.location.href = data.redirect_url || googleRedirectUrl;
            } catch (err) {
                closeModal('google-signin-modal');
                modalContinueBtn.disabled = false;
                if (span) span.textContent = 'Continue with Google';
                showInlineError(err instanceof Error ? err.message : 'Something went wrong. Please try again.');
            }
        });

        // Auto-submit immediately after returning from Google Sign-In with a pending draft
        if (shouldAutoSubmit) {
            try {
                sessionStorage.removeItem(DRAFT_STORAGE_KEY);
            } catch {
                // Ignore storage errors
            }
            setLoadingState(true);
            window.requestAnimationFrame(() => {
                pivotForm.submit();
            });
        }
    }
})();
