const productFiltersForm = document.getElementById('product-filters-form');
const mobileNavigationToggle = document.querySelector('[data-mobile-nav-toggle]');
const mobileNavigation = document.getElementById('main-navigation');
const mobileNavigationMediaQuery = window.matchMedia('(min-width: 64rem)');

const setMobileNavigationOpen = (isOpen) => {
    if (!mobileNavigationToggle || !mobileNavigation) {
        return;
    }

    const shouldBeOpen = mobileNavigationMediaQuery.matches || isOpen;

    mobileNavigationToggle.setAttribute('aria-expanded', String(shouldBeOpen));
    mobileNavigationToggle.setAttribute('aria-label', shouldBeOpen ? 'Close navigation menu' : 'Open navigation menu');
    mobileNavigation.classList.toggle('pointer-events-none', !shouldBeOpen);
    mobileNavigation.classList.toggle('-translate-y-2', !shouldBeOpen);
    mobileNavigation.classList.toggle('translate-y-0', shouldBeOpen);
    mobileNavigation.classList.toggle('opacity-0', !shouldBeOpen);
    mobileNavigation.classList.toggle('opacity-100', shouldBeOpen);
    mobileNavigation.setAttribute('aria-hidden', String(!shouldBeOpen));
    mobileNavigation.inert = !shouldBeOpen;
    mobileNavigationToggle.querySelector('[data-menu-open-icon]')?.classList.toggle('hidden', shouldBeOpen);
    mobileNavigationToggle.querySelector('[data-menu-close-icon]')?.classList.toggle('hidden', !shouldBeOpen);
};

mobileNavigationToggle?.addEventListener('click', () => {
    const isOpen = mobileNavigationToggle.getAttribute('aria-expanded') === 'true';
    setMobileNavigationOpen(!isOpen);
});

mobileNavigation?.addEventListener('click', (event) => {
    if (event.target.closest('a')) {
        setMobileNavigationOpen(false);
    }
});

mobileNavigationMediaQuery.addEventListener('change', ({ matches }) => {
    setMobileNavigationOpen(matches);
});

setMobileNavigationOpen(false);

document.querySelectorAll('[data-otp-resend-control]').forEach((control) => {
    const availableAt = Number(control.dataset.resendAvailableAt);
    const defaultLabel = control.dataset.defaultLabel || '';
    const label = control.querySelector('[data-otp-resend-label]') || control;
    const isButton = control instanceof HTMLButtonElement;
    const isLink = control instanceof HTMLAnchorElement;

    if (!Number.isFinite(availableAt) || availableAt <= 0 || (!isButton && !isLink)) {
        return;
    }

    const updateResendControl = () => {
        const secondsRemaining = Math.max(0, Math.ceil(availableAt - Date.now() / 1000));

        if (secondsRemaining > 0) {
            label.textContent = `${isButton ? 'Send code' : defaultLabel} in ${secondsRemaining}s`;

            if (isButton) {
                control.disabled = true;
                control.classList.add('cursor-not-allowed', 'bg-slate-400', 'shadow-none');
                control.classList.remove('bg-sky-700', 'shadow-lg', 'shadow-sky-700/20', 'hover:bg-sky-800');
            }

            if (isLink) {
                control.setAttribute('aria-disabled', 'true');
                control.setAttribute('tabindex', '-1');
                control.classList.add('pointer-events-none', 'text-slate-400');
                control.classList.remove('text-sky-700', 'hover:text-sky-800', 'hover:underline');
            }

            return true;
        }

        label.textContent = defaultLabel;

        if (isButton) {
            control.disabled = false;
            control.classList.remove('cursor-not-allowed', 'bg-slate-400', 'shadow-none');
            control.classList.add('bg-sky-700', 'shadow-lg', 'shadow-sky-700/20', 'hover:bg-sky-800');
        }

        if (isLink) {
            control.removeAttribute('aria-disabled');
            control.removeAttribute('tabindex');
            control.classList.remove('pointer-events-none', 'text-slate-400');
            control.classList.add('text-sky-700', 'hover:text-sky-800', 'hover:underline');
        }

        return false;
    };

    if (isLink) {
        control.addEventListener('click', (event) => {
            if (availableAt > Date.now() / 1000) {
                event.preventDefault();
            }
        });
    }

    if (updateResendControl()) {
        const countdown = window.setInterval(() => {
            if (!updateResendControl()) {
                window.clearInterval(countdown);
            }
        }, 1000);
    }
});

if (productFiltersForm) {
    const searchInput = productFiltersForm.querySelector('[name="search"]');
    const categorySelect = productFiltersForm.querySelector('[name="category_id"]');
    const sortSelect = productFiltersForm.querySelector('[name="sort"]');
    const stockStatusSelect = productFiltersForm.querySelector('[name="stock_status"]');
    const statusInput = productFiltersForm.querySelector('[name="status"]');
    let searchTimeout;
    let activeRequest;

    const updateProducts = async (url) => {
        activeRequest?.abort();
        activeRequest = new AbortController();
        document.getElementById('product-results-body')?.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeRequest.signal,
            });

            if (!response.ok) {
                throw new Error('Unable to refresh products.');
            }

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');

            ['product-results-body', 'product-pagination', 'active-product-filters', 'product-result-count'].forEach((id) => {
                const currentElement = document.getElementById(id);
                const updatedElement = page.getElementById(id);

                if (currentElement && updatedElement) {
                    currentElement.innerHTML = updatedElement.innerHTML;
                }
            });

            window.history.replaceState({}, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.assign(url);
            }
        } finally {
            document.getElementById('product-results-body')?.removeAttribute('aria-busy');
        }
    };
    const submitFilters = () => {
        window.clearTimeout(searchTimeout);
        const url = new URL(productFiltersForm.action, window.location.origin);
        new FormData(productFiltersForm).forEach((value, key) => {
            if (value) {
                url.searchParams.set(key, value);
            } else {
                url.searchParams.delete(key);
            }
        });

        updateProducts(url);
    };

    const syncFiltersFromUrl = (url) => {
        searchInput.value = url.searchParams.get('search') ?? '';
        categorySelect.value = url.searchParams.get('category_id') ?? '';
        stockStatusSelect.value = url.searchParams.get('stock_status') ?? 'all';
        statusInput.value = url.searchParams.get('status') ?? 'active';

        const requestedSort = url.searchParams.get('sort') ?? 'newest';
        const hasSortOption = Array.from(sortSelect.options).some((option) => option.value === requestedSort);
        sortSelect.value = hasSortOption ? requestedSort : 'newest';
    };

    searchInput?.addEventListener('input', () => {
        window.clearTimeout(searchTimeout);
        searchTimeout = window.setTimeout(submitFilters, 300);
    });

    productFiltersForm.addEventListener('submit', (event) => {
        event.preventDefault();
        submitFilters();
    });

    categorySelect?.addEventListener('change', () => {
        submitFilters();
    });

    sortSelect?.addEventListener('change', () => {
        submitFilters();
    });

    stockStatusSelect?.addEventListener('change', () => {
        submitFilters();
    });

    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        syncFiltersFromUrl(url);
        updateProducts(url);
    });
}

const reportPrintButton = document.querySelector('[data-report-print-button]');
const reportPrintForm = document.querySelector('[data-report-print-form]');

if (reportPrintButton && reportPrintForm) {
    reportPrintButton.addEventListener('click', async () => {
        reportPrintButton.disabled = true;

        try {
            const response = await fetch(reportPrintForm.action, {
                method: 'POST',
                body: new FormData(reportPrintForm),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (!response.ok) {
                throw new Error('Unable to record report print activity.');
            }

            window.print();
        } catch (error) {
            console.error('Unable to record report print activity.', error);
            window.alert('Unable to record the print activity. Please try again.');
        } finally {
            reportPrintButton.disabled = false;
        }
    });
}

const categoryFiltersForm = document.getElementById('category-filters-form');

if (categoryFiltersForm) {
    const searchInput = categoryFiltersForm.querySelector('[name="search"]');
    const sortSelect = categoryFiltersForm.querySelector('[name="sort"]');
    let searchTimeout;
    let activeRequest;

    const updateCategories = async (url) => {
        activeRequest?.abort();
        activeRequest = new AbortController();
        document.getElementById('category-results-body')?.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeRequest.signal,
            });

            if (!response.ok) {
                throw new Error('Unable to refresh categories.');
            }

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');

            ['category-results-body', 'category-pagination', 'category-result-count', 'active-category-filters'].forEach((id) => {
                const currentElement = document.getElementById(id);
                const updatedElement = page.getElementById(id);

                if (currentElement && updatedElement) {
                    currentElement.innerHTML = updatedElement.innerHTML;
                    currentElement.classList.toggle('hidden', updatedElement.classList.contains('hidden'));
                }
            });

            window.history.replaceState({}, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.assign(url);
            }
        } finally {
            document.getElementById('category-results-body')?.removeAttribute('aria-busy');
        }
    };

    const submitCategoryFilters = () => {
        window.clearTimeout(searchTimeout);
        const url = new URL(categoryFiltersForm.action, window.location.origin);
        new FormData(categoryFiltersForm).forEach((value, key) => {
            if (value && !(key === 'sort' && value === 'newest')) {
                url.searchParams.set(key, value);
            } else {
                url.searchParams.delete(key);
            }
        });

        updateCategories(url);
    };

    searchInput?.addEventListener('input', () => {
        window.clearTimeout(searchTimeout);
        searchTimeout = window.setTimeout(submitCategoryFilters, 300);
    });

    categoryFiltersForm.addEventListener('submit', (event) => {
        event.preventDefault();
        submitCategoryFilters();
    });

    sortSelect?.addEventListener('change', submitCategoryFilters);

    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        searchInput.value = url.searchParams.get('search') ?? '';
        sortSelect.value = url.searchParams.get('sort') ?? 'newest';
        updateCategories(url);
    });
}

const setupLiveFilters = ({ formId, searchName, resultBodyId, paginationId, resultCountId, additionalResultCountIds = [], filterNames = [], filterDefaults = {} }) => {
    const form = document.getElementById(formId);

    if (!form) {
        return;
    }

    const searchInput = form.querySelector(`[name="${searchName}"]`);
    const filterControls = filterNames
        .map((name) => form.querySelector(`[name="${name}"]`))
        .filter(Boolean);
    const resultCountIds = [resultCountId, ...additionalResultCountIds].filter(Boolean);
    const startDateInput = form.querySelector('[name="start_date"]');
    const endDateInput = form.querySelector('[name="end_date"]');
    const maxAllowedDate = startDateInput?.max || endDateInput?.max || '';
    let searchTimeout;
    let activeRequest;

    const updateDateConstraints = () => {
        if (startDateInput && endDateInput) {
            startDateInput.max = endDateInput.value && endDateInput.value < maxAllowedDate
                ? endDateInput.value
                : maxAllowedDate;
            endDateInput.min = startDateInput.value || '';
            endDateInput.max = maxAllowedDate;
        }
    };

    updateDateConstraints();

    const updateResults = async (url) => {
        activeRequest?.abort();
        activeRequest = new AbortController();
        document.getElementById(resultBodyId)?.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeRequest.signal,
            });

            if (!response.ok) {
                throw new Error('Unable to refresh filtered results.');
            }

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');

            [resultBodyId, paginationId, ...resultCountIds].forEach((id) => {
                const currentElement = document.getElementById(id);
                const updatedElement = page.getElementById(id);

                if (currentElement && updatedElement) {
                    currentElement.innerHTML = updatedElement.innerHTML;
                    currentElement.classList.toggle('hidden', updatedElement.classList.contains('hidden'));
                }
            });

            window.history.replaceState({}, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.assign(url);
            }
        } finally {
            document.getElementById(resultBodyId)?.removeAttribute('aria-busy');
        }
    };

    const submitFilters = () => {
        window.clearTimeout(searchTimeout);

        if (!form.reportValidity()) {
            return;
        }

        const url = new URL(form.action, window.location.origin);

        new FormData(form).forEach((value, key) => {
            if (value && value !== filterDefaults[key]) {
                url.searchParams.set(key, value);
            } else {
                url.searchParams.delete(key);
            }
        });

        updateResults(url);
    };

    searchInput?.addEventListener('input', () => {
        window.clearTimeout(searchTimeout);
        searchTimeout = window.setTimeout(submitFilters, 300);
    });

    filterControls.forEach((control) => {
        control.addEventListener('change', () => {
            updateDateConstraints();
            submitFilters();
        });
    });
    form.addEventListener('submit', (event) => {
        if (event.submitter?.matches('button[formaction]')) {
            return;
        }

        event.preventDefault();
        submitFilters();
    });

    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);

        if (searchInput) {
            searchInput.value = url.searchParams.get(searchName) ?? '';
        }

        filterControls.forEach((control) => {
            control.value = url.searchParams.get(control.name) ?? filterDefaults[control.name] ?? '';
        });

        updateDateConstraints();
        updateResults(url);
    });
};

setupLiveFilters({
    formId: 'stock-filters-form',
    searchName: 'search',
    resultBodyId: 'stock-results-body',
    paginationId: 'stock-pagination',
    resultCountId: 'stock-result-count',
    additionalResultCountIds: ['active-stock-filters'],
    filterNames: ['type', 'department_id', 'user_id', 'start_date', 'end_date'],
});

setupLiveFilters({
    formId: 'activity-filters-form',
    searchName: 'search',
    resultBodyId: 'activity-results-body',
    paginationId: 'activity-pagination',
    resultCountId: 'activity-result-count',
    additionalResultCountIds: ['active-activity-filters'],
    filterNames: ['module', 'user_name', 'start_date', 'end_date'],
});

setupLiveFilters({
    formId: 'user-filters-form',
    searchName: 'search',
    resultBodyId: 'users-results-body',
    paginationId: 'users-pagination',
    resultCountId: 'user-result-count',
    additionalResultCountIds: ['users-total-count', 'active-user-filters'],
    filterNames: ['role', 'status'],
});

setupLiveFilters({
    formId: 'department-filters-form',
    searchName: 'search',
    resultBodyId: 'department-results-body',
    paginationId: 'department-pagination',
    resultCountId: 'department-result-count',
    additionalResultCountIds: ['departments-total-count', 'active-department-filters'],
    filterNames: ['sort', 'status'],
    filterDefaults: { sort: 'newest' },
});

setupLiveFilters({
    formId: 'stock-adjustment-filters-form',
    searchName: 'search',
    resultBodyId: 'stock-adjustment-results-body',
    paginationId: 'stock-adjustment-pagination',
    resultCountId: 'stock-adjustment-result-count',
    additionalResultCountIds: ['active-stock-adjustment-filters'],
    filterNames: ['reason', 'start_date', 'end_date'],
});

const closeModal = (modal) => {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
};

const openModal = (modal) => {
    modal.classList.remove('hidden');
    modal.classList.add('flex');
};

const closeMenus = () => {
    document.querySelectorAll('[data-menu-content]').forEach((menu) => {
        menu.classList.add('hidden');
    });
};

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-menu-toggle]');

    if (toggle) {
        event.stopPropagation();

        const menu = toggle.closest('[data-menu]')?.querySelector('[data-menu-content]');

        if (!menu) return;

        const isHidden = menu.classList.contains('hidden');
        closeMenus();

        if (isHidden) {
            menu.classList.remove('hidden');
            const toggleBounds = toggle.getBoundingClientRect();
            const menuHeight = menu.offsetHeight;
            const spaceBelow = window.innerHeight - toggleBounds.bottom;
            const top = spaceBelow >= menuHeight + 8
                ? toggleBounds.bottom + 4
                : Math.max(8, toggleBounds.top - menuHeight - 4);

            menu.style.top = `${top}px`;
            menu.style.left = `${Math.max(8, toggleBounds.right - menu.offsetWidth)}px`;
        }
    }
});

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-menu-toggle]')) {
        closeMenus();
    }
});

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-modal-open]');

    if (opener) {
        const modal = document.getElementById(opener.dataset.modalOpen);

        if (!modal) return;

        closeMenus();
        openModal(modal);

        if (modal.id === 'stockInModal' || modal.id === 'stockOutModal') {
            const quantityField = modal.querySelector('[name="quantity"]');
            const remarksField = modal.querySelector('[name="remarks"]');
            const currentStock = Number(opener.dataset.currentStock ?? 0);

            if (quantityField) {
                quantityField.value = '';
                quantityField.removeAttribute('max');
            }

            if (remarksField) {
                remarksField.value = '';
            }

            const transactionDataFields = {
                product_name: 'productName',
                product_sku: 'productSku',
                current_stock: 'currentStock',
            };

            Object.entries(transactionDataFields).forEach(([fieldName, dataField]) => {
                const field = modal.querySelector(`[name="${fieldName}"]`);

                if (field) {
                    field.value = opener.dataset[dataField] ?? '';
                }
            });

            if (modal.id === 'stockOutModal' && quantityField) {
                quantityField.max = String(currentStock);
            }
        }


        if (modal.id === 'stockAdjustmentModal') {
            const reasonField = modal.querySelector('[name="reason"]');

            const fields = [
                'counted_quantity',
                'deduct_quantity',
                'adjustment_action',
                'other_quantity',
                'remarks',
            ];

            fields.forEach((name) => {
                const field = modal.querySelector(`[name="${name}"]`);

                if (field) {
                    field.value = '';
                }
            });

            if (reasonField) {
                reasonField.value = '';
                reasonField.dispatchEvent(new Event('change'));
            }
        }

        if (opener.dataset.formAction) {
            modal.querySelector('form').action = opener.dataset.formAction;
        }

        Object.entries(opener.dataset).forEach(([key, value]) => {
            const field = modal.querySelector(`[data-modal-field="${key}"]`);

            if (field) {
                if ('value' in field) {
                    field.value = value;
                } else {
                    field.textContent = value;
                }
            }
        });
        return;
    }

});

document.querySelectorAll('[data-modal-close]').forEach((closer) => {
    closer.addEventListener('click', () => {
        const modal = closer.closest('[data-modal]');

        if (modal) {
            closeModal(modal);
        }
    });
});

document.querySelectorAll('[data-modal]').forEach((modal) => {
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal(modal);
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setMobileNavigationOpen(false);
        document.querySelectorAll('[data-modal]:not(.hidden)').forEach(closeModal);
    }
});


const adjustmentReason = document.getElementById('adjustment_reason');

if (adjustmentReason) {
    const physicalField = document.getElementById('physical-count-field');
    const deductField = document.getElementById('deduct-quantity-field');
    const otherField = document.getElementById('other-adjustment-field');

    const updateAdjustmentFields = () => {
        const reason = adjustmentReason.value;

        const sections = [
            { element: physicalField, active: reason === 'Physical Count' },
            { element: deductField, active: reason === 'Damaged' },
            { element: otherField, active: reason === 'Other' },
        ];

        sections.forEach(({ element, active }) => {
            if (!element) return;

            element.classList.toggle('hidden', !active);

            element.querySelectorAll('input, select').forEach((field) => {
                field.disabled = !active;
                field.required = active;
            });
        });
    };

    adjustmentReason.addEventListener('change', updateAdjustmentFields);

    updateAdjustmentFields();
}


document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    toggle.addEventListener('click', () => {
        const password = document.getElementById(toggle.dataset.passwordTarget);

        if (!password) return;

        const shouldShowPassword = password.type === 'password';
        password.type = shouldShowPassword ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(shouldShowPassword));
        toggle.setAttribute('aria-label', shouldShowPassword ? 'Hide password' : 'Show password');
        toggle.setAttribute('title', shouldShowPassword ? 'Hide password' : 'Show password');
        toggle.querySelector('[data-eye-show]')?.classList.toggle('hidden', shouldShowPassword);
        toggle.querySelector('[data-eye-hide]')?.classList.toggle('hidden', !shouldShowPassword);
    });
});

const addUserForm = document.getElementById('add-user-form');

if (addUserForm) {
    const nameInput = addUserForm.querySelector('[name="name"]');
    const emailInput = addUserForm.querySelector('[name="email"]');
    const passwordInput = addUserForm.querySelector('[name="password"]');
    const confirmationInput = addUserForm.querySelector('[name="password_confirmation"]');
    const roleInput = addUserForm.querySelector('[name="role"]');
    const statusInput = addUserForm.querySelector('[name="is_active"]');
    const strengthMeter = document.getElementById('password-strength-meter');
    const strengthMeterTrack = strengthMeter?.parentElement;
    const strengthLabel = document.getElementById('password-strength-label');
    let hasAttemptedSubmit = false;

    const setFieldError = (fieldName, message) => {
        const field = addUserForm.querySelector(`[name="${fieldName}"]`);
        const error = addUserForm.querySelector(`[data-user-error="${fieldName}"]`);

        if (field) {
            field.classList.toggle('border-rose-400', Boolean(message));
            field.classList.toggle('focus:border-rose-500', Boolean(message));
            field.classList.toggle('focus:ring-rose-100', Boolean(message));

            if (message) {
                field.setAttribute('aria-invalid', 'true');
            } else {
                field.removeAttribute('aria-invalid');
            }
        }

        if (!error) return;

        error.textContent = message;
        error.classList.toggle('hidden', !message);
    };

    const getPasswordRules = () => {
        const password = passwordInput.value;

        return {
            length: password.length >= 8,
            lowercase: /[a-z]/.test(password),
            uppercase: /[A-Z]/.test(password),
            number: /[0-9]/.test(password),
            symbol: /[^A-Za-z0-9]/.test(password),
        };
    };

    const updatePasswordFeedback = () => {
        const rules = getPasswordRules();
        const passedRules = Object.values(rules).filter(Boolean).length;
        const password = passwordInput.value;
        const rows = addUserForm.querySelectorAll('[data-password-rule]');
        const progressColor = passedRules === 5
            ? 'bg-emerald-500'
            : passedRules >= 3
                ? 'bg-amber-500'
                : passedRules > 0
                    ? 'bg-rose-500'
                    : 'bg-slate-400';

        rows.forEach((row) => {
            const isMet = rules[row.dataset.passwordRule];
            const icon = row.querySelector('[data-rule-icon]');

            row.classList.toggle('text-emerald-700', isMet);
            row.classList.toggle('text-slate-500', !isMet);
            icon.textContent = isMet ? '✓' : '•';
            icon.classList.toggle('bg-emerald-100', isMet);
            icon.classList.toggle('text-emerald-700', isMet);
            icon.classList.toggle('bg-slate-200', !isMet);
            icon.classList.toggle('text-slate-500', !isMet);
        });

        if (strengthMeter) {
            strengthMeter.style.width = `${(passedRules / 5) * 100}%`;
            strengthMeter.classList.remove('bg-rose-500', 'bg-amber-500', 'bg-emerald-500', 'bg-slate-400');
            strengthMeter.classList.add(progressColor);
        }

        strengthMeterTrack?.setAttribute('aria-valuenow', String(passedRules));
        strengthLabel.textContent = !password
            ? 'Enter a password'
            : passedRules === 5
                ? 'Strong password'
                : passedRules >= 3
                    ? 'Almost there'
                    : 'Needs improvement';
        strengthLabel.classList.toggle('text-emerald-700', passedRules === 5);
        strengthLabel.classList.toggle('text-amber-700', passedRules >= 3 && passedRules < 5);
        strengthLabel.classList.toggle('text-rose-700', passedRules > 0 && passedRules < 3);
        strengthLabel.classList.toggle('text-slate-500', passedRules === 0);

        if (password && passedRules < 5) {
            setFieldError('password', 'Meet all the password requirements above.');
        } else if (passedRules === 5) {
            setFieldError('password', '');
        } else if (hasAttemptedSubmit) {
            setFieldError('password', 'Enter a password.');
        }

        if (confirmationInput.value) {
            setFieldError(
                'password_confirmation',
                confirmationInput.value === password ? '' : 'Passwords do not match yet.',
            );
        } else if (hasAttemptedSubmit) {
            setFieldError('password_confirmation', 'Please confirm the password.');
        }

        return passedRules === 5;
    };

    const validateField = (fieldName) => {
        switch (fieldName) {
            case 'name':
                setFieldError('name', nameInput.value.trim() ? '' : 'Enter the user’s full name.');
                return Boolean(nameInput.value.trim());
            case 'email': {
                const email = emailInput.value.trim();
                const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) && email.length <= 255;
                setFieldError('email', isValid ? '' : 'Enter a valid email address.');
                return isValid;
            }
            case 'password':
                return updatePasswordFeedback();
            case 'password_confirmation': {
                const isMatching = confirmationInput.value.length > 0 && confirmationInput.value === passwordInput.value;
                setFieldError('password_confirmation', isMatching ? '' : 'Passwords do not match yet.');
                return isMatching;
            }
            case 'role': {
                const isValid = ['admin', 'staff', 'viewer'].includes(roleInput.value);
                setFieldError('role', isValid ? '' : 'Choose a valid account role.');
                return isValid;
            }
            case 'is_active': {
                const isValid = ['0', '1'].includes(statusInput.value);
                setFieldError('is_active', isValid ? '' : 'Choose an account status.');
                return isValid;
            }
            default:
                return true;
        }
    };

    addUserForm.querySelectorAll('[data-user-error]').forEach((error) => {
        if (!error.classList.contains('hidden')) {
            setFieldError(error.dataset.userError, error.textContent.trim());
        }
    });

    [nameInput, emailInput].forEach((field) => {
        field.addEventListener('blur', () => validateField(field.name));
        field.addEventListener('input', () => {
            const error = addUserForm.querySelector(`[data-user-error="${field.name}"]`);

            if (hasAttemptedSubmit || field.getAttribute('aria-invalid') === 'true' || !error?.classList.contains('hidden')) {
                validateField(field.name);
            }
        });
    });

    passwordInput.addEventListener('input', updatePasswordFeedback);
    passwordInput.addEventListener('blur', () => {
        if (passwordInput.value || hasAttemptedSubmit) {
            updatePasswordFeedback();
        }
    });
    confirmationInput.addEventListener('input', () => validateField('password_confirmation'));
    roleInput.addEventListener('change', () => validateField('role'));
    statusInput.addEventListener('change', () => validateField('is_active'));

    addUserForm.addEventListener('submit', (event) => {
        hasAttemptedSubmit = true;
        const fields = ['name', 'email', 'password', 'password_confirmation', 'role', 'is_active'];
        const invalidFields = fields.filter((fieldName) => !validateField(fieldName));

        if (invalidFields.length > 0) {
            event.preventDefault();
            addUserForm.querySelector(`[name="${invalidFields[0]}"]`)?.focus();
        }
    });

    updatePasswordFeedback();
}
const editUserForm = document.getElementById('edit-user-form');

if (editUserForm) {
    const setEditFieldError = (fieldName, message) => {
        const field = editUserForm.querySelector(`[name="${fieldName}"]`);
        const error = editUserForm.querySelector(`[data-edit-user-error="${fieldName}"]`);

        if (field) {
            field.classList.toggle('border-rose-400', Boolean(message));
            field.classList.toggle('focus:border-rose-500', Boolean(message));
            field.classList.toggle('focus:ring-rose-100', Boolean(message));
            field.toggleAttribute('aria-invalid', Boolean(message));
        }

        if (!error) return;

        error.textContent = message;
        error.classList.toggle('hidden', !message);
    };

    const validateEditPassword = () => {
        const password = editUserForm.querySelector('[name="password"]').value;
        const confirmation = editUserForm.querySelector('[name="password_confirmation"]').value;
        const passwordRulesPass = !password || (
            password.length >= 8 &&
            /[a-z]/.test(password) &&
            /[A-Z]/.test(password) &&
            /[0-9]/.test(password) &&
            /[^A-Za-z0-9]/.test(password)
        );
        const confirmationPass = !password && !confirmation
            ? true
            : Boolean(password && confirmation && password === confirmation);

        setEditFieldError(
            'password',
            passwordRulesPass ? '' : 'Use 8+ characters with uppercase, lowercase, a number, and a symbol.',
        );
        setEditFieldError(
            'password_confirmation',
            confirmationPass ? '' : 'Enter the same new password in both fields.',
        );

        return passwordRulesPass && confirmationPass;
    };

    editUserForm.querySelectorAll('[data-edit-user-error]').forEach((error) => {
        if (!error.classList.contains('hidden')) {
            setEditFieldError(error.dataset.editUserError, error.textContent.trim());
        }
    });

    editUserForm.querySelector('[name="password"]')?.addEventListener('input', validateEditPassword);
    editUserForm.querySelector('[name="password_confirmation"]')?.addEventListener('input', validateEditPassword);

    editUserForm.addEventListener('submit', (event) => {
        const name = editUserForm.querySelector('[name="name"]');
        const email = editUserForm.querySelector('[name="email"]');
        const role = editUserForm.querySelector('[name="role"]');
        const status = editUserForm.querySelector('[name="is_active"]');
        const emailIsValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()) && email.value.length <= 255;

        setEditFieldError('name', name.value.trim() ? '' : 'Enter the user’s full name.');
        setEditFieldError('email', emailIsValid ? '' : 'Enter a valid email address.');
        setEditFieldError('role', ['admin', 'staff', 'viewer'].includes(role.value) ? '' : 'Choose a valid account role.');
        setEditFieldError('is_active', ['0', '1'].includes(status.value) ? '' : 'Choose an account status.');

        const valid = Boolean(name.value.trim()) &&
            emailIsValid &&
            ['admin', 'staff', 'viewer'].includes(role.value) &&
            ['0', '1'].includes(status.value) &&
            validateEditPassword();

        if (!valid) {
            event.preventDefault();
            editUserForm.querySelector('[aria-invalid="true"]')?.focus();
        }
    });
}

(() => {
    const widget = document.getElementById('inventoryAssistantWidget');

    if (!widget) return;

    const toggleButton = document.getElementById('inventoryAssistantToggle');
    const closeButton = document.getElementById('inventoryAssistantClose');
    const hideButton = document.getElementById('inventoryAssistantHide');
    const restoreButton = document.getElementById('inventoryAssistantRestore');
    const panel = document.getElementById('inventoryAssistantPanel');
    const form = document.getElementById('inventoryAssistantForm');
    const messages = document.getElementById('assistantMessages');
    const messageInput = document.getElementById('assistantMessage');
    const sendButton = document.getElementById('assistantSendButton');
    const status = document.getElementById('assistantStatus');
    const conversationHistory = [];

    if (!toggleButton || !closeButton || !hideButton || !restoreButton || !panel || !form || !messages || !messageInput || !sendButton || !status) {
        return;
    }

    const hiddenPreferenceKey = 'inventoryAssistantHidden';
    const setAssistantHidden = (isHidden) => {
        widget.classList.toggle('hidden', isHidden);
        restoreButton.classList.toggle('hidden', !isHidden);
        restoreButton.classList.toggle('flex', isHidden);
        localStorage.setItem(hiddenPreferenceKey, String(isHidden));

        if (isHidden) {
            panel.classList.add('hidden');
            panel.setAttribute('aria-hidden', 'true');
            toggleButton.setAttribute('aria-expanded', 'false');
            toggleButton.setAttribute('aria-label', 'Open Inventory Assistant');
        }
    };

    if (localStorage.getItem(hiddenPreferenceKey) === 'true') {
        setAssistantHidden(true);
    }

    const setPanelOpen = (isOpen) => {
        panel.classList.toggle('hidden', !isOpen);
        panel.setAttribute('aria-hidden', String(!isOpen));
        toggleButton.setAttribute('aria-expanded', String(isOpen));
        toggleButton.setAttribute('aria-label', isOpen ? 'Close Inventory Assistant' : 'Open Inventory Assistant');

        if (isOpen) {
            messageInput.focus();
        } else {
            toggleButton.focus();
        }
    };

    const appendMessage = (label, content, isAssistant) => {
        const wrapper = document.createElement('div');
        wrapper.className = isAssistant ? 'mr-auto max-w-[90%]' : 'ml-auto max-w-[90%]';

        const messageLabel = document.createElement('p');
        messageLabel.className = isAssistant
            ? 'mb-1 px-1 text-[11px] font-semibold text-slate-500'
            : 'mb-1 px-1 text-right text-[11px] font-semibold text-slate-500';
        messageLabel.textContent = label;

        const messageBubble = document.createElement('p');
        messageBubble.className = isAssistant
            ? 'whitespace-pre-wrap break-words rounded-2xl rounded-tl-md bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm'
            : 'whitespace-pre-wrap break-words rounded-2xl rounded-tr-md bg-sky-700 px-3 py-2.5 text-sm text-white shadow-sm';
        messageBubble.textContent = content;

        wrapper.append(messageLabel, messageBubble);
        messages.append(wrapper);
        messages.scrollTop = messages.scrollHeight;
    };

    toggleButton.addEventListener('click', () => {
        setPanelOpen(panel.classList.contains('hidden'));
    });

    closeButton.addEventListener('click', () => setPanelOpen(false));
    hideButton.addEventListener('click', () => {
        setAssistantHidden(true);
        restoreButton.focus();
    });
    restoreButton.addEventListener('click', () => {
        setAssistantHidden(false);
        toggleButton.focus();
    });

    widget.querySelectorAll('[data-assistant-prompt]').forEach((promptButton) => {
        promptButton.addEventListener('click', () => {
            messageInput.value = promptButton.dataset.assistantPrompt || '';
            form.requestSubmit();
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.classList.contains('hidden')) {
            setPanelOpen(false);
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (sendButton.disabled) return;

        const message = messageInput.value.trim();

        if (!message) {
            messageInput.focus();

            return;
        }

        const formData = new FormData(form);
        formData.set('message', message);
        conversationHistory.slice(-8).forEach((turn, index) => {
            formData.append(`history[${index}][role]`, turn.role);
            formData.append(`history[${index}][content]`, turn.content);
        });
        appendMessage('You', message, false);
        messageInput.value = '';
        sendButton.disabled = true;
        sendButton.textContent = 'Thinking...';
        status.classList.remove('text-rose-600');
        status.classList.add('text-slate-500');
        status.textContent = 'Thinking...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
                credentials: 'same-origin',
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const validationMessage = data.errors?.message?.[0];

                throw new Error(validationMessage || data.message || 'The assistant could not respond. Please try again.');
            }

            if (typeof data.answer !== 'string') {
                throw new Error('The assistant returned an unexpected response. Please try again.');
            }

            appendMessage('Inventory Assistant', data.answer, true);
            conversationHistory.push(
                {role: 'user', content: message},
                {role: 'assistant', content: data.answer},
            );

            if (conversationHistory.length > 8) {
                conversationHistory.splice(0, conversationHistory.length - 8);
            }

            status.textContent = '';
        } catch (error) {
            status.classList.remove('text-slate-500');
            status.classList.add('text-rose-600');
            status.textContent = error instanceof Error
                ? error.message
                : 'The assistant could not respond. Please try again.';
        } finally {
            sendButton.disabled = false;
            sendButton.textContent = 'Send';
        }
    });
})();
