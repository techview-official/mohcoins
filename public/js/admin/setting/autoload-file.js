document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    console.log('MOHCoins settings JS loaded - TEST 123');

    const contentArea = document.getElementById('settings-dynamic-content');

    if (!contentArea) return;

    let activeTab = 'commission';

    const tabUrls = {};


    // ============================================================
    // ذخیره URL تب‌ها
    // ============================================================

    document.querySelectorAll('.nav-item').forEach(btn => {
        tabUrls[btn.dataset.tab] = btn.dataset.url;
    });


    // ============================================================
    // توابع کمکی
    // ============================================================

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');

        if (meta) return meta.content;

        const input = document.querySelector('input[name="_token"]');

        return input ? input.value : '';
    }


    // ============================================================
    // بارگذاری محتوای تب‌ها با AJAX
    // ============================================================

    function loadUrl(url, target) {
        target.innerHTML = `
            <div class="settings-loading">
                <i class="fas fa-spinner fa-spin"></i>
                Loading...
            </div>
        `;

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html',
                'X-CSRF-TOKEN': getCsrfToken()
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`Server error: ${response.status}`);
            }

            return response.text();
        })
        .then(html => {
            target.innerHTML = html;
        })
        .catch(error => {
            console.error('Load error:', error);

            target.innerHTML = `
                <div class="settings-error">
                    Error loading content. Please try again.
                </div>
            `;
        });
    }


    // ============================================================
    // بارگذاری مجدد تب فعال
    // ============================================================

    function reloadActiveTab() {
        if (activeTab && tabUrls[activeTab]) {
            loadUrl(tabUrls[activeTab], contentArea);
        }
    }


    // ============================================================
    // ارسال فرم‌ها با AJAX
    // ============================================================

    async function submitFormAjax(form) {
        const formData = new FormData(form);

        // اطمینان از وجود CSRF Token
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
                }
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {

                if (response.status === 422 && data.errors) {
                    let errorMsg = '';

                    Object.values(data.errors).forEach(errArr => {
                        errorMsg += errArr.join('\n') + '\n';
                    });

                    throw new Error(errorMsg || 'Validation error');
                }

                throw new Error(
                    data.message ||
                    `Request failed with status ${response.status}`
                );
            }

            return {
                success: true,
                data: data
            };

        } catch (error) {
            console.error('Submit error:', error);

            return {
                success: false,
                message: error.message
            };
        }
    }


    // ============================================================
    // مدیریت کلیک روی تب‌ها
    // ============================================================

    document.querySelectorAll('.nav-item').forEach(button => {

        button.addEventListener('click', function (e) {
            e.preventDefault();

            document.querySelectorAll('.nav-item').forEach(btn => {
                btn.classList.remove('active');
            });

            this.classList.add('active');

            activeTab = this.dataset.tab;

            loadUrl(this.dataset.url, contentArea);
        });

    });


    // ============================================================
    // مدیریت کلیک‌های داخل محتوای داینامیک
    // Event Delegation
    // ============================================================

    contentArea.addEventListener('click', function (e) {

        // --------------------------------------------------------
        // Offerwall
        // --------------------------------------------------------

        const addOfferwallBtn =
            e.target.closest('#btn-show-add-form');

        const editOfferwallBtn =
            e.target.closest('.btn-show-edit-form');

        const cancelOfferwallBtn =
            e.target.closest('#btn-cancel-form');


        // --------------------------------------------------------
        // Gateway
        // --------------------------------------------------------

        const addGatewayBtn =
            e.target.closest('#btn-add-gateway');

        const cancelAddGatewayBtn =
            e.target.closest('#btn-cancel-add');

        const editGatewayBtn =
            e.target.closest('.gateway-edit-btn');

        const cancelEditGatewayBtn =
            e.target.closest('.gateway-cancel-btn');


        // --------------------------------------------------------
        // Resend
        // --------------------------------------------------------

        const editResendBtn =
            e.target.closest('.resend-edit-btn');

        const cancelResendBtn =
            e.target.closest('.resend-cancel-btn');


        // ========================================================
        // ۱. افزودن یا ویرایش Offerwall
        // ========================================================

        if (addOfferwallBtn || editOfferwallBtn) {
            e.preventDefault();

            const button = addOfferwallBtn || editOfferwallBtn;
            const url = button.dataset.url;

            if (url) {
                loadUrl(url, contentArea);
            }

            return;
        }


        // ========================================================
        // ۲. لغو فرم Offerwall
        // ========================================================

        if (cancelOfferwallBtn) {
            e.preventDefault();

            reloadActiveTab();

            return;
        }


        // ========================================================
        // ۳. نمایش فرم افزودن Gateway
        // ========================================================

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


        // ========================================================
        // ۴. لغو فرم افزودن Gateway
        // ========================================================

        if (cancelAddGatewayBtn) {
            e.preventDefault();

            const addForm =
                document.getElementById('gateway-add-form');

            if (addForm) {
                addForm.style.display = 'none';
            }

            return;
        }


        // ========================================================
        // ۵. نمایش فرم ویرایش Gateway
        // ========================================================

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


        // ========================================================
        // ۶. لغو ویرایش Gateway
        // ========================================================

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


        // ========================================================
        // ۷. نمایش فرم ویرایش Resend
        // ========================================================

        if (editResendBtn) {
            e.preventDefault();

            const card =
                editResendBtn.closest('[data-resend-card]');

            if (card) {
                const display =
                    card.querySelector('.resend-display');

                const editForm =
                    card.querySelector('.resend-edit-form');

                if (display) {
                    display.style.display = 'none';
                }

                if (editForm) {
                    editForm.style.display = 'block';
                }

                console.log('Resend edit form opened.');
            } else {
                console.error(
                    'Resend card not found. Check data-resend-card.'
                );
            }

            return;
        }


        // ========================================================
        // ۸. لغو ویرایش Resend
        // ========================================================

        if (cancelResendBtn) {
            e.preventDefault();

            const card =
                cancelResendBtn.closest('[data-resend-card]');

            if (card) {
                const display =
                    card.querySelector('.resend-display');

                const editForm =
                    card.querySelector('.resend-edit-form');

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
    // مدیریت ارسال فرم‌ها با AJAX
    // ============================================================

    contentArea.addEventListener('submit', async function (e) {

        const form = e.target;

        // فقط فرم‌های داخل partial-section
        if (!form.closest('.partial-section')) {
            return;
        }

        e.preventDefault();


        // --------------------------------------------------------
        // تأیید حذف
        // --------------------------------------------------------

        if (form.classList.contains('delete-ajax-form')) {

            if (!confirm('Are you sure you want to delete this?')) {
                return;
            }

        }


        // --------------------------------------------------------
        // ارسال فرم
        // --------------------------------------------------------

        const result = await submitFormAjax(form);

        if (result.success) {

            reloadActiveTab();

        } else {

            alert(result.message || 'Operation failed.');

        }

    });


    // ============================================================
    // Offerwall Network Field Toggle
    // Monlix <-> CPAlead <-> Offerwall.GG
    // ============================================================

    function updateOfferwallNetworkFields() {

        const networkSelect =
            contentArea.querySelector('#offerwall-code');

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


        if (
            !networkSelect ||
            !monlixField ||
            !cpaleadField ||
            !ggField ||
            !monlixInput ||
            !cpaleadInput ||
            !ggInput
        ) {
            return;
        }


        // CPAlead
        if (networkSelect.value === 'cpalead') {

            cpaleadField.style.display = '';
            monlixField.style.display = 'none';
            ggField.style.display = 'none';

            cpaleadInput.required = true;
            monlixInput.required = false;
            ggInput.required = false;


        // Offerwall.GG
        } else if (networkSelect.value === 'gg') {

            ggField.style.display = '';
            monlixField.style.display = 'none';
            cpaleadField.style.display = 'none';

            ggInput.required = true;
            monlixInput.required = false;
            cpaleadInput.required = false;


        // Monlix
        } else {

            monlixField.style.display = '';
            cpaleadField.style.display = 'none';
            ggField.style.display = 'none';

            monlixInput.required = true;
            cpaleadInput.required = false;
            ggInput.required = false;

        }

    }


    // ============================================================
    // تغییر شبکه Offerwall
    // ============================================================

    contentArea.addEventListener('change', function (e) {

        if (e.target.id === 'offerwall-code') {
            updateOfferwallNetworkFields();
        }

    });


    // ============================================================
    // تشخیص بارگذاری مجدد محتوای Offerwall
    // ============================================================

    const offerwallObserver = new MutationObserver(function () {

        updateOfferwallNetworkFields();

    });


    offerwallObserver.observe(contentArea, {
        childList: true,
        subtree: true
    });


    // ============================================================
    // تنظیم وضعیت اولیه فیلدهای Offerwall
    // ============================================================

    updateOfferwallNetworkFields();

});