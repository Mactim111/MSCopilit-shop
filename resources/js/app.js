import './bootstrap';
import '../css/app.css';

import Swiper from 'swiper';
import { Navigation, Pagination, Autoplay } from 'swiper/modules';

import "swiper/css";
import "swiper/css/navigation";
import "swiper/css/pagination";

Swiper.use([Navigation, Pagination, Autoplay]);

document.addEventListener('DOMContentLoaded', () => {

    const authModalBackdrop = document.querySelector('[data-auth-modal-backdrop]');
    const authModalPanels = authModalBackdrop
        ? [...authModalBackdrop.querySelectorAll('[data-auth-modal-panel]')]
        : [];
    let authModalWasScrollLocked = false;

    const closeAuthModal = () => {
        if (!authModalBackdrop) return;

        authModalBackdrop.classList.add('hidden');
        authModalBackdrop.classList.remove('flex');
        authModalPanels.forEach(panel => {
            panel.classList.add('hidden');
            panel.setAttribute('aria-hidden', 'true');
        });
        if (!authModalWasScrollLocked) document.body.classList.remove('overflow-hidden');
    };

    const openAuthModal = name => {
        if (!authModalBackdrop) return;

        const panel = authModalPanels.find(item => item.dataset.authModalPanel === name);
        if (!panel) return;

        if (authModalBackdrop.classList.contains('hidden')) {
            authModalWasScrollLocked = document.body.classList.contains('overflow-hidden');
        }
        authModalPanels.forEach(item => {
            const isActive = item === panel;
            item.classList.toggle('hidden', !isActive);
            item.setAttribute('aria-hidden', String(!isActive));
        });
        authModalBackdrop.classList.remove('hidden');
        authModalBackdrop.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        (panel.querySelector('input:not([type="hidden"])') ?? panel).focus();
    };

    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-auth-modal-trigger]');
        if (trigger) {
            event.preventDefault();
            openAuthModal(trigger.dataset.authModalTrigger);
            return;
        }

        if (event.target.closest('[data-auth-modal-close]')) {
            closeAuthModal();
            return;
        }

        if (event.target === authModalBackdrop) closeAuthModal();
    });

    authModalBackdrop?.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeAuthModal();
    });

    const initialAuthModal = authModalBackdrop?.dataset.authModalOpen;
    if (initialAuthModal) openAuthModal(initialAuthModal);

    {
        const searchContainer = document.querySelector('[data-search-container]');
        const searchForm = searchContainer?.querySelector('[data-search-form]');
        const searchInput = searchContainer?.querySelector('[data-search-input]');
        const searchClear = searchContainer?.querySelector('[data-search-clear]');
        const searchWindow = searchContainer?.querySelector('[data-search-window]');
        const searchError = searchContainer?.querySelector('[data-search-error]');
        const historySection = searchContainer?.querySelector('[data-search-history-section]');
        const historyList = searchContainer?.querySelector('[data-search-history]');
        const frequentSection = searchContainer?.querySelector('[data-search-frequent-section]');
        const frequentList = searchContainer?.querySelector('[data-search-frequent]');
        const categoriesSection = searchContainer?.querySelector('[data-search-categories-section]');
        const categoriesList = searchContainer?.querySelector('[data-search-categories]');
        const productsTitle = searchContainer?.querySelector('[data-search-products-title]');
        const productsList = searchContainer?.querySelector('[data-search-products]');
        const allResultsButton = searchContainer?.querySelector('[data-search-all-results]');
        const historyIconTemplate = searchWindow?.querySelector('[data-search-history-icon-template]');
        const frequentIconTemplate = searchWindow?.querySelector('[data-search-frequent-icon-template]');
        const categoryIconTemplate = searchWindow?.querySelector('[data-search-category-icon-template]');
        let suggestionsRequest = null;
        let suggestionsTimer = null;
        let searchWindowWasOpen = false;
        let searchWasScrollLocked = false;

        if (searchContainer && searchForm && searchInput && searchWindow) {
            const positionSearchWindow = () => {
                const containerRect = searchContainer.getBoundingClientRect();
                const headerRect = document.querySelector('header')?.getBoundingClientRect();
                const categorySlider = document.getElementById('category-slider-wrapper');
                const categorySliderRect = categorySlider?.getBoundingClientRect();
                const headerBottom = headerRect?.bottom ?? 72;
                const top = categorySliderRect && categorySliderRect.bottom > headerBottom
                    ? categorySliderRect.bottom + 10
                    : headerBottom + 10;

                searchWindow.style.left = `${containerRect.left}px`;
                searchWindow.style.top = `${top}px`;
                searchWindow.style.width = `${containerRect.width}px`;
            };

            const setSearchWindowVisibility = isVisible => {
                if (isVisible && !searchWindowWasOpen) {
                    searchWasScrollLocked = document.body.classList.contains('overflow-hidden');
                    document.body.classList.add('overflow-hidden');
                    positionSearchWindow();
                } else if (!isVisible && searchWindowWasOpen && !searchWasScrollLocked) {
                    document.body.classList.remove('overflow-hidden');
                }

                searchWindowWasOpen = isVisible;
                searchWindow.classList.toggle('hidden', !isVisible);
                searchWindow.setAttribute('aria-hidden', isVisible ? 'false' : 'true');
                searchInput.setAttribute('aria-expanded', isVisible ? 'true' : 'false');
            };

            const showSearchError = message => {
                if (!searchError) return;
                searchError.textContent = message;
                searchError.classList.remove('hidden');
            };

            const clearSearchError = () => {
                if (!searchError) return;
                searchError.textContent = '';
                searchError.classList.add('hidden');
            };

            const appendHighlightedText = (element, text, query) => {
                const normalizedQuery = query.trim().toLowerCase();
                const normalizedText = text.toLowerCase();
                if (!normalizedQuery) {
                    element.textContent = text;
                    return;
                }

                let from = 0;
                let matchAt = normalizedText.indexOf(normalizedQuery, from);
                while (matchAt !== -1) {
                    element.append(document.createTextNode(text.slice(from, matchAt)));
                    const match = document.createElement('strong');
                    match.className = 'font-bold';
                    match.textContent = text.slice(matchAt, matchAt + normalizedQuery.length);
                    element.append(match);
                    from = matchAt + normalizedQuery.length;
                    matchAt = normalizedText.indexOf(normalizedQuery, from);
                }
                element.append(document.createTextNode(text.slice(from)));
            };

            const createQueryLink = (item, query, iconTemplate = null) => {
                const listItem = document.createElement('li');
                const link = document.createElement('a');
                link.href = item.url;
                link.className = 'flex min-w-0 items-center gap-3 px-4 py-2 text-[15px] text-[#231f20] transition-colors hover:text-[#dc092e]';

                const icon = document.createElement('span');
                icon.className = 'shrink-0 text-[#8c8c8c]';
                const queryIcon = iconTemplate?.content.querySelector('svg')?.cloneNode(true);
                if (queryIcon) {
                    queryIcon.setAttribute('aria-hidden', 'true');
                    queryIcon.setAttribute('focusable', 'false');
                    icon.append(queryIcon);
                }

                const text = document.createElement('span');
                text.className = 'min-w-0 truncate';
                appendHighlightedText(text, item.query, query);

                link.append(icon, text);
                listItem.append(link);
                return listItem;
            };

            const renderQueryList = (list, items, query, iconTemplate = null) => {
                list?.replaceChildren(...items.map(item => createQueryLink(item, query, iconTemplate)));
            };

            const renderSuggestions = payload => {
                clearSearchError();
                const query = payload.query || '';
                const history = payload.history || [];
                const frequent = payload.frequent || [];
                const categories = payload.categories || [];
                const variants = payload.variants || [];

                if (payload.is_search && variants.length === 0) {
                    setSearchWindowVisibility(false);
                    return;
                }

                if (payload.is_search && document.activeElement === searchInput) {
                    setSearchWindowVisibility(true);
                }

                historySection?.classList.toggle('hidden', history.length === 0);
                renderQueryList(historyList, history, query, historyIconTemplate);

                frequentSection?.classList.toggle('hidden', frequent.length === 0);
                renderQueryList(frequentList, frequent, query, frequentIconTemplate);

                categoriesSection?.classList.toggle('hidden', categories.length === 0);
                if (categoriesList) {
                    categoriesList.replaceChildren(...categories.map(item => {
                        const listItem = document.createElement('li');
                        const link = document.createElement('a');
                        link.href = item.url;
                        link.className = 'flex items-center gap-3 px-4 py-2 text-[15px] text-[#231f20] transition-colors hover:text-[#dc092e]';
                        const icon = document.createElement('span');
                        icon.className = 'text-[#8c8c8c]';
                        const categoryIcon = categoryIconTemplate?.content.querySelector('svg')?.cloneNode(true);
                        if (categoryIcon) {
                            categoryIcon.setAttribute('aria-hidden', 'true');
                            categoryIcon.setAttribute('focusable', 'false');
                            icon.append(categoryIcon);
                        }
                        const text = document.createElement('span');
                        appendHighlightedText(text, item.title, query);
                        link.append(icon, text);
                        listItem.append(link);
                        return listItem;
                    }));
                }

                if (productsTitle) {
                    productsTitle.textContent = payload.is_search ? 'Найденные товары' : 'Популярные товары';
                }
                if (productsList) productsList.innerHTML = payload.html || '';
                allResultsButton?.classList.toggle('hidden', !payload.is_search || variants.length === 0);
                allResultsButton?.classList.toggle('flex', payload.is_search && variants.length > 0);
                if (payload.results_url && allResultsButton) {
                    allResultsButton.href = payload.results_url;
                }
            };

            const loadSuggestions = () => {
                suggestionsRequest?.abort();
                const controller = new AbortController();
                suggestionsRequest = controller;
                const url = new URL(searchForm.dataset.searchSuggestionsUrl, window.location.origin);
                url.searchParams.set('q', searchInput.value.trim());

                fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal: controller.signal,
                })
                    .then(response => {
                        if (!response.ok) throw new Error(`HTTP ${response.status}`);
                        return response.json();
                    })
                    .then(renderSuggestions)
                    .catch(error => {
                        if (error.name === 'AbortError') return;
                        console.error(error);
                        showSearchError('Не удалось загрузить результаты поиска.');
                    });
            };

            const openSearchWindow = () => {
                const finishOpening = () => {
                    setSearchWindowVisibility(true);
                    loadSuggestions();
                    positionSearchWindow();
                };
                const openAfterScroll = () => {
                    window.setTimeout(finishOpening, 250);
                };

                if (window.scrollY <= 0) {
                    finishOpening();
                    return;
                }

                let fallbackTimer;
                const onScroll = () => {
                    if (window.scrollY > 0) return;

                    window.clearTimeout(fallbackTimer);
                    window.removeEventListener('scroll', onScroll);
                    openAfterScroll();
                };

                window.addEventListener('scroll', onScroll, {passive: true});
                window.scrollTo({top: 0, behavior: 'smooth'});
                fallbackTimer = window.setTimeout(() => {
                    window.removeEventListener('scroll', onScroll);
                    openAfterScroll();
                }, 700);
            };

            const scheduleSuggestions = () => {
                window.clearTimeout(suggestionsTimer);
                suggestionsTimer = window.setTimeout(loadSuggestions, 220);
            };

            searchInput.addEventListener('focus', () => {
                openSearchWindow();
            });
            searchForm.addEventListener('submit', event => {
                const query = searchInput.value.trim();
                if (query === '') {
                    event.preventDefault();
                    searchInput.focus();
                    return;
                }

                const sourceInput = searchForm.querySelector('input[name="from"]');
                if (sourceInput && sourceInput.value === '') {
                    sourceInput.value = window.location.href;
                }
            });
            searchInput.addEventListener('input', () => {
                searchClear?.classList.toggle('hidden', searchInput.value.length === 0);
                scheduleSuggestions();

                if (searchInput.value.trim() === '') {
                    setSearchWindowVisibility(true);
                }
            });

            searchClear?.addEventListener('click', () => {
                const sourceUrl = searchForm.dataset.searchFrom;
                if (sourceUrl && window.location.pathname === '/search') {
                    window.location.assign(sourceUrl);
                    return;
                }

                searchInput.value = '';
                searchClear.classList.add('hidden');
                searchInput.dispatchEvent(new Event('input', {bubbles: true}));
                searchInput.focus();
            });

            searchContainer.querySelector('[data-search-history-clear]')?.addEventListener('click', () => {
                const clearUrl = searchForm.dataset.searchHistoryClearUrl;
                if (!clearUrl) return;

                fetch(clearUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    credentials: 'same-origin',
                })
                    .then(response => {
                        if (!response.ok) throw new Error(`HTTP ${response.status}`);
                        return response.json();
                    })
                    .then(() => {
                        historySection?.classList.add('hidden');
                        historyList?.replaceChildren();
                    })
                    .catch(error => {
                        console.error(error);
                        showSearchError('Не удалось очистить историю поиска.');
                    });
            });

            document.addEventListener('click', event => {
                if (!searchContainer.contains(event.target)) setSearchWindowVisibility(false);
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') setSearchWindowVisibility(false);
            });
            window.addEventListener('resize', positionSearchWindow);
            document.addEventListener('banner-top-hidden', positionSearchWindow);
            window.addEventListener('scroll', () => {
                if (!searchWindow.classList.contains('hidden')) positionSearchWindow();
            }, {passive: true});

            searchClear?.classList.toggle('hidden', searchInput.value.length === 0);
            if (searchInput.value) loadSuggestions();
        }
    }

    document.querySelectorAll('[data-auth-validation-form]').forEach(form => {
        const fields = [...form.querySelectorAll('[data-auth-field]')];
        const submitButton = form.querySelector('[data-auth-submit]');
        const passwordField = form.querySelector('[data-auth-password]');
        const confirmationField = form.querySelector('[data-auth-password-confirmation]');

        const isFieldValid = field => {
            if (field.hasAttribute('data-auth-server-invalid')) return false;

            if (field.hasAttribute('data-auth-radio-group')) {
                return Boolean(field.querySelector('input[type="radio"]:checked'));
            }

            return field.checkValidity();
        };

        const updateValidity = () => {
            if (passwordField && confirmationField) {
                const passwordsMatch = !confirmationField.value
                    || confirmationField.value === passwordField.value;
                confirmationField.setCustomValidity(passwordsMatch ? '' : 'Пароли не совпадают');
            }

            fields.forEach(field => {
                const isValid = isFieldValid(field);
                const shouldShowError = field.dataset.authTouched === 'true'
                    || field.hasAttribute('data-auth-server-invalid');
                field.classList.toggle('is-invalid', shouldShowError && !isValid);
                if (!isValid && shouldShowError) field.setAttribute('aria-invalid', 'true');
                else field.removeAttribute('aria-invalid');
            });

            if (submitButton) {
                submitButton.disabled = fields.some(field => !isFieldValid(field));
            }
        };

        form.addEventListener('focusout', event => {
            const field = event.target.closest('[data-auth-field]');
            if (!field || !form.contains(field)) return;

            field.dataset.authTouched = 'true';
            updateValidity();
        });

        const handleFieldChange = event => {
            const field = event.target.closest('[data-auth-field]');
            if (!field || !form.contains(field)) return;

            if (field.hasAttribute('data-auth-server-invalid')) {
                field.removeAttribute('data-auth-server-invalid');
                field.dataset.authTouched = 'true';
            }
            updateValidity();
        };

        form.addEventListener('input', handleFieldChange);
        form.addEventListener('change', handleFieldChange);
        form.addEventListener('submit', event => {
            updateValidity();
            if (!submitButton || !submitButton.disabled) return;

            event.preventDefault();
            const firstInvalidField = fields.find(field => !isFieldValid(field));
            if (firstInvalidField) {
                firstInvalidField.dataset.authTouched = 'true';
                if (firstInvalidField.hasAttribute('data-auth-radio-group')) {
                    firstInvalidField.querySelector('input[type="radio"]')?.focus();
                } else {
                    firstInvalidField.focus();
                }
                updateValidity();
            }
        });

        updateValidity();
    });

    const profileDropdown = document.querySelector('[data-profile-dropdown]');
    const profileDropdownTrigger = profileDropdown?.querySelector('summary');
    const profileDropdownPanel = profileDropdown?.querySelector('[data-profile-dropdown-panel]');
    let profileDropdownOpenedByHover = false;
    let profileDropdownPinnedByClick = false;
    let profileDropdownCloseTimer = null;
    let profileDropdownOpenFrame = null;

    const showProfileDropdown = () => {
        if (!profileDropdown || !profileDropdownTrigger || !profileDropdownPanel) return;

        window.clearTimeout(profileDropdownCloseTimer);
        window.cancelAnimationFrame(profileDropdownOpenFrame);
        profileDropdownCloseTimer = null;
        profileDropdown.open = true;
        profileDropdownTrigger.setAttribute('aria-expanded', 'true');

        if (profileDropdownPanel.classList.contains('opacity-100')) return;

        profileDropdownPanel.classList.remove('pointer-events-none', 'opacity-100', 'translate-y-0');
        profileDropdownPanel.classList.add('pointer-events-auto', 'opacity-0', 'translate-y-[-6px]');
        profileDropdownOpenFrame = window.requestAnimationFrame(() => {
            profileDropdownOpenFrame = window.requestAnimationFrame(() => {
                profileDropdownPanel.classList.remove('opacity-0', 'translate-y-[-6px]');
                profileDropdownPanel.classList.add('opacity-100', 'translate-y-0');
            });
        });
    };

    const closeProfileDropdown = () => {
        if (!profileDropdown || !profileDropdownTrigger || !profileDropdownPanel) return;

        window.cancelAnimationFrame(profileDropdownOpenFrame);
        profileDropdownOpenedByHover = false;
        profileDropdownPinnedByClick = false;
        profileDropdownTrigger.setAttribute('aria-expanded', 'false');
        profileDropdownPanel.classList.remove('opacity-100', 'translate-y-0', 'pointer-events-auto');
        profileDropdownPanel.classList.add('opacity-0', 'translate-y-[-6px]', 'pointer-events-none');
        window.clearTimeout(profileDropdownCloseTimer);
        profileDropdownCloseTimer = window.setTimeout(() => {
            profileDropdown.open = false;
            profileDropdownCloseTimer = null;
        }, 200);
    };

    if (profileDropdown && profileDropdownTrigger && profileDropdownPanel) {
        profileDropdown.addEventListener('pointerenter', event => {
            if (event.pointerType !== 'mouse' || profileDropdownPinnedByClick) return;

            showProfileDropdown();
            profileDropdownOpenedByHover = true;
        });

        profileDropdown.addEventListener('pointerleave', event => {
            if (event.pointerType !== 'mouse' || !profileDropdownOpenedByHover) return;

            closeProfileDropdown();
        });

        profileDropdownTrigger.addEventListener('click', event => {
            event.preventDefault();

            if (profileDropdown.open && profileDropdownOpenedByHover) {
                profileDropdownOpenedByHover = false;
                profileDropdownPinnedByClick = true;
                return;
            }

            if (profileDropdownPinnedByClick) {
                closeProfileDropdown();
                return;
            }

            showProfileDropdown();
            profileDropdownOpenedByHover = false;
            profileDropdownPinnedByClick = true;
        });

        document.addEventListener('click', event => {
            if (!profileDropdown.contains(event.target)) {
                closeProfileDropdown();
            }
        });

        profileDropdown.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                closeProfileDropdown();
                profileDropdownTrigger.focus();
            }
        });
    }

    const checkoutForm = document.querySelector('[data-checkout-form]');
    const checkoutSummary = document.querySelector('[data-checkout-summary]');

    if (checkoutForm && checkoutSummary) {
        const deliveryMethods = [...checkoutForm.querySelectorAll('[data-delivery-method]')];
        const courierAddresses = checkoutForm.querySelector('[data-courier-addresses]');
        const addressSelect = checkoutForm.querySelector('[data-address-select]');
        const guestAddressFields = [...checkoutForm.querySelectorAll('[data-guest-address-field]')];
        const guestAddressPrompt = checkoutForm.querySelector('[data-guest-address-prompt]');
        const guestAddressDisplay = checkoutForm.querySelector('[data-guest-address-display]');
        const guestAddressText = checkoutForm.querySelector('[data-guest-address-text]');
        const addressError = checkoutForm.querySelector('[data-checkout-address-error]');
        const addAddressButton = checkoutForm.querySelector('[data-checkout-add-address]');
        const paymentMethods = [...checkoutForm.querySelectorAll('[data-payment-method]')];
        const deliveryLabel = checkoutSummary.querySelector('[data-summary-delivery-label]');
        const deliveryPrice = checkoutSummary.querySelector('[data-summary-delivery-price]');
        const paymentSummary = checkoutSummary.querySelector('[data-summary-payment]');
        const total = checkoutSummary.querySelector('[data-summary-total]');
        const goodsTotalCents = Math.round(Number(checkoutSummary.dataset.goodsTotal) * 100);
        const courierFeeCents = Math.round(Number(checkoutSummary.dataset.courierFee) * 100);
        const addressModal = document.querySelector('[data-address-create-modal]');
        const addressModalForm = addressModal?.querySelector('[data-address-form]');
        const addressModalSave = addressModal?.querySelector('[data-address-save]');
        const addressModalDefaultValue = addressModal?.querySelector('[data-address-default-value]');
        const addressModalDefaultCheckbox = addressModal?.querySelector('[data-address-default-checkbox]');
        const addressModalMethod = addressModal?.querySelector('[data-address-method]');
        const addressResult = document.querySelector('[data-checkout-address-result]');
        let isAddressSaving = false;
        let revealAddressErrors = false;

        const formatAmount = (cents) => (cents / 100).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        const formatAddress = (address) => [
            address.city,
            address.street ? `ул. ${address.street}` : '',
            address.house ? `д. ${address.house}` : '',
            address.apartment ? `кв. ${address.apartment}` : '',
            address.entrance ? `подъезд ${address.entrance}` : '',
            address.floor ? `этаж ${address.floor}` : '',
        ].filter(Boolean).join(', ');

        const getGuestAddress = () => Object.fromEntries(
            guestAddressFields.map(field => [field.dataset.guestAddressField, field.value.trim()])
        );

        const updateAddressModalSave = () => {
            if (!addressModalForm || !addressModalSave) return;

            const requiredFields = [...addressModalForm.querySelectorAll('[data-address-required]')];
            requiredFields.forEach(field => {
                const showError = !field.validity.valid
                    && (revealAddressErrors || field.dataset.addressTouched === 'true');
                field.closest('[data-address-input-wrap]')?.classList.toggle('is-invalid', showError);
            });

            addressModalSave.disabled = !addressModalForm.checkValidity() || isAddressSaving;
            addressModalSave.classList.toggle('cursor-not-allowed', addressModalSave.disabled);
            addressModalSave.classList.toggle('border-[#bdbbbc]', addressModalSave.disabled);
            addressModalSave.classList.toggle('bg-[#bdbbbc]', addressModalSave.disabled);
            addressModalSave.classList.toggle('cursor-pointer', !addressModalSave.disabled);
            addressModalSave.classList.toggle('border-[#dc092e]', !addressModalSave.disabled);
            addressModalSave.classList.toggle('bg-[#dc092e]', !addressModalSave.disabled);
        };

        const openAddressModal = (address = null) => {
            if (!addressModalForm || !addressModal) return;

            addressModalForm.reset();
            addressModalForm.action = addressModalForm.dataset.storeUrl;
            addressModalMethod.value = '';
            revealAddressErrors = false;
            addressModalForm.querySelectorAll('[data-address-required], [data-address-optional]').forEach(field => {
                field.setCustomValidity('');
                field.removeAttribute('aria-invalid');
                delete field.dataset.addressTouched;
                field.closest('[data-address-input-wrap]')?.classList.remove('is-invalid');
            });

            if (address) {
                Object.entries(address).forEach(([name, value]) => {
                    const field = addressModalForm.elements.namedItem(name);
                    if (field instanceof HTMLInputElement) field.value = value || '';
                });
            }

            if (addressModalDefaultCheckbox) addressModalDefaultCheckbox.checked = false;
            if (addressModalDefaultValue) addressModalDefaultValue.value = '0';
            updateAddressModalSave();
            addressModal.classList.remove('hidden');
            addressModal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            addressModal.querySelector('[name="city"]')?.focus();
        };

        const closeAddressModal = (force = false) => {
            if (!addressModal || (isAddressSaving && !force)) return;
            addressModal.classList.add('hidden');
            addressModal.classList.remove('flex');
            document.body.classList.toggle(
                'overflow-hidden',
                Boolean(addressResult && !addressResult.classList.contains('hidden'))
            );
        };

        const showAddressResult = (message) => {
            const messageElement = addressResult?.querySelector('[data-checkout-address-result-message]');
            if (messageElement) messageElement.textContent = message;
            addressResult?.classList.remove('hidden');
            addressResult?.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            addressResult?.querySelector('[data-checkout-address-result-close]')?.focus();
        };

        const closeAddressResult = () => {
            if (!addressResult) return;
            addressResult.classList.add('hidden');
            addressResult.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            addAddressButton?.focus();
        };

        const updateAddressSelection = (address) => {
            if (addressSelect) {
                const option = new Option(address.full_address, address.id, true, true);
                addressSelect.add(option);
                addressSelect.value = String(address.id);
                const addressSection = addressSelect.closest('[data-saved-address-section]');
                if (addressSection) addressSection.hidden = false;
            } else {
                const guestAddress = {
                    city: address.city,
                    street: address.street,
                    house: address.house,
                    apartment: address.apartment,
                    entrance: address.entrance,
                    floor: address.floor,
                };
                guestAddressFields.forEach(field => {
                    field.value = guestAddress[field.dataset.guestAddressField] || '';
                });
                if (guestAddressText) guestAddressText.textContent = formatAddress(guestAddress);
                if (guestAddressPrompt) guestAddressPrompt.hidden = true;
                if (guestAddressDisplay) guestAddressDisplay.hidden = false;
                const label = addAddressButton?.querySelector('[data-add-address-label]');
                if (label) label.textContent = 'Изменить адрес';
            }

            if (addressError) addressError.classList.add('hidden');
            updateCheckoutSummary();
        };

        const updateCheckoutSummary = () => {
            const selectedDelivery = deliveryMethods.find((method) => method.checked);
            const isCourier = selectedDelivery?.value === 'courier';

            if (courierAddresses) {
                courierAddresses.hidden = !isCourier;
            }
            if (addressSelect) {
                const addressSection = addressSelect.closest('[data-saved-address-section]');
                addressSelect.disabled = !isCourier || Boolean(addressSection?.hidden);
            }

            if (deliveryLabel) {
                deliveryLabel.textContent = isCourier
                    ? 'Доставка курьером по указанному адресу'
                    : 'Самовывоз из пункта выдачи';
            }
            if (deliveryPrice) {
                const feeCents = isCourier ? courierFeeCents : 0;
                deliveryPrice.innerHTML = feeCents === 0
                    ? 'Бесплатно'
                    : `<span class="whitespace-nowrap">${formatAmount(feeCents)}<i class="nbrb-icon">BYN</i></span>`;
            }
            if (total) {
                total.innerHTML = `${formatAmount(goodsTotalCents + (isCourier ? courierFeeCents : 0))}<i class="nbrb-icon">BYN</i>`;
            }

            const selectedPayment = paymentMethods.find((method) => method.checked);
            if (selectedPayment && paymentSummary) {
                paymentSummary.textContent = selectedPayment.dataset.paymentSummary || '';
            }
        };

        checkoutForm.addEventListener('change', updateCheckoutSummary);
        checkoutForm.addEventListener('submit', event => {
            const isCourier = checkoutForm.querySelector('[data-delivery-method]:checked')?.value === 'courier';
            if (!isCourier) return;

            const hasAddress = addressSelect
                ? Boolean(addressSelect.value)
                : guestAddressFields.length > 0
                    && ['city', 'street', 'house'].every(key => Boolean(getGuestAddress()[key]));
            if (hasAddress) {
                if (addressError) addressError.classList.add('hidden');
                return;
            }

            event.preventDefault();
            addressError?.classList.remove('hidden');
            if (addressSelect && !addressSelect.closest('[data-saved-address-section]')?.hidden) {
                addressSelect.focus();
            } else {
                addAddressButton?.focus();
            }
        });

        addressModalForm?.querySelectorAll('[data-address-required], [data-address-optional]').forEach(field => {
            field.addEventListener('focus', () => {
                if (field.hasAttribute('data-address-optional')) revealAddressErrors = true;
                updateAddressModalSave();
            });
            field.addEventListener('blur', () => {
                if (field.hasAttribute('data-address-required')) field.dataset.addressTouched = 'true';
                updateAddressModalSave();
            });
            field.addEventListener('input', () => {
                field.setCustomValidity('');
                field.removeAttribute('aria-invalid');
                updateAddressModalSave();
            });
        });
        addressModalDefaultCheckbox?.addEventListener('change', () => {
            if (addressModalDefaultValue) addressModalDefaultValue.value = addressModalDefaultCheckbox.checked ? '1' : '0';
        });

        document.addEventListener('click', event => {
            if (event.target.closest('[data-checkout-add-address]')) {
                openAddressModal();
                return;
            }
            if (event.target.closest('[data-guest-address-edit]')) {
                openAddressModal(getGuestAddress());
                return;
            }
            if (event.target.closest('[data-address-modal-close]') || event.target === addressModal) {
                closeAddressModal();
                return;
            }
            if (event.target.closest('[data-checkout-address-result-close]') || event.target === addressResult) {
                closeAddressResult();
            }
        });

        addressModalForm?.addEventListener('submit', async event => {
            event.preventDefault();
            if (isAddressSaving || !addressModalForm.checkValidity()) return;

            const formAddress = Object.fromEntries(
                [...addressModalForm.querySelectorAll('[data-address-required], [data-address-optional]')]
                    .map(field => [field.name, field.value.trim()])
            );
            isAddressSaving = true;
            updateAddressModalSave();

            try {
                if (addressModalForm.dataset.addressCanPersist === 'true') {
                    addressModalDefaultValue.value = addressModalDefaultCheckbox?.checked ? '1' : '0';
                    const response = await fetch(addressModalForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: new FormData(addressModalForm),
                    });
                    const contentType = response.headers.get('content-type') || '';
                    if (!contentType.includes('application/json')) {
                        throw new Error('Сервер вернул неожиданный ответ. Повторите попытку.');
                    }

                    const payload = await response.json();
                    if (!response.ok) {
                        if (response.status === 422) {
                            revealAddressErrors = true;
                            Object.keys(payload.errors || {}).forEach(name => {
                                const field = addressModalForm.elements.namedItem(name);
                                if (!(field instanceof HTMLInputElement)) return;
                                field.setCustomValidity(' ');
                                field.setAttribute('aria-invalid', 'true');
                                field.closest('[data-address-input-wrap]')?.classList.add('is-invalid');
                            });
                            return;
                        }
                        throw new Error(payload.message || 'Не удалось сохранить адрес.');
                    }
                    if (!payload.created_address) {
                        throw new Error('Адрес сохранён, но сервер не вернул данные для выбора.');
                    }

                    updateAddressSelection(payload.created_address);
                    closeAddressModal(true);
                    showAddressResult(payload.message || 'Данные успешно обновлены');
                } else {
                    const guestAddress = {
                        city: formAddress.city,
                        street: formAddress.street,
                        house: formAddress.house,
                        apartment: formAddress.apartment,
                        entrance: formAddress.entrance,
                        floor: formAddress.floor,
                    };
                    updateAddressSelection({
                        ...guestAddress,
                        full_address: formatAddress(guestAddress),
                    });
                    closeAddressModal(true);
                    showAddressResult('Данные успешно обновлены');
                }
            } catch (error) {
                closeAddressModal(true);
                showAddressResult(error.message || 'Не удалось сохранить адрес.');
            } finally {
                isAddressSaving = false;
                updateAddressModalSave();
            }
        });

        addressModal?.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeAddressModal();
        });
        addressResult?.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeAddressResult();
        });

        if (addressModalForm) {
            addressModalForm.dataset.storeUrl = addressModalForm.action;
            updateAddressModalSave();
        }
        if (guestAddressFields.length > 0) {
            const existingGuestAddress = getGuestAddress();
            if (existingGuestAddress.city && existingGuestAddress.street && existingGuestAddress.house) {
                updateAddressSelection({
                    ...existingGuestAddress,
                    full_address: formatAddress(existingGuestAddress),
                });
            }
        }
        updateCheckoutSummary();
    }

    // Длительность показа flash-сообщения в миллисекундах.
    // Чтобы изменить время, поменяйте значение 4000 (например, 6000 = 6 секунд).
    const flashMessageDuration = 4000;

    /*
     * Единая логика flash-сообщений layout: пользователь может закрыть
     * сообщение вручную, а если этого не сделал — оно исчезает автоматически.
     */
    document.querySelectorAll('[data-flash-message]').forEach((message) => {
        setupFlashMessage(message);
    });

    {
        const profileForm = document.querySelector('[data-profile-personal-form]');
        const profileSaveButton = profileForm?.querySelector('[data-profile-save]');
        const profileError = profileForm?.querySelector('[data-profile-form-error]');
        const profileSuccessModal = document.querySelector('[data-profile-success-modal]');
        const profileCalendar = document.querySelector('[data-birthday-calendar]');
        const contactModals = [...document.querySelectorAll('[data-contact-modal]')];
        const emailChangeCodeModal = document.querySelector('[data-email-change-code-modal]');
        const emailChangeSuccessModal = document.querySelector('[data-email-change-success-modal]');
        const phoneChangeCodeModal = document.querySelector('[data-phone-change-code-modal]');
        const phoneChangeSuccessModal = document.querySelector('[data-phone-change-success-modal]');
        const profileModals = [
            ...contactModals,
            emailChangeCodeModal,
            emailChangeSuccessModal,
            phoneChangeCodeModal,
            phoneChangeSuccessModal,
            profileSuccessModal,
        ].filter(Boolean);
        const birthdayInput = profileForm?.querySelector('[data-birthday-input]');
        const birthdayClearButton = profileForm?.querySelector('[data-birthday-clear]');
        const tabLinks = [...document.querySelectorAll('[data-profile-tab]')];
        const tabPanels = [...document.querySelectorAll('[data-profile-panel]')];
        const breadcrumbLabel = document.querySelector('[data-profile-breadcrumb]');
        const monthLabel = profileCalendar?.querySelector('[data-calendar-month]');
        const yearLabel = profileCalendar?.querySelector('[data-calendar-year]');
        const calendarContent = profileCalendar?.querySelector('[data-calendar-content]');
        const calendarStopIcon = profileCalendar?.querySelector('[data-calendar-stop-icon]');
        let calendarMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
        let calendarMode = 'days';
        let initialProfileState = null;

        const setContactSubmitState = (form, isValid, targetButton = null) => {
            const button = targetButton || form?.querySelector('[data-contact-submit]');
            if (!button) return;

            button.disabled = !isValid;
            button.classList.toggle('cursor-not-allowed', !isValid);
            button.classList.toggle('border-[#bdbbbc]', !isValid);
            button.classList.toggle('bg-[#bdbbbc]', !isValid);
            button.classList.toggle('cursor-pointer', isValid);
            button.classList.toggle('border-[#dc092e]', isValid);
            button.classList.toggle('bg-[#dc092e]', isValid);
        };

        const reviewFilterNav = document.querySelector('[data-review-filter-nav]');
        const reviewFilterResults = document.querySelector('[data-review-filter-results]');
        const reviewSortSelect = document.querySelector('#review-sort');
        const reviewSortForm = document.querySelector('#review-sort-form');
        const reviewSortFilter = reviewSortForm?.querySelector('[data-review-sort-filter]');
        let reviewFilterRequest = null;

        const loadReviewFilter = async (url, updateHistory = false) => {
            if (!reviewFilterNav || !reviewFilterResults) return;

            reviewFilterRequest?.abort();
            const controller = new AbortController();
            reviewFilterRequest = controller;
            reviewFilterNav.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal: controller.signal,
                });
                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    throw new Error('Сервер вернул неожиданный ответ при загрузке отзывов.');
                }

                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload.message || 'Не удалось загрузить отзывы.');
                }

                reviewFilterResults.innerHTML = payload.html;
                if (reviewSortSelect && payload.sort) {
                    reviewSortSelect.value = payload.sort;
                }
                if (reviewSortFilter && payload.filter) {
                    reviewSortFilter.value = payload.filter;
                }
                reviewFilterNav.querySelectorAll('[data-review-filter]').forEach(link => {
                    const isActive = link.dataset.reviewFilter === payload.filter;
                    if (isActive) {
                        link.setAttribute('aria-current', 'page');
                    } else {
                        link.removeAttribute('aria-current');
                    }
                    link.classList.add('rounded-[4px]');
                    link.classList.remove('rounded-[10px]');
                    link.classList.toggle('border-black', isActive);
                    link.classList.toggle('bg-white', isActive);
                    link.classList.toggle('border-[#f4f4f4]', !isActive);
                    link.classList.toggle('bg-[#f4f4f4]', !isActive);
                    link.classList.toggle('hover:border-gray-200', !isActive);
                    link.classList.toggle('hover:bg-white', !isActive);
                    link.classList.toggle('hover:shadow-[0_4px_12px_rgba(0,0,0,0.12)]', !isActive);
                    const count = link.querySelector('[data-review-filter-count]');
                    if (count) {
                        const filterCount = Number(payload.counts[link.dataset.reviewFilter] ?? 0);
                        count.textContent = String(filterCount);
                        link.parentElement?.classList.toggle('hidden', filterCount === 0);
                    }
                });

                const canonicalUrl = new URL(url);
                const requestedFilter = canonicalUrl.searchParams.get('filter');
                canonicalUrl.searchParams.set('filter', payload.filter);
                if (payload.sort) {
                    canonicalUrl.searchParams.set('sort', payload.sort);
                }
                if (requestedFilter !== payload.filter) {
                    canonicalUrl.searchParams.delete('page');
                }

                if (updateHistory) {
                    window.history.pushState({reviewFilter: payload.filter}, '', canonicalUrl);
                } else if (canonicalUrl.href !== window.location.href) {
                    window.history.replaceState({reviewFilter: payload.filter}, '', canonicalUrl);
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    window.alert(error.message || 'Не удалось загрузить отзывы.');
                }
            } finally {
                if (reviewFilterRequest === controller) {
                    reviewFilterNav.removeAttribute('aria-busy');
                }
            }
        };

        reviewFilterNav?.addEventListener('click', event => {
            const link = event.target.closest('[data-review-filter]');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

            event.preventDefault();
            loadReviewFilter(link.href, true);
        });

        reviewFilterResults?.addEventListener('click', event => {
            const link = event.target.closest('[data-review-pagination] a');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

            event.preventDefault();
            loadReviewFilter(link.href, true);
        });

        reviewSortSelect?.addEventListener('change', () => reviewSortForm?.requestSubmit());

        reviewSortForm?.addEventListener('submit', event => {
            event.preventDefault();
            if (!reviewSortSelect) return;

            const url = new URL(window.location.href);
            url.searchParams.set('sort', reviewSortSelect.value);
            if (reviewSortFilter?.value) {
                url.searchParams.set('filter', reviewSortFilter.value);
            }
            url.searchParams.delete('page');

            window.location.assign(url.toString());
        });

        if (reviewFilterNav) {
            window.addEventListener('popstate', () => {
                if (window.location.pathname === new URL(reviewFilterNav.querySelector('a').href).pathname) {
                    loadReviewFilter(window.location.href);
                }
            });
        }

        const adminReplyModal = document.querySelector('[data-admin-reply-modal]');
        const adminReplyForm = adminReplyModal?.querySelector('[data-admin-reply-form]');
        const adminReplyTitle = adminReplyModal?.querySelector('[data-admin-reply-title]');
        const adminReplyMethod = adminReplyModal?.querySelector('[data-admin-reply-method]');
        const adminReplyBody = adminReplyModal?.querySelector('[data-admin-reply-body]');
        const closeAdminReplyModal = () => {
            if (!adminReplyModal) return;
            adminReplyModal.classList.add('hidden');
            adminReplyModal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        };

        document.addEventListener('click', event => {
            const trigger = event.target.closest('[data-admin-reply-trigger]');
            if (trigger && adminReplyModal && adminReplyForm && adminReplyTitle && adminReplyMethod && adminReplyBody) {
                adminReplyForm.action = trigger.dataset.formAction;
                adminReplyMethod.value = trigger.dataset.formMethod || 'POST';
                adminReplyBody.value = trigger.dataset.replyBody || '';
                adminReplyTitle.textContent = adminReplyMethod.value === 'PUT'
                    ? 'Редактировать ответ на отзыв'
                    : 'Ответ на отзыв';
                adminReplyModal.classList.remove('hidden');
                adminReplyModal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                adminReplyBody.focus();
                return;
            }

            if (adminReplyModal && (event.target === adminReplyModal
                || event.target.closest('[data-admin-reply-close]'))) {
                closeAdminReplyModal();
            }
        });

        adminReplyModal?.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeAdminReplyModal();
        });

        const formatPhone = value => {
            let digits = value.replace(/\D/g, '');
            if (digits.startsWith('375')) digits = digits.slice(3);
            digits = digits.slice(0, 9);
            if (!digits) return '';

            let formatted = `+375 (${digits.slice(0, 2)}`;
            if (digits.length >= 2) formatted += ')';
            if (digits.length > 2) formatted += ` ${digits.slice(2, 5)}`;
            if (digits.length > 5) formatted += `-${digits.slice(5, 7)}`;
            if (digits.length > 7) formatted += `-${digits.slice(7, 9)}`;
            return formatted;
        };

        const phonePattern = /^\+375 \(\d{2}\) \d{3}-\d{2}-\d{2}$/;
        const emailPattern = /^[^@\s]+@[^@\s]+\.[^@\s]+$/;

        const updateProfileModalScrollLock = () => {
            document.body.classList.toggle(
                'overflow-hidden',
                profileModals.some(modal => !modal.classList.contains('hidden')),
            );
        };

        const setModalVisibility = (modal, isVisible) => {
            if (!modal) return;
            if (isVisible) {
                profileModals.forEach(otherModal => {
                    if (otherModal === modal) return;
                    otherModal.classList.add('hidden');
                    otherModal.classList.remove('flex');
                    otherModal.setAttribute('aria-hidden', 'true');
                });
            }
            modal.classList.toggle('hidden', !isVisible);
            modal.classList.toggle('flex', isVisible);
            modal.setAttribute('aria-hidden', isVisible ? 'false' : 'true');
            updateProfileModalScrollLock();
        };

        contactModals.forEach(modal => {
            const type = modal.dataset.contactModal;
            const form = modal.querySelector(`[data-contact-form="${type}"]`);
            const input = form?.querySelector(`[data-contact-input="${type}"]`);
            if (!form || !input) return;
            const errorMessage = form.querySelector(`[data-contact-error="${type}"]`);
            let serverInvalid = input.dataset.serverInvalid === 'true';
            let touched = serverInvalid;

            const updateContactInputState = () => {
                if (type === 'phone') {
                    const isValid = phonePattern.test(input.value);
                    const isInvalid = serverInvalid || (touched && !isValid);
                    input.classList.toggle('bg-[#e8f0fe]', isValid && !serverInvalid);
                    input.classList.toggle('bg-white', !isValid || serverInvalid);
                    input.classList.toggle('border-[#dc092e]', isInvalid && !input.matches(':focus'));
                    input.setAttribute('aria-invalid', isInvalid ? 'true' : 'false');
                    setContactSubmitState(form, isValid && !serverInvalid);
                    return;
                }

                const isValid = input.validity.valid && emailPattern.test(input.value);
                const isInvalid = serverInvalid || (touched && !isValid);
                input.classList.toggle('bg-[#e8f0fe]', isValid && !serverInvalid);
                input.classList.toggle('bg-white', !isValid || serverInvalid);
                input.classList.toggle('border-[#dc092e]', isInvalid && !input.matches(':focus'));
                input.setAttribute('aria-invalid', isInvalid ? 'true' : 'false');
                setContactSubmitState(form, isValid && !serverInvalid);
            };

            if (type === 'phone') {
                input.value = formatPhone(input.value);
                input.addEventListener('input', () => {
                    input.value = formatPhone(input.value);
                    input.setSelectionRange(input.value.length, input.value.length);
                    if (serverInvalid) {
                        serverInvalid = false;
                        input.dataset.serverInvalid = 'false';
                        if (errorMessage) {
                            errorMessage.textContent = '';
                            errorMessage.classList.add('hidden');
                        }
                    }
                    touched = true;
                    updateContactInputState();
                });
                input.addEventListener('focus', () => {
                    touched = true;
                    input.classList.remove('border-[#dc092e]');
                });
                input.addEventListener('blur', () => {
                    touched = true;
                    updateContactInputState();
                });
            } else {
                input.addEventListener('focus', () => {
                    touched = true;
                    input.classList.remove('border-[#dc092e]');
                });
                input.addEventListener('blur', () => {
                    touched = true;
                    updateContactInputState();
                });
                input.addEventListener('input', () => {
                    if (serverInvalid) {
                        serverInvalid = false;
                        input.dataset.serverInvalid = 'false';
                        if (errorMessage) {
                            errorMessage.textContent = '';
                            errorMessage.classList.add('hidden');
                        }
                    }
                    touched = true;
                    updateContactInputState();
                });
            }
            input.addEventListener('change', updateContactInputState);
            updateContactInputState();

            if (type === 'phone' || type === 'email') {
                form.addEventListener('submit', event => {
                    const pendingValue = type === 'phone'
                        ? phoneChangeCodeModal?.dataset.resendPhone || ''
                        : emailChangeCodeModal?.dataset.resendEmail || '';
                    const normalizeValue = value => type === 'phone'
                        ? value.replace(/\D/g, '')
                        : value.trim().toLowerCase();
                    if (!pendingValue || normalizeValue(input.value) !== normalizeValue(pendingValue)) return;

                    event.preventDefault();
                    setModalVisibility(type === 'phone' ? phoneChangeCodeModal : emailChangeCodeModal, true);
                });
            }

            const cancelContactFlow = () => {
                const cancelForm = document.querySelector(`[data-cancel-contact-form="${type}"]`);
                if (cancelForm) {
                    cancelForm.requestSubmit();
                    return;
                }

                setModalVisibility(modal, false);
            };

            modal.addEventListener('click', event => {
                if (event.target === modal) cancelContactFlow();
            });

            if (modal.dataset.openOnLoad === 'true') {
                setModalVisibility(modal, true);
                input.focus();
            }
        });

        const openContactModal = (type, value) => {
            const modal = contactModals.find(item => item.dataset.contactModal === type);
            if (!modal) return;

            if (type === 'email' && typeof value === 'string') {
                const input = modal.querySelector('[data-contact-input="email"]');
                if (input) {
                    input.value = value;
                    input.dispatchEvent(new Event('input', {bubbles: true}));
                }
            }

            setModalVisibility(emailChangeCodeModal, false);
            setModalVisibility(phoneChangeCodeModal, false);
            setModalVisibility(modal, true);
            modal.querySelector('input')?.focus();
        };

        document.querySelectorAll('[data-open-contact-modal]').forEach(button => {
            button.addEventListener('click', () => {
                openContactModal(button.dataset.openContactModal);
            });
        });

        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            if (phoneChangeSuccessModal && !phoneChangeSuccessModal.classList.contains('hidden')) {
                phoneChangeSuccessModal.querySelector('[data-phone-change-success-close]')?.click();
                return;
            }
            if (emailChangeSuccessModal && !emailChangeSuccessModal.classList.contains('hidden')) {
                emailChangeSuccessModal.querySelector('[data-email-change-success-close]')?.click();
                return;
            }
            if (phoneChangeCodeModal && !phoneChangeCodeModal.classList.contains('hidden')) {
                phoneChangeCodeModal.querySelector('[data-phone-change-code-close]')?.click();
                return;
            }
            if (emailChangeCodeModal && !emailChangeCodeModal.classList.contains('hidden')) {
                emailChangeCodeModal.querySelector('[data-email-change-code-close]')?.click();
                return;
            }
            const activeModal = contactModals.find(modal => !modal.classList.contains('hidden'));
            activeModal?.querySelector('[data-contact-modal-close]')?.click();
        });

        const setupCodeModal = ({
            modal,
            formSelector,
            inputSelector,
            submitSelector,
            errorSelector,
            wrapSelector,
            countdownSelector,
            countdownValueSelector,
            resendSelector,
            editSelector,
            attemptsExhausted,
            resendAtAttribute,
            editType,
        }) => {
            if (!modal) return;

            const codeForm = modal.querySelector(formSelector);
            const codeInput = modal.querySelector(inputSelector);
            const codeSubmit = modal.querySelector(submitSelector);
            const codeError = modal.querySelector(errorSelector);
            const codeWrap = modal.querySelector(wrapSelector);
            const countdown = modal.querySelector(countdownSelector);
            const countdownValue = modal.querySelector(countdownValueSelector);
            const resendLink = modal.querySelector(resendSelector);
            let hasCodeError = Boolean(codeError?.textContent.trim());

            const updateCodeVisualState = () => {
                if (!codeInput || !codeWrap) return;

                const isFocused = document.activeElement === codeInput;
                codeWrap.classList.remove(
                    'border-b',
                    'border-[#bdbcbd]',
                    'border-b-[#dc092e]',
                    'border-[#dc092e]',
                    'border-[#231f20]',
                    'rounded-[10px]',
                );

                if (hasCodeError && isFocused) {
                    codeWrap.classList.add('border', 'border-[#231f20]', 'rounded-[10px]');
                } else if (hasCodeError) {
                    codeWrap.classList.add('border-b', 'border-b-[#dc092e]');
                } else {
                    codeWrap.classList.add('border-b', 'border-[#bdbcbd]');
                }

                codeInput.classList.toggle('text-[#dc092e]', hasCodeError);
                codeInput.setAttribute('aria-invalid', hasCodeError ? 'true' : 'false');
                if (codeError) codeError.classList.toggle('hidden', !hasCodeError);
            };

            const updateCodeSubmitState = () => {
                if (!codeInput || !codeSubmit) return;
                const isValid = /^\d{4}$/.test(codeInput.value) && !attemptsExhausted;
                setContactSubmitState(codeForm, isValid, codeSubmit);
            };

            if (codeInput) {
                codeInput.addEventListener('input', () => {
                    codeInput.value = codeInput.value.replace(/\D/g, '').slice(0, 4);
                    if (hasCodeError) {
                        hasCodeError = false;
                        if (codeError) codeError.textContent = '';
                    }
                    updateCodeVisualState();
                    updateCodeSubmitState();
                    updateResendCountdown();
                });
                codeInput.addEventListener('focus', updateCodeVisualState);
                codeInput.addEventListener('blur', updateCodeVisualState);
            }

            codeForm?.addEventListener('submit', event => {
                if (/^\d{4}$/.test(codeInput?.value || '') && !attemptsExhausted) return;
                event.preventDefault();
                if (!hasCodeError && !attemptsExhausted) {
                    hasCodeError = true;
                    if (codeError) codeError.textContent = 'Код должен состоять из 4 цифр.';
                }
                updateCodeVisualState();
                updateCodeSubmitState();
            });

            const updateResendCountdown = () => {
                const resendAt = Number(modal.dataset[resendAtAttribute] || 0);
                const secondsLeft = Math.max(0, Math.ceil(resendAt - Date.now() / 1000));
                const minutes = String(Math.floor(secondsLeft / 60)).padStart(2, '0');
                const seconds = String(secondsLeft % 60).padStart(2, '0');
                const canRequestNewCode = secondsLeft === 0;

                if (countdownValue) countdownValue.textContent = `${minutes}:${seconds}`;
                countdown?.classList.toggle('hidden', secondsLeft === 0 || canRequestNewCode);
                resendLink?.classList.toggle('hidden', !canRequestNewCode);
            };

            modal.querySelector(editSelector)?.addEventListener('click', () => {
                openContactModal(editType, modal.dataset[editType === 'email' ? 'resendEmail' : 'resendPhone'] || '');
            });

            const cancelCodeFlow = () => {
                const cancelForm = document.querySelector(`[data-cancel-contact-form="${editType}"]`);
                if (cancelForm) {
                    cancelForm.requestSubmit();
                    return;
                }

                setModalVisibility(modal, false);
            };
            modal.addEventListener('click', event => {
                if (event.target === modal) cancelCodeFlow();
            });

            updateCodeVisualState();
            updateCodeSubmitState();
            updateResendCountdown();
            window.setInterval(updateResendCountdown, 1000);

            if (modal.dataset.openOnLoad === 'true') {
                setModalVisibility(modal, true);
                if (!hasCodeError && !attemptsExhausted) codeInput?.focus();
                updateCodeVisualState();
            }
        };

        setupCodeModal({
            modal: emailChangeCodeModal,
            formSelector: '#email-change-verify-form',
            inputSelector: '[data-email-change-code]',
            submitSelector: '[data-email-code-submit]',
            errorSelector: '[data-email-code-error]',
            wrapSelector: '[data-email-code-wrap]',
            countdownSelector: '[data-email-code-countdown]',
            countdownValueSelector: '[data-email-code-countdown-value]',
            resendSelector: '[data-email-code-resend]',
            editSelector: '[data-email-change-edit]',
            attemptsExhausted: emailChangeCodeModal?.dataset.attemptsExhausted === 'true',
            resendAtAttribute: 'resendAt',
            editType: 'email',
        });

        setupCodeModal({
            modal: phoneChangeCodeModal,
            formSelector: '#phone-change-verify-form',
            inputSelector: '[data-phone-change-code]',
            submitSelector: '[data-phone-code-submit]',
            errorSelector: '[data-phone-code-error]',
            wrapSelector: '[data-phone-code-wrap]',
            countdownSelector: '[data-phone-code-countdown]',
            countdownValueSelector: '[data-phone-code-countdown-value]',
            resendSelector: '[data-phone-code-resend]',
            editSelector: '[data-phone-change-edit]',
            attemptsExhausted: phoneChangeCodeModal?.dataset.attemptsExhausted === 'true',
            resendAtAttribute: 'resendAt',
            editType: 'phone',
        });

        if (emailChangeSuccessModal) {
            const closeSuccessModal = () => setModalVisibility(emailChangeSuccessModal, false);
            emailChangeSuccessModal.querySelectorAll('[data-email-change-success-close]')
                .forEach(button => button.addEventListener('click', closeSuccessModal));
            emailChangeSuccessModal.addEventListener('click', event => {
                if (event.target === emailChangeSuccessModal) closeSuccessModal();
            });

            if (!emailChangeSuccessModal.classList.contains('hidden')) {
                setModalVisibility(emailChangeSuccessModal, true);
            }

            if (phoneChangeSuccessModal) {
                const closeSuccessModal = () => setModalVisibility(phoneChangeSuccessModal, false);
                phoneChangeSuccessModal.querySelectorAll('[data-phone-change-success-close]')
                    .forEach(button => button.addEventListener('click', closeSuccessModal));
                phoneChangeSuccessModal.addEventListener('click', event => {
                    if (event.target === phoneChangeSuccessModal) closeSuccessModal();
                });

                if (!phoneChangeSuccessModal.classList.contains('hidden')) {
                    setModalVisibility(phoneChangeSuccessModal, true);
                }
            }
        }

        const getProfileState = () => {
            if (!profileForm) return {};

            const data = new FormData(profileForm);
            return {
                name: String(data.get('name') || ''),
                last_name: String(data.get('last_name') || ''),
                gender: String(data.get('gender') || ''),
                birth_date: String(data.get('birth_date') || ''),
            };
        };

        const updateProfileSaveState = () => {
            if (!profileForm || !profileSaveButton) return;

            const isDirty = JSON.stringify(getProfileState()) !== JSON.stringify(initialProfileState);
            const name = profileForm.querySelector('[name="name"]');
            const lastName = profileForm.querySelector('[name="last_name"]');
            const isValid = Boolean(name?.value.trim())
                && (name?.value.length || 0) <= 60
                && (lastName?.value.length || 0) <= 60;
            const isEnabled = isDirty && isValid;

            profileSaveButton.disabled = !isEnabled;
            profileSaveButton.classList.toggle('cursor-not-allowed', !isEnabled);
            profileSaveButton.classList.toggle('border-[#bdbbbc]', !isEnabled);
            profileSaveButton.classList.toggle('bg-[#bdbbbc]', !isEnabled);
            profileSaveButton.classList.toggle('cursor-pointer', isEnabled);
            profileSaveButton.classList.toggle('border-[#DC092E]', isEnabled);
            profileSaveButton.classList.toggle('bg-[#DC092E]', isEnabled);
        };

        const showProfileError = message => {
            if (!profileError) return;
            profileError.textContent = message;
            profileError.classList.toggle('hidden', !message);
        };

        const setProfileTab = (tab, updateUrl = true) => {
            const activePanel = tabPanels.find(panel => panel.dataset.profilePanel === tab)
                || tabPanels.find(panel => panel.dataset.profilePanel === 'personal');
            const activeTab = activePanel?.dataset.profilePanel || 'personal';

            tabPanels.forEach(panel => panel.classList.toggle('hidden', panel !== activePanel));
            tabLinks.forEach(link => {
                const isActive = link.dataset.profileTab === activeTab;
                link.classList.toggle('bg-[#f4f4f4]', isActive);
                link.classList.toggle('before:absolute', isActive);
                link.classList.toggle('before:inset-y-0', isActive);
                link.classList.toggle('before:left-0', isActive);
                link.classList.toggle('before:w-1', isActive);
                link.classList.toggle('before:bg-[#dc092e]', isActive);
                if (isActive) link.setAttribute('aria-current', 'page');
                else link.removeAttribute('aria-current');
            });

            const activeLink = tabLinks.find(link => link.dataset.profileTab === activeTab);
            if (breadcrumbLabel && activeLink) breadcrumbLabel.textContent = activeLink.textContent.trim();

            if (updateUrl) {
                const url = activeTab === 'personal'
                    ? window.location.pathname
                    : `${window.location.pathname}#${activeTab}`;
                window.history.pushState({profileTab: activeTab}, '', url);
            }
        };

        tabLinks.forEach(link => {
            link.addEventListener('click', event => {
                event.preventDefault();
                setProfileTab(link.dataset.profileTab);
            });
        });

        if (tabPanels.length) {
            setProfileTab(window.location.hash.slice(1) || 'personal', false);
            window.addEventListener('popstate', () => {
                setProfileTab(window.location.hash.slice(1) || 'personal', false);
            });
        }

        if (profileForm && profileSaveButton) {
            initialProfileState = getProfileState();
            updateProfileSaveState();

            profileForm.querySelectorAll('[data-profile-editable]').forEach(field => {
                const isProfileTextField = ['name', 'last_name'].includes(field.name);
                const isFieldValid = () => field.name === 'name'
                    ? Boolean(field.value.trim()) && field.value.length <= 60
                    : field.value.length <= 60;
                const updateFieldBorder = () => {
                    if (!isProfileTextField) return;
                    const isInvalid = field.dataset.profileServerInvalid === 'true'
                        || (field.dataset.profileTouched === 'true' && !isFieldValid());
                    field.classList.toggle('border-[#dc092e]', isInvalid && !field.matches(':focus'));
                    field.setAttribute('aria-invalid', isInvalid ? 'true' : 'false');
                };

                const onFieldChange = () => {
                    showProfileError('');
                    const fieldError = profileForm.querySelector(`[data-profile-field-error="${field.name}"]`);
                    if (fieldError) {
                        fieldError.textContent = '';
                        fieldError.classList.add('hidden');
                    }
                    field.dataset.profileServerInvalid = 'false';
                    field.dataset.profileTouched = 'true';
                    updateFieldBorder();
                    updateProfileSaveState();
                };

                if (isProfileTextField) {
                    field.addEventListener('focus', () => {
                        field.dataset.profileTouched = 'true';
                        field.classList.remove('border-[#dc092e]');
                    });
                    field.addEventListener('blur', () => {
                        field.dataset.profileTouched = 'true';
                        updateFieldBorder();
                    });
                    updateFieldBorder();
                }
                field.addEventListener('input', onFieldChange);
                field.addEventListener('change', onFieldChange);
            });

            profileForm.addEventListener('submit', async event => {
                event.preventDefault();
                if (profileSaveButton.disabled) return;

                showProfileError('');
                profileForm.querySelectorAll('[data-profile-field-error]').forEach(error => {
                    error.textContent = '';
                    error.classList.add('hidden');
                });
                profileSaveButton.disabled = true;

                try {
                    const formData = new FormData(profileForm);
                    const birthday = parseBirthday();
                    formData.set('birth_date', birthday
                        ? [
                            birthday.getFullYear(),
                            String(birthday.getMonth() + 1).padStart(2, '0'),
                            String(birthday.getDate()).padStart(2, '0'),
                        ].join('-')
                        : '');

                    const response = await fetch(profileForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        credentials: 'same-origin',
                        body: formData,
                    });
                    const contentType = response.headers.get('content-type') || '';
                    if (!contentType.includes('application/json')) {
                        throw new Error('Сервер вернул неожиданный ответ при сохранении профиля.');
                    }

                    const payload = await response.json();
                    if (!response.ok) {
                        Object.entries(payload.errors || {}).forEach(([field, messages]) => {
                            const fieldError = profileForm.querySelector(`[data-profile-field-error="${field}"]`);
                            if (fieldError) {
                                fieldError.textContent = messages[0];
                                fieldError.classList.remove('hidden');
                            }
                            const invalidField = profileForm.querySelector(`[data-profile-editable][name="${field}"]`);
                            if (invalidField) {
                                invalidField.dataset.profileServerInvalid = 'true';
                                invalidField.dataset.profileTouched = 'true';
                                invalidField.classList.add('border-[#dc092e]');
                                invalidField.setAttribute('aria-invalid', 'true');
                            }
                        });
                        throw new Error(Object.values(payload.errors || {}).flat()[0] || payload.message || 'Не удалось сохранить данные.');
                    }

                    initialProfileState = getProfileState();
                    updateProfileSaveState();
                    profileSuccessModal?.classList.remove('hidden');
                    profileSuccessModal?.classList.add('flex');
                    document.body.classList.add('overflow-hidden');
                    profileSuccessModal?.querySelector('[data-profile-success-close]')?.focus();
                } catch (error) {
                    showProfileError(error.message || 'Не удалось сохранить данные профиля.');
                    updateProfileSaveState();
                }
            });

            const closeProfileSuccess = () => {
                profileSuccessModal.classList.add('hidden');
                profileSuccessModal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
                profileSaveButton.focus();
            };
            profileSuccessModal?.addEventListener('click', event => {
                if (event.target.closest('[data-profile-success-close]') || event.target === profileSuccessModal) {
                    closeProfileSuccess();
                }
            });
            profileSuccessModal?.addEventListener('keydown', event => {
                if (event.key === 'Escape') closeProfileSuccess();
            });
        }

        const parseBirthday = () => {
            const match = birthdayInput?.value.match(/^(\d{2})\.(\d{2})\.(\d{4})$/);
            return match ? new Date(Number(match[3]), Number(match[2]) - 1, Number(match[1])) : null;
        };

        const formatBirthday = date => [
            String(date.getDate()).padStart(2, '0'),
            String(date.getMonth() + 1).padStart(2, '0'),
            date.getFullYear(),
        ].join('.');

        const renderCalendar = () => {
            if (!profileCalendar || !monthLabel || !yearLabel || !calendarContent) return;

            const year = calendarMonth.getFullYear();
            const month = calendarMonth.getMonth();
            const monthNames = ['Янв.', 'Февр.', 'Март', 'Апр.', 'Май', 'Июнь', 'Июль', 'Авг.', 'Сент.', 'Окт.', 'Нояб.', 'Дек.'];
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const currentYear = today.getFullYear();
            const currentMonth = today.getMonth();

            monthLabel.textContent = monthNames[month];
            yearLabel.textContent = String(year);
            monthLabel.setAttribute('aria-label', 'Выбрать месяц');
            yearLabel.setAttribute('aria-label', 'Выбрать год');

            profileCalendar.querySelector('[data-calendar-prev]')?.classList.toggle('invisible', calendarMode !== 'days');
            profileCalendar.querySelector('[data-calendar-next]')?.classList.toggle('invisible', calendarMode !== 'days');
            calendarContent.replaceChildren();

            const addSelectionStyle = (button, isSelected, isCurrent) => {
                if (isSelected) {
                    button.classList.add('border', 'border-[#dc092e]', 'bg-[#dc092e]', 'text-white');
                } else if (isCurrent) {
                    button.classList.add('border', 'border-[#dc092e]', 'text-[#231f20]');
                } else {
                    button.classList.add('text-[#231f20]', 'hover:bg-[#f4f4f4]');
                }
            };

            if (calendarMode === 'months') {
                const monthGrid = document.createElement('div');
                monthGrid.className = 'grid h-full grid-cols-3 grid-rows-4 text-center';

                monthNames.forEach((name, index) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.dataset.calendarMonthOption = String(index);
                    button.textContent = name;
                    button.className = 'mx-auto flex h-[42px] w-full items-center justify-center rounded-[4px] text-[11px] transition-colors';
                    addSelectionStyle(
                        button,
                        index === month,
                        year === currentYear && index === currentMonth
                    );
                    monthGrid.append(button);
                });

                calendarContent.append(monthGrid);
                return;
            }

            if (calendarMode === 'years') {
                const yearGrid = document.createElement('div');
                yearGrid.className = 'relative grid h-full grid-cols-3 content-start overflow-y-auto pb-[110px] text-center';
                yearGrid.dataset.calendarYears = '';

                for (let value = 1900; value <= currentYear; value++) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.dataset.calendarYearOption = String(value);
                    button.textContent = String(value);
                    button.className = 'mx-auto flex h-[26px] w-full items-center justify-center rounded-[4px] text-[11px] transition-colors';
                    addSelectionStyle(button, value === year, value === currentYear);
                    yearGrid.append(button);
                }

                const trailingCells = (3 - ((currentYear - 1900 + 1) % 3)) % 3;
                for (let index = 0; index < trailingCells; index++) {
                    const disabledYear = document.createElement('button');
                    disabledYear.type = 'button';
                    disabledYear.disabled = true;
                    disabledYear.setAttribute('aria-label', `${currentYear + index + 1}, будущий год недоступен`);
                    disabledYear.textContent = String(currentYear + index + 1);
                    disabledYear.className = 'relative mx-auto flex h-[26px] w-full cursor-not-allowed items-center justify-center rounded-[4px] border border-[#e5e5e5] bg-[#f6f6f6] text-[11px] text-[#bdbbbc]';
                    if (calendarStopIcon) {
                        const icon = document.createElement('span');
                        icon.className = 'absolute right-1 flex items-center';
                        icon.append(calendarStopIcon.content.cloneNode(true));
                        disabledYear.append(icon);
                    }
                    yearGrid.append(disabledYear);
                }

                calendarContent.append(yearGrid);
                const selectedYear = yearGrid.querySelector(`[data-calendar-year-option="${year}"]`);
                if (selectedYear) {
                    const selectedRect = selectedYear.getBoundingClientRect();
                    const gridRect = yearGrid.getBoundingClientRect();
                    yearGrid.scrollTop += selectedRect.top - gridRect.top
                        - (yearGrid.clientHeight - selectedYear.offsetHeight) / 2;
                }
                return;
            }

            const weekdays = document.createElement('div');
            weekdays.className = 'mb-1 grid h-5 grid-cols-7 text-center text-[10px] font-semibold text-[#231f20]';
            ['пн', 'вт', 'ср', 'чт', 'пт', 'сб', 'вс'].forEach(day => {
                const label = document.createElement('span');
                label.textContent = day;
                weekdays.append(label);
            });
            calendarContent.append(weekdays);

            const dayGrid = document.createElement('div');
            dayGrid.className = 'grid grid-cols-7 grid-rows-6 text-center';

            const offset = (new Date(year, month, 1).getDay() + 6) % 7;
            const selectedDate = parseBirthday();

            for (let index = 0; index < 42; index++) {
                const date = new Date(year, month, index - offset + 1);
                date.setHours(0, 0, 0, 0);
                const isCurrentMonth = date.getMonth() === month;
                const isSelected = selectedDate
                    && date.getFullYear() === selectedDate.getFullYear()
                    && date.getMonth() === selectedDate.getMonth()
                    && date.getDate() === selectedDate.getDate();
                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.calendarDate = formatBirthday(date);
                button.textContent = String(date.getDate());
                button.disabled = date > today;
                button.className = 'mx-auto flex h-[30px] w-8 items-center justify-center rounded-[4px] text-[11px] transition-colors disabled:cursor-not-allowed disabled:text-[#d6d6d6]';
                if (isSelected) {
                    button.classList.add('border', 'border-[#dc092e]', 'bg-[#dc092e]', 'text-white');
                } else if (date.getTime() === today.getTime()) {
                    button.classList.add('border', 'border-[#dc092e]', 'text-[#231f20]');
                } else if (isCurrentMonth) {
                    button.classList.add('text-[#231f20]', 'hover:bg-[#f4f4f4]');
                } else {
                    button.classList.add('text-[#bdbbbc]', 'hover:bg-[#f4f4f4]');
                }
                dayGrid.append(button);
            }

            calendarContent.append(dayGrid);
        };

        const positionCalendar = () => {
            if (!profileCalendar || !birthdayInput) return;

            const rect = birthdayInput.getBoundingClientRect();
            const calendarHeight = 268;
            const gap = 12;
            const roomBelow = window.innerHeight - rect.bottom;
            const roomAbove = rect.top;
            const placement = roomBelow >= calendarHeight + gap || roomBelow >= roomAbove
                ? 'below'
                : 'above';
            const top = Math.max(8, Math.min(
                placement === 'below' ? rect.bottom + gap : rect.top - calendarHeight - gap,
                window.innerHeight - calendarHeight - 8
            ));
            const left = Math.max(8, Math.min(rect.left + rect.width / 2 - 130.5, window.innerWidth - 269));
            profileCalendar.style.left = `${left}px`;
            profileCalendar.style.top = `${top}px`;

            const topArrow = profileCalendar.querySelector('[data-calendar-arrow="top"]');
            const bottomArrow = profileCalendar.querySelector('[data-calendar-arrow="bottom"]');
            topArrow.classList.toggle('hidden', placement !== 'below');
            bottomArrow.classList.toggle('hidden', placement !== 'above');
            const arrow = placement === 'below' ? topArrow : bottomArrow;
            arrow.style.left = `${Math.max(12, Math.min(rect.left + rect.width / 2 - left, 249))}px`;
        };

        const closeCalendar = () => profileCalendar?.classList.add('hidden');

        if (birthdayInput && profileCalendar) {
            birthdayInput.addEventListener('click', () => {
                const selectedDate = parseBirthday();
                calendarMonth = selectedDate
                    ? new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1)
                    : new Date(new Date().getFullYear(), new Date().getMonth(), 1);
                calendarMode = 'days';
                renderCalendar();
                positionCalendar();
                profileCalendar.classList.remove('hidden');
            });

            profileCalendar.querySelector('[data-calendar-prev]')?.addEventListener('click', () => {
                calendarMonth.setMonth(calendarMonth.getMonth() - 1);
                renderCalendar();
            });
            profileCalendar.querySelector('[data-calendar-next]')?.addEventListener('click', () => {
                calendarMonth.setMonth(calendarMonth.getMonth() + 1);
                renderCalendar();
            });
            monthLabel?.addEventListener('click', () => {
                calendarMode = 'months';
                renderCalendar();
            });
            yearLabel?.addEventListener('click', () => {
                calendarMode = 'years';
                renderCalendar();
            });
            calendarContent?.addEventListener('click', event => {
                event.stopPropagation();
                const monthOption = event.target.closest('[data-calendar-month-option]');
                if (monthOption) {
                    calendarMonth.setMonth(Number(monthOption.dataset.calendarMonthOption));
                    calendarMode = 'days';
                    renderCalendar();
                    return;
                }

                const yearOption = event.target.closest('[data-calendar-year-option]');
                if (yearOption) {
                    calendarMonth.setFullYear(Number(yearOption.dataset.calendarYearOption));
                    calendarMode = 'days';
                    renderCalendar();
                    return;
                }

                const day = event.target.closest('[data-calendar-date]');
                if (!day || day.disabled) return;
                birthdayInput.value = day.dataset.calendarDate;
                birthdayClearButton?.classList.remove('hidden');
                birthdayInput.dispatchEvent(new Event('input', {bubbles: true}));
                birthdayInput.dispatchEvent(new Event('change', {bubbles: true}));
                closeCalendar();
            });
            birthdayClearButton?.addEventListener('click', () => {
                birthdayInput.value = '';
                birthdayClearButton.classList.add('hidden');
                birthdayInput.dispatchEvent(new Event('input', {bubbles: true}));
                birthdayInput.dispatchEvent(new Event('change', {bubbles: true}));
                closeCalendar();
            });
            document.addEventListener('click', event => {
                if (!profileCalendar.contains(event.target) && event.target !== birthdayInput) closeCalendar();
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') closeCalendar();
            });
            window.addEventListener('resize', positionCalendar);
            window.addEventListener('scroll', positionCalendar, true);
        }
    }

    /*
     * AJAX-добавление товара из всех трёх карточек:
     * слайдера, списка вариантов и страницы варианта товара.
     * Маршрут остаётся тем же, поэтому обычная серверная логика корзины
     * продолжает работать и без JavaScript.
     */
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('.js-cart-add-form');

        if (!form) {
            return;
        }

        event.preventDefault();

        const button = form.querySelector('button[type="submit"], button:not([type])');

        if (!button || button.disabled) {
            return;
        }

        const originalText = button.textContent.trim();
        button.disabled = true;
        button.textContent = 'Добавление...';

        try {
            const response = await fetch(form.action, {
                method: form.method || 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });

            /*
             * Даже при Accept: application/json сервер может вернуть HTML
             * при временной PHP/Laravel-ошибке или redirect. Не пытаемся
             * разбирать такой ответ как JSON, чтобы не показывать пользователю
             * техническую ошибку «Unexpected token '<'».
             */
            const contentType = response.headers.get('content-type') || '';

            if (!contentType.includes('application/json')) {
                throw new Error('Сервер вернул неожиданный ответ. Попробуйте повторить действие.');
            }

            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Не удалось добавить товар в корзину');
            }

            updateCartCount(payload.count);
            showFlashMessage(payload.message || 'Товар добавлен в корзину', 'success');

            const link = document.createElement('a');
            link.href = form.dataset.cartUrl || '/cart';
            link.textContent = 'В корзине';
            // Используем классы серверной ссылки «В корзине», а не классы
            // красной кнопки «В корзину», чтобы состояние сразу выглядело одинаково.
            link.className = form.dataset.cartLinkClass || 'block text-center';
            form.replaceWith(link);
        } catch (error) {
            button.disabled = false;
            button.textContent = originalText;
            window.alert(error.message);
        }
    });

    /*
     * AJAX-переключение избранного во всех карточках вариантов.
     * Обработчик находится отдельно от корзины, поэтому работает
     * независимо от предыдущих действий пользователя.
     */
    document.addEventListener('click', async (event) => {
        const showMore = event.target.closest('[data-show-more], [data-favorites-show-more]');

        if (showMore) {
            event.preventDefault();
            event.stopPropagation();

            if (typeof window.loadPage !== 'function') {
                return;
            }

            const wrapper = showMore.closest('#show-more-wrapper, #favorites-show-more-wrapper');

            if (!wrapper) {
                return;
            }

            const currentPage = Number(wrapper.dataset.currentPage);
            const lastPage = Number(wrapper.dataset.lastPage);

            if (currentPage >= lastPage) {
                return;
            }

            const url = new URL(window.location.href);
            url.searchParams.set('page', currentPage + 1);
            await window.loadPage(url.toString());
            return;
        }

        const button = event.target.closest('.favorite-toggle, [data-favorite-remove]');

        if (!button || button.disabled || !button.dataset.favoriteUrl) {
            return;
        }

        event.preventDefault();
        button.disabled = true;

        try {
            const response = await fetch(button.dataset.favoriteUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });

            if (response.status === 401) {
                window.location.href = '/login';
                return;
            }

            /*
             * Гостевой запрос проходит через auth middleware и после redirect
             * возвращает HTML страницы входа. Перенаправляем пользователя на
             * неё явно, а HTML других ошибок не пытаемся разбирать как JSON.
             */
            const contentType = response.headers.get('content-type') || '';

            if (!contentType.includes('application/json')) {
                if (response.redirected && new URL(response.url).pathname === '/login') {
                    window.location.href = response.url;
                    return;
                }

                throw new Error('Сервер вернул неожиданный ответ. Попробуйте повторить действие.');
            }

            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Не удалось изменить избранное');
            }

            button.innerHTML = payload.icon;
            button.setAttribute('aria-pressed', payload.is_favorite ? 'true' : 'false');
            updateFavoriteCount(payload.count);

            if (button.hasAttribute('data-favorite-remove')) {
                button.closest('[data-favorite-card]')?.remove();
                updateFavoritesPageCount(payload.count);

                /*
                 * На странице избранного сервер также формирует заголовок
                 * со счетчиками подкатегорий. После удаления карточки нужно
                 * заменить этот блок, чтобы обновить счетчики и empty state.
                 */
                if (document.getElementById('favorites-heading')
                    && typeof window.loadFavoritesPage === 'function') {
                    const favoritesUrl = new URL(window.location.href);
                    favoritesUrl.searchParams.delete('page');
                    await window.loadFavoritesPage(favoritesUrl.toString());
                }
            }

            showFlashMessage(payload.message, 'success');
        } catch (error) {
            showFlashMessage(error.message, 'error');
        } finally {
            button.disabled = false;
        }
    });

    function updateCartCount(count) {
        const badge = document.getElementById('cart-count-badge');

        if (!badge) {
            return;
        }

        const normalizedCount = Number(count) || 0;
        badge.textContent = normalizedCount > 99 ? '99+' : normalizedCount;
        badge.classList.toggle('hidden', normalizedCount === 0);
    }

    function updateFavoriteCount(count) {
        const badge = document.getElementById('favorite-count-badge');

        if (!badge) {
            return;
        }

        const normalizedCount = Number(count) || 0;
        badge.textContent = normalizedCount > 99 ? '99+' : normalizedCount;
        badge.classList.toggle('hidden', normalizedCount === 0);
    }

    function updateFavoritesPageCount(count) {
        const counter = document.getElementById('favorites-page-count');

        if (!counter) {
            return;
        }

        counter.textContent = Number(count) || 0;
    }

    /*
     * AJAX-запрос не выполняет redirect и поэтому не может показать
     * session('success') через layout. Создаём такой же flash-блок на странице
     * прямо после успешного ответа сервера.
     */
    function showFlashMessage(message, type = 'success') {
        const container = document.querySelector('#flash-messages > div');

        if (!container) {
            return;
        }

        const removalMessage = /удал|снят/i.test(message);
        const flashType = removalMessage ? 'removal' : type;
        const current = container.querySelector('[data-flash-message]');

        if (current?.querySelector('span')?.textContent === message) {
            setupFlashMessage(current);
            return;
        }

        current?.remove();

        const flash = document.createElement('div');
        const classes = flashType === 'removal' || type === 'error'
            ? 'bg-red-100 text-red-700'
            : 'bg-green-100 text-green-700';

        flash.dataset.flashMessage = '';
        flash.dataset.flashType = flashType;
        flash.className = `pointer-events-auto relative p-3 pr-10 ${classes} rounded text-center shadow-lg transition-opacity duration-300`;
        flash.innerHTML = `
            <span></span>
            <button type="button"
                    data-dismiss-flash
                    aria-label="Закрыть сообщение"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xl leading-none opacity-60 hover:opacity-100">
                &times;
            </button>
        `;
        flash.querySelector('span').textContent = message;
        container.replaceChildren(flash);
        setupFlashMessage(flash);
    }

    function setupFlashMessage(flash) {
        const close = () => {
            if (!flash.isConnected) {
                return;
            }

            flash.classList.add('opacity-0');
            window.setTimeout(() => flash.remove(), 300);
        };

        flash.querySelector('[data-dismiss-flash]').addEventListener('click', close);
        window.clearTimeout(Number(flash.dataset.timeoutId));
        flash.dataset.timeoutId = String(window.setTimeout(close, flashMessageDuration));
    }

    // Эти функции используются страницей избранного для синхронизации
    // счетчиков после AJAX-фильтрации и удаления подкатегории.
    window.updateFavoriteCount = updateFavoriteCount;
    window.updateFavoritesPageCount = updateFavoritesPageCount;
    window.showFlashMessage = showFlashMessage;

    // Универсальная модалка создания отзыва открывается и из заказа, и со страницы варианта.
    const reviewModal = document.querySelector('[data-review-create-modal]');

    if (reviewModal) {
        const formPanel = reviewModal.querySelector('[data-review-form-panel]');
        const formState = reviewModal.querySelector('[data-review-form-state]');
        const thanksPanel = reviewModal.querySelector('[data-review-thanks-panel]');
        const form = reviewModal.querySelector('[data-review-create-form]');
        const ratingInput = reviewModal.querySelector('[data-review-rating]');
        const commentInput = reviewModal.querySelector('[data-review-comment]');
        const submitButton = reviewModal.querySelector('[data-review-submit]');
        const loadingOverlay = reviewModal.querySelector('[data-review-loading]');
        const errorMessage = reviewModal.querySelector('[data-review-form-error]');
        const starButtons = [...reviewModal.querySelectorAll('[data-rating-star]')];
        let selectedRating = 0;
        let isSubmitting = false;
        let wasSubmitted = false;
        let previousFocus = null;

        const showFormError = message => {
            errorMessage.textContent = message;
            errorMessage.classList.toggle('hidden', !message);
        };

        const updateSubmitState = () => {
            const isValid = selectedRating > 0 && commentInput.value.trim().length > 0;
            submitButton.disabled = !isValid || isSubmitting;
            submitButton.classList.toggle('cursor-not-allowed', submitButton.disabled);
            submitButton.classList.toggle('border-[#bdbbbc]', submitButton.disabled);
            submitButton.classList.toggle('bg-[#bdbbbc]', submitButton.disabled);
            submitButton.classList.toggle('cursor-pointer', !submitButton.disabled);
            submitButton.classList.toggle('border-[#DC092E]', !submitButton.disabled);
            submitButton.classList.toggle('bg-[#DC092E]', !submitButton.disabled);
        };

        const setRating = rating => {
            selectedRating = Math.max(0, Math.min(5, rating));
            ratingInput.value = selectedRating ? String(selectedRating) : '';

            starButtons.forEach((button, index) => {
                const active = index < selectedRating;
                button.setAttribute('aria-checked', String(index + 1 === selectedRating));

                const star = button.querySelector('svg');
                star.classList.toggle('fill-white', !active);
                star.classList.toggle('stroke-[#DC092E]', !active);
                star.classList.toggle('fill-[#ffb000]', active);
                star.classList.toggle('stroke-[#ffb000]', active);
            });

            updateSubmitState();
        };

        const clearMediaPreview = input => {
            const slot = input.closest('[data-media-slot]').parentElement;
            const preview = slot.querySelector('[data-media-preview]');
            const placeholder = slot.querySelector('[data-media-placeholder]');
            const removeButton = slot.querySelector('[data-media-remove]');

            if (input.dataset.previewUrl) {
                URL.revokeObjectURL(input.dataset.previewUrl);
                delete input.dataset.previewUrl;
            }

            input.value = '';
            preview.replaceChildren();
            preview.classList.add('hidden');
            placeholder.classList.remove('hidden');
            removeButton.textContent = '+';
            removeButton.setAttribute(
                'aria-label',
                input.dataset.mediaKind === 'video' ? 'Добавить видео' : 'Добавить фотографию'
            );
        };

        const resetForm = () => {
            form.reset();
            showFormError('');
            setRating(0);
            reviewModal.querySelectorAll('[data-media-input]').forEach(clearMediaPreview);
            submitButton.disabled = true;
            isSubmitting = false;
            wasSubmitted = false;
            loadingOverlay.classList.add('hidden');
            loadingOverlay.classList.remove('flex');
            formPanel.setAttribute('aria-busy', 'false');
        };

        const closeModal = () => {
            if (isSubmitting) return;

            reviewModal.classList.add('hidden');
            reviewModal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');

            if (wasSubmitted) {
                window.location.reload();
                return;
            }

            resetForm();
            formPanel.classList.remove('hidden');
            formState.classList.remove('hidden');
            thanksPanel.classList.add('hidden');
            thanksPanel.classList.remove('flex');
            reviewModal.setAttribute('aria-labelledby', 'review-create-title');
            previousFocus?.focus();
        };

        const openModal = trigger => {
            if (!form || !formState || !thanksPanel || !formPanel || !submitButton) return;

            resetForm();
            previousFocus = trigger;
            form.action = trigger.dataset.formAction;

            const productTitle = trigger.dataset.productTitle || '';
            const productImage = trigger.dataset.productImage || '';
            const productTitleElement = reviewModal.querySelector('[data-review-product-title]');
            const productImageElement = reviewModal.querySelector('[data-review-product-image]');
            productTitleElement.textContent = productTitle;
            productImageElement.src = productImage;
            productImageElement.alt = productTitle;
            productImageElement.classList.toggle('hidden', !productImage);

            formState.classList.remove('hidden');
            formPanel.classList.remove('hidden');
            thanksPanel.classList.add('hidden');
            thanksPanel.classList.remove('flex');
            reviewModal.setAttribute('aria-labelledby', 'review-create-title');
            reviewModal.classList.remove('hidden');
            reviewModal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            starButtons[0]?.focus();
        };

        document.addEventListener('click', event => {
            const trigger = event.target.closest('[data-review-form="create"]');
            if (trigger) {
                event.preventDefault();
                openModal(trigger);
                return;
            }

            if (event.target.closest('[data-review-modal-close], [data-review-thanks-close]')) {
                closeModal();
                return;
            }

            if (event.target === reviewModal) {
                closeModal();
                return;
            }

            const starButton = event.target.closest('[data-rating-star]');
            if (starButton) {
                const rating = Number(starButton.dataset.ratingStar);
                setRating(rating);
            }

            const removeButton = event.target.closest('[data-media-remove]');
            if (removeButton) {
                const slot = removeButton.closest('[data-media-slot]').parentElement;
                const input = slot.querySelector('[data-media-input]');
                if (input.files.length) {
                    clearMediaPreview(input);
                    showFormError('');
                    updateSubmitState();
                } else {
                    input.click();
                }
            }
        });

        reviewModal.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                closeModal();
                return;
            }

            const starButton = event.target.closest('[data-rating-star]');
            if (!starButton || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();

            const current = Number(starButton.dataset.ratingStar);
            const next = event.key === 'Home'
                ? 1
                : event.key === 'End'
                    ? 5
                    : Math.max(1, Math.min(5, current + (event.key === 'ArrowRight' ? 1 : -1)));
            starButtons[next - 1].focus();
            setRating(next);
        });

        commentInput.addEventListener('input', updateSubmitState);

        reviewModal.querySelectorAll('[data-media-input]').forEach(input => {
            input.addEventListener('change', () => {
                const file = input.files[0];
                if (!file) return;

                const isVideo = input.dataset.mediaKind === 'video';
                const extension = file.name.split('.').pop().toLowerCase();
                const acceptedExtensions = isVideo
                    ? ['avi', 'mp4', 'hevc']
                    : ['jpg', 'jpeg', 'png'];
                const maxSize = (isVideo ? 100 : 5) * 1024 * 1024;

                if (!acceptedExtensions.includes(extension) || file.size > maxSize) {
                    clearMediaPreview(input);
                    showFormError(isVideo
                        ? 'Выберите видео в формате AVI, MP4 или HEVC размером не более 100 МБ.'
                        : 'Выберите изображение JPG или PNG размером не более 5 МБ.');
                    return;
                }

                showFormError('');
                const slot = input.closest('[data-media-slot]').parentElement;
                const preview = slot.querySelector('[data-media-preview]');
                const placeholder = slot.querySelector('[data-media-placeholder]');
                const removeButton = slot.querySelector('[data-media-remove]');
                if (input.dataset.previewUrl) {
                    URL.revokeObjectURL(input.dataset.previewUrl);
                }
                const previewUrl = URL.createObjectURL(file);
                input.dataset.previewUrl = previewUrl;

                const mediaPreview = document.createElement(isVideo ? 'video' : 'img');
                mediaPreview.className = 'h-full w-full object-cover';
                mediaPreview.src = previewUrl;
                if (isVideo) {
                    mediaPreview.muted = true;
                    mediaPreview.playsInline = true;
                } else {
                    mediaPreview.alt = 'Предпросмотр фотографии';
                }

                preview.replaceChildren(mediaPreview);
                preview.classList.remove('hidden');
                placeholder.classList.add('hidden');
                removeButton.textContent = '−';
                removeButton.setAttribute('aria-label', isVideo ? 'Удалить видео' : 'Удалить фотографию');
            });
        });

        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (submitButton.disabled || isSubmitting) return;

            showFormError('');
            isSubmitting = true;
            submitButton.disabled = true;
            loadingOverlay.classList.remove('hidden');
            loadingOverlay.classList.add('flex');
            formPanel.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    credentials: 'same-origin',
                    body: new FormData(form),
                });
                const contentType = response.headers.get('content-type') || '';

                if (!contentType.includes('application/json')) {
                    throw new Error('Сервер вернул неожиданный ответ. Проверьте размер файлов и попробуйте ещё раз.');
                }

                const payload = await response.json();
                if (!response.ok) {
                    const validationError = Object.values(payload.errors || {}).flat()[0];
                    throw new Error(validationError || payload.message || 'Не удалось отправить отзыв.');
                }

                isSubmitting = false;
                wasSubmitted = true;
                loadingOverlay.classList.add('hidden');
                loadingOverlay.classList.remove('flex');
                formPanel.classList.add('hidden');
                formState.classList.add('hidden');
                thanksPanel.classList.remove('hidden');
                thanksPanel.classList.add('flex');
                reviewModal.setAttribute('aria-labelledby', 'review-thanks-title');
                thanksPanel.querySelector('h2').id = 'review-thanks-title';
                thanksPanel.querySelector('[data-review-thanks-close]').focus();
            } catch (error) {
                showFormError(error.message || 'Не удалось отправить отзыв.');
                isSubmitting = false;
                loadingOverlay.classList.add('hidden');
                loadingOverlay.classList.remove('flex');
                formPanel.setAttribute('aria-busy', 'false');
                updateSubmitState();
            }
        });
    }

    const reviewAdditionModal = document.querySelector('[data-review-addition-modal]');
    const reviewAdditionForm = reviewAdditionModal?.querySelector('[data-review-addition-form]');
    const reviewAdditionInput = reviewAdditionModal?.querySelector('[data-review-addition-input]');
    const reviewAdditionSubmit = reviewAdditionModal?.querySelector('[data-review-addition-submit]');
    const reviewResultModal = document.querySelector('[data-review-action-result-modal]');
    const reviewResultPanel = reviewResultModal?.querySelector('[data-review-action-result-panel]');
    const reviewResultMessage = reviewResultModal?.querySelector('[data-review-result-message]');
    let reviewAdditionSubmitting = false;
    let reviewResultReload = false;
    let reviewActionTrigger = null;

    const syncReviewModalScrollLock = () => {
        const isAnyReviewModalOpen = [reviewModal, reviewAdditionModal, reviewResultModal]
            .some(modal => modal && !modal.classList.contains('hidden'));
        document.body.classList.toggle('overflow-hidden', isAnyReviewModalOpen);
    };

    const openReviewResult = (message, { isError = false, reload = false } = {}) => {
        if (!reviewResultModal || !reviewResultPanel || !reviewResultMessage) return;

        reviewResultMessage.textContent = message;
        reviewResultPanel.classList.toggle('h-[264px]', !isError);
        reviewResultPanel.classList.toggle('w-[290px]', !isError);
        reviewResultPanel.classList.toggle('h-[164px]', isError);
        reviewResultPanel.classList.toggle('w-[422px]', isError);
        reviewResultMessage.classList.remove('whitespace-nowrap');
        reviewResultReload = reload;
        reviewResultModal.classList.remove('hidden');
        reviewResultModal.classList.add('flex');
        syncReviewModalScrollLock();
        reviewResultModal.querySelector('[data-review-result-close]')?.focus();
    };

    const closeReviewAddition = () => {
        if (!reviewAdditionModal || reviewAdditionSubmitting) return;

        reviewAdditionModal.classList.add('hidden');
        reviewAdditionModal.classList.remove('flex');
        reviewAdditionForm?.reset();
        if (reviewAdditionSubmit) {
            reviewAdditionSubmit.disabled = true;
            reviewAdditionSubmit.classList.add('cursor-not-allowed', 'border-[#bdbbbc]', 'bg-[#bdbbbc]');
            reviewAdditionSubmit.classList.remove('cursor-pointer', 'border-[#DC092E]', 'bg-[#DC092E]');
        }
        syncReviewModalScrollLock();
        reviewActionTrigger?.focus();
    };

    const closeReviewResult = () => {
        if (!reviewResultModal) return;

        reviewResultModal.classList.add('hidden');
        reviewResultModal.classList.remove('flex');
        syncReviewModalScrollLock();

        if (reviewResultReload) {
            window.location.reload();
            return;
        }

        reviewActionTrigger?.focus();
    };

    const updateReviewAdditionSubmit = () => {
        if (!reviewAdditionInput || !reviewAdditionSubmit) return;

        const isDisabled = !reviewAdditionInput.value.trim() || reviewAdditionSubmitting;
        reviewAdditionSubmit.disabled = isDisabled;
        reviewAdditionSubmit.classList.toggle('cursor-not-allowed', isDisabled);
        reviewAdditionSubmit.classList.toggle('border-[#bdbbbc]', isDisabled);
        reviewAdditionSubmit.classList.toggle('bg-[#bdbbbc]', isDisabled);
        reviewAdditionSubmit.classList.toggle('cursor-pointer', !isDisabled);
        reviewAdditionSubmit.classList.toggle('border-[#DC092E]', !isDisabled);
        reviewAdditionSubmit.classList.toggle('bg-[#DC092E]', !isDisabled);
    };

    if (reviewAdditionModal && reviewAdditionForm && reviewAdditionInput && reviewAdditionSubmit) {
        document.addEventListener('click', event => {
            const trigger = event.target.closest('[data-review-form="addition"]');
            if (trigger) {
                event.preventDefault();
                reviewActionTrigger = trigger;
                reviewAdditionForm.reset();
                reviewAdditionForm.action = trigger.dataset.formAction;
                updateReviewAdditionSubmit();
                reviewAdditionModal.classList.remove('hidden');
                reviewAdditionModal.classList.add('flex');
                syncReviewModalScrollLock();
                reviewAdditionInput.focus();
                return;
            }

            if (event.target.closest('[data-review-addition-close]') || event.target === reviewAdditionModal) {
                closeReviewAddition();
                return;
            }

            if (event.target.closest('[data-review-result-close]') || event.target === reviewResultModal) {
                closeReviewResult();
            }
        });

        reviewAdditionInput.addEventListener('input', updateReviewAdditionSubmit);

        reviewAdditionModal.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeReviewAddition();
        });

        reviewResultModal?.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeReviewResult();
        });

        reviewAdditionForm.addEventListener('submit', async event => {
            event.preventDefault();
            if (reviewAdditionSubmit.disabled || reviewAdditionSubmitting) return;

            reviewAdditionSubmitting = true;
            updateReviewAdditionSubmit();

            try {
                const response = await fetch(reviewAdditionForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    credentials: 'same-origin',
                    body: new FormData(reviewAdditionForm),
                });
                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    throw new Error('Сервер вернул неожиданный ответ.');
                }

                const payload = await response.json();
                if (!response.ok) {
                    const validationError = Object.values(payload.errors || {}).flat()[0];
                    throw new Error(validationError || payload.message || 'Не удалось дополнить отзыв.');
                }

                reviewAdditionSubmitting = false;
                reviewAdditionModal.classList.add('hidden');
                reviewAdditionModal.classList.remove('flex');
                syncReviewModalScrollLock();
                openReviewResult(
                    'Спасибо! Дополнение отправлено на модерацию. Оно появится после проверки и одобрения.',
                    { reload: true }
                );
            } catch (error) {
                reviewAdditionSubmitting = false;
                updateReviewAdditionSubmit();
                reviewAdditionModal.classList.add('hidden');
                reviewAdditionModal.classList.remove('flex');
                syncReviewModalScrollLock();
                openReviewResult('Ошибка при добавлении комментария к отзыву', { isError: true });
            }
        });

        document.addEventListener('submit', async event => {
            const deleteForm = event.target.closest('[data-review-delete-form]');
            if (!deleteForm) return;

            event.preventDefault();
            const deleteButton = deleteForm.querySelector('button[type="submit"]');
            if (deleteButton?.disabled) return;

            if (deleteButton) deleteButton.disabled = true;

            try {
                const response = await fetch(deleteForm.action, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': deleteForm.querySelector('input[name="_token"]')?.value
                            || document.querySelector('meta[name="csrf-token"]')?.content
                            || '',
                    },
                    credentials: 'same-origin',
                });
                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    throw new Error('Сервер вернул неожиданный ответ.');
                }

                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload.message || 'Не удалось удалить отзыв.');
                }

                reviewActionTrigger = deleteButton;
                openReviewResult('Данные успешно обновлены', { reload: true });
            } catch (error) {
                if (deleteButton) deleteButton.disabled = false;
                reviewActionTrigger = deleteButton;
                openReviewResult(error.message || 'Не удалось удалить отзыв.', { isError: true });
            }
        });
    }

    const orderCancellationModal = document.querySelector('[data-order-cancellation-modal]');
    const orderCancellationConfirmation = orderCancellationModal
        ?.querySelector('[data-order-cancellation-confirmation]');
    const orderCancellationSuccess = orderCancellationModal
        ?.querySelector('[data-order-cancellation-success]');
    let orderCancellationForm = null;
    let orderCancellationSubmitted = false;
    let orderCancellationInFlight = false;

    const closeOrderCancellationModal = () => {
        if (!orderCancellationModal || orderCancellationInFlight) return;

        orderCancellationModal.classList.add('hidden');
        orderCancellationModal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');

        if (orderCancellationSubmitted) {
            window.location.reload();
            return;
        }

        orderCancellationForm?.querySelector('button[type="submit"]')?.focus();
        orderCancellationForm = null;
    };

    document.addEventListener('submit', event => {
        const form = event.target.closest('[data-order-cancellation-form]');
        if (!form || !orderCancellationModal) return;

        event.preventDefault();
        orderCancellationForm = form;
        orderCancellationSubmitted = false;
        orderCancellationConfirmation?.classList.remove('hidden');
        orderCancellationSuccess?.classList.add('hidden');
        orderCancellationModal.classList.remove('hidden');
        orderCancellationModal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        orderCancellationModal.querySelector('[data-order-cancellation-dismiss]')?.focus();
    });

    orderCancellationModal?.addEventListener('click', async event => {
        if (event.target === orderCancellationModal
            || event.target.closest('[data-order-cancellation-close], [data-order-cancellation-dismiss]')) {
            closeOrderCancellationModal();
            return;
        }

        if (event.target.closest('[data-order-cancellation-acknowledge]')) {
            closeOrderCancellationModal();
            return;
        }

        if (!event.target.closest('[data-order-cancellation-confirm]')
            || !orderCancellationForm
            || orderCancellationInFlight) return;

        const confirmButton = orderCancellationModal.querySelector('[data-order-cancellation-confirm]');
        const csrfToken = orderCancellationForm.querySelector('input[name="_token"]')?.value;
        if (!csrfToken) {
            window.showFlashMessage('Не удалось отправить запрос: отсутствует CSRF-токен.', 'error');
            return;
        }

        confirmButton.disabled = true;
        orderCancellationInFlight = true;

        try {
            const response = await fetch(orderCancellationForm.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
            });
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('Сервер вернул неожиданный ответ при отправке запроса.');
            }

            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload.message || 'Не удалось отправить запрос на отмену заказа.');
            }

            orderCancellationSubmitted = true;
            orderCancellationConfirmation?.classList.add('hidden');
            orderCancellationSuccess?.classList.remove('hidden');
            orderCancellationModal.querySelector('[data-order-cancellation-acknowledge]')?.focus();
        } catch (error) {
            window.showFlashMessage(error.message || 'Не удалось отправить запрос на отмену заказа.', 'error');
        } finally {
            confirmButton.disabled = false;
            orderCancellationInFlight = false;
        }
    });

    orderCancellationModal?.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeOrderCancellationModal();
    });

// -------------------------------------------------------------------------
    // ИНИЦИАЛИЗАЦИЯ ВСЕХ SWIPER-СЛАЙДЕРОВ
    // -------------------------------------------------------------------------
    // Этот блок автоматически находит все элементы с классом .js-swiper 
    // и настраивает их на основе data-атрибутов в верстке.
    document.querySelectorAll('.js-swiper').forEach(swiperEl => {

        // Ищем элементы управления внутри родительского контейнера, 
        // чтобы слайдеры на одной странице не конфликтовали друг с другом.
        const container = swiperEl.parentElement;
        const next = container.querySelector('.js-swiper-next');
        const prev = container.querySelector('.js-swiper-prev');
        const pagination = container.querySelector('.js-swiper-pagination');

        new Swiper(swiperEl, {
            // Подключаем необходимые модули
            modules: [Navigation, Pagination, Autoplay],

            // Количество отображаемых слайдов: берем из data-slides или ставим 8 по умолчанию
            slidesPerView: swiperEl.dataset.slides === 'auto' ? 'auto' : Number(swiperEl.dataset.slides ?? 8),
            
            // Количество пролистываемых слайдов за один раз (секциями)
            slidesPerGroup: Number(swiperEl.dataset.group ?? 1),
            
            // Расстояние между слайдами (в пикселях)
            spaceBetween: Number(swiperEl.dataset.space ?? 12.5),
            
            // Бесконечный цикл прокрутки
            loop: swiperEl.dataset.loop === 'true',
            
            // Изменение курсора на "руку" при наведении
            grabCursor: swiperEl.dataset.grab === 'true',

            // Улучшение отрисовки: Swiper будет следить за прогрессом видимости слайдов
            watchSlidesProgress: true, 
            
            // Если слайдов меньше, чем нужно для заполнения ряда, они будут отцентрированы
            centerInsufficientSlides: true, 

            // Настройка автопролистывания
            autoplay: swiperEl.dataset.autoplay === 'true'
                ? { 
                    delay: 4000, // Установлен интервал 4 секунды (4000мс)
                    disableOnInteraction: false // Не останавливать автоплей после кликов пользователя
                  }
                : false,

            // Настройка стрелок "Вперед/Назад"
            navigation: swiperEl.dataset.navigation === 'true'
                ? { nextEl: next, prevEl: prev }
                : false,

            // Настройка пагинации (полосок под слайдером)
            pagination: swiperEl.dataset.pagination === 'true'
                ? { 
                    el: pagination, 
                    clickable: true // Позволяет кликать по полоскам для перехода
                  }
                : false,
        });
    });

    // -----------------------------
    // КАСТОМНОЕ МОДАЛЬНОЕ ОКНО ДЛЯ ЗАКРЫТИЯ TOP-BANNER
    // -----------------------------
    const banner = document.getElementById('top-banner');
    const closeBtn = document.getElementById('banner-top-close');
    const modal = document.getElementById('banner-confirm');
    const hideBtn = document.getElementById('banner-hide');
    const cancelBtn = document.getElementById('banner-cancel');

    // Если баннера нет — ничего не делаем
    if (banner && closeBtn && modal && hideBtn && cancelBtn) {
        const closeModal = () => modal.classList.add('hidden');

        // Открыть модалку
        closeBtn.addEventListener('click', () => {
            if (!banner.isConnected) return;

            if (!modal.classList.contains('hidden')) {
                closeModal();
                return;
            }

            const rect = closeBtn.getBoundingClientRect();
            const modalWidth = 278; // ширина окна

            // ПРАВАЯ ГРАНИЦА МОДАЛКИ = ПРАВАЯ ГРАНИЦА КНОПКИ
            modal.style.left = (rect.right - modalWidth - 10) + "px";

            // МОДАЛКА ПОД КНОПКОЙ, СМЕЩЕНИЕ 20px
            modal.style.top = (rect.bottom + 10) + "px";

            modal.classList.remove('hidden');
        });

        // Скрыть баннер
        hideBtn.addEventListener('click', () => {
            closeModal();
            banner.style.transition = 'opacity 0.3s ease';
            banner.style.opacity = '0';
            setTimeout(() => {
                banner.remove();
                document.dispatchEvent(new CustomEvent('banner-top-hidden'));
            }, 300);
            closeBtn.disabled = true;
        });

        // Отмена
        cancelBtn.addEventListener('click', () => {
            closeModal();
        });

        document.addEventListener('click', event => {
            if (!modal.classList.contains('hidden')
                && !modal.contains(event.target)
                && !closeBtn.contains(event.target)) {
                closeModal();
            }
        });
    }

});
