document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const contentArea = document.getElementById('settings-dynamic-content');
    if (!contentArea) return;

    let activeTab = 'commission';
    const tabUrls = {};

    // ذخیره URL تب‌ها
    document.querySelectorAll('.nav-item').forEach(btn => {
        tabUrls[btn.dataset.tab] = btn.dataset.url;
    });

    // توابع کمکی
    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');

        if (meta) {
            return meta.content;
        }

        const input = document.querySelector('input[name="_token"]');

        return input ? input.value : '';
    }

    function loadUrl(url, target) {
        target.innerHTML =
            '<div class="settings-loading"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html',
                'X-CSRF-TOKEN': getCsrfToken()
            },
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`Server error: ${response.status}`);
            }

            return response.text();
        })
        .then(html => {
            target.innerHTML = html;

            // بعد از وارد شدن partial جدید،
            // وضعیت فیلدهای Offerwall را تنظیم کن.
            updateOfferwallNetworkFields();
        })
        .catch(error => {
            console.error('Load error:', error);

            target.innerHTML =
                '<div class="settings-error">Error loading content. Please try again.</div>';
        });
    }

    function reloadActiveTab() {
        if (activeTab && tabUrls[activeTab]) {
            loadUrl(tabUrls[activeTab], contentArea);
        }
    }

    async function submitFormAjax(form) {
        const formData = new FormData(form);

        // اطمینان از وجود CSRF
        if (!formData.get('_token')) {
            formData.append('_token', getCsrfToken());
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken()
                },
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                if (response.status === 422 && data.errors) {
                    let errorMsg = '';

                    Object.values(data.errors).forEach(errArr => {
                        errorMsg += errArr.join('\n') + '\n';
                    });

                    throw new Error(
                        errorMsg || 'Validation error'
                    );
                }

                throw new Error(
                    data.message ||
                    `Request failed with status ${response.status}`
                );
            }

            return {
                success: true,
                data
            };

        } catch (error) {
            console.error('Submit error:', error);

            return {
                success: false,
                message: error.message
            };
        }
    }

    // مدیریت کلیک روی تب‌ها
    document.querySelectorAll('.nav-item').forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();

            document.querySelectorAll('.nav-item')
                .forEach(btn => btn.classList.remove('active'));

            this.classList.add('active');

            activeTab = this.dataset.tab;

            loadUrl(this.dataset.url, contentArea);
        });
    });

    // مدیریت کلیک‌های داخل محتوای داینامیک
    // Event delegation
    contentArea.addEventListener('click', function (e) {

        // دکمه‌های افزودن/ویرایش آفر وال
        const addOfferwallBtn =
            e.target.closest('#btn-show-add-form');

        const editOfferwallBtn =
            e.target.closest('.btn-show-edit-form');

        const cancelOfferwallBtn =
            e.target.closest('#btn-cancel-offerwall-form');

        // دکمه‌های Gateway
        const addGatewayBtn =
            e.target.closest('#btn-add-gateway');

        const cancelAddGatewayBtn =
            e.target.closest('#btn-cancel-add');

        const editGatewayBtn =
            e.target.closest('.gateway-edit-btn');

        const cancelEditGatewayBtn =
            e.target.closest('.gateway-cancel-btn');

        // ۱) افزودن/ویرایش آفر وال
        if (addOfferwallBtn || editOfferwallBtn) {
            e.preventDefault();

            const url =
                (addOfferwallBtn || editOfferwallBtn).dataset.url;

            loadUrl(url, contentArea);

            return;
        }

        // ۲) لغو فرم آفر وال
        if (cancelOfferwallBtn) {
            e.preventDefault();

            reloadActiveTab();

            return;
        }

        // ۳) نمایش فرم افزودن Gateway
        if (addGatewayBtn) {
            e.preventDefault();

            const addForm =
                document.getElementById('gateway-add-form');

            if (addForm) {

                addForm.style.display = 'block';

                addForm.querySelectorAll('input').forEach(input => {

                    if (
                        input.type !== 'hidden' &&
                        input.type !== 'checkbox' &&
                        input.name !== '_token'
                    ) {
                        input.value = '';
                    }

                });
            }

            return;
        }

        // ۴) لغو فرم افزودن Gateway
        if (cancelAddGatewayBtn) {
            e.preventDefault();

            const addForm =
                document.getElementById('gateway-add-form');

            if (addForm) {
                addForm.style.display = 'none';
            }

            return;
        }

        // ۵) نمایش فرم ویرایش Gateway
        if (editGatewayBtn) {
            e.preventDefault();

            const card =
                editGatewayBtn.closest('[data-gateway-card]');

            if (card) {

                const display =
                    card.querySelector('.gateway-display');

                const editForm =
                    card.querySelector('.gateway-edit-form');

                if (display) {
                    display.style.display = 'none';
                }

                if (editForm) {
                    editForm.style.display = 'block';
                }
            }

            return;
        }

        // ۶) لغو ویرایش Gateway
        if (cancelEditGatewayBtn) {
            e.preventDefault();

            const card =
                cancelEditGatewayBtn.closest('[data-gateway-card]');

            if (card) {

                const display =
                    card.querySelector('.gateway-display');

                const editForm =
                    card.querySelector('.gateway-edit-form');

                if (editForm) {
                    editForm.style.display = 'none';
                }

                if (display) {
                    display.style.display = 'block';
                }
            }

            return;
        }
    });

    // ============================================================
    // Offerwall Network Field Toggle
    // Monlix <-> CPAlead <-> Offerwall.GG
    // ============================================================

    function updateOfferwallNetworkFields() {

        const networkSelect =
            contentArea.querySelector('#offerwall-code');

        if (!networkSelect) {
            return;
        }

        const monlixField =
            contentArea.querySelector('#monlix-app-id-field');

        const cpaleadField =
            contentArea.querySelector('#cpalead-slug-field');

        const ggField =
            contentArea.querySelector('#gg-public-key-field');

        const monlixInput =
            contentArea.querySelector('#monlix-app-id');

        const cpaleadInput =
            contentArea.querySelector('#cpalead-slug');

        const ggInput =
            contentArea.querySelector('#gg-public-key');

        /*
        |--------------------------------------------------------------------------
        | اگر یکی از فیلدها وجود نداشت، ادامه نده
        |--------------------------------------------------------------------------
        */

        if (
            !monlixField ||
            !cpaleadField ||
            !ggField ||
            !monlixInput ||
            !cpaleadInput ||
            !ggInput
        ) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | ابتدا همه فیلدهای اختصاصی را مخفی و required را غیرفعال کن
        |--------------------------------------------------------------------------
        */

        monlixField.style.display = 'none';
        cpaleadField.style.display = 'none';
        ggField.style.display = 'none';

        monlixInput.required = false;
        cpaleadInput.required = false;
        ggInput.required = false;

        /*
        |--------------------------------------------------------------------------
        | شبکه انتخاب‌شده
        |--------------------------------------------------------------------------
        */

        const network = networkSelect.value;

        /*
        |--------------------------------------------------------------------------
        | Monlix
        |--------------------------------------------------------------------------
        */

        if (network === 'monlix') {

            monlixField.style.display = '';
            monlixInput.required = true;

        }

        /*
        |--------------------------------------------------------------------------
        | CPAlead
        |--------------------------------------------------------------------------
        */

        else if (network === 'cpalead') {

            cpaleadField.style.display = '';
            cpaleadInput.required = true;

        }

        /*
        |--------------------------------------------------------------------------
        | Offerwall.GG
        |--------------------------------------------------------------------------
        */

        else if (network === 'gg') {

            ggField.style.display = '';
            ggInput.required = true;

        }
    }

    // ============================================================
    // تغییر Network
    // ============================================================

    contentArea.addEventListener('change', function (e) {

        if (e.target && e.target.id === 'offerwall-code') {
            updateOfferwallNetworkFields();
        }

    });

    // ============================================================
    // فرم Offerwall با AJAX وارد contentArea می‌شود.
    // بعد از وارد شدن فرم وضعیت فیلدها را تنظیم می‌کنیم.
    // ============================================================

    const offerwallObserver =
        new MutationObserver(function () {

            updateOfferwallNetworkFields();

        });

    offerwallObserver.observe(contentArea, {
        childList: true,
        subtree: true
    });

    // ============================================================
    // وضعیت اولیه
    // ============================================================

    updateOfferwallNetworkFields();

});