/* ==========================================================================
   HRMS - HR Settings page
   Handles all CRUD for hr/settings.php through the JSON endpoint
   (hr/settings_api.php). No dependency on any other script.
   ========================================================================== */
(function () {
    'use strict';

    var cfg = window.HRMS_SETTINGS || {};
    var API = cfg.api || '';
    var CSRF = cfg.csrf || '';

    // Which page container is refreshed for each entity.
    var TARGETS = {
        company: 'companyCard',
        leave: 'leaveRows',
        policy: 'policyRows',
        department: 'departmentList',
        designation: 'designationList',
        holiday: 'holidayRows'
    };

    function prefix(endpoint) {
        return (endpoint || '').split('.')[0];
    }

    /* ------------------------------ UI helpers ------------------------------ */

    function toast(message, type) {
        if (!message) {
            return;
        }
        var box = document.getElementById('settingsToast');
        if (!box) {
            return;
        }

        var el = document.createElement('div');
        el.className = 'alert alert-' + (type || 'success') + ' app-alert shadow-sm';
        el.setAttribute('role', 'alert');
        el.innerHTML = '<i class="bi bi-' + (type === 'danger' ? 'exclamation-octagon-fill' : 'check-circle-fill')
            + ' me-2"></i>' + message;
        box.appendChild(el);

        setTimeout(function () {
            el.remove();
        }, 4000);
    }

    function showError(form, message) {
        var box = form.querySelector('.settings-form-error');
        if (!box) {
            toast(message, 'danger');
            return;
        }
        box.textContent = message;
        box.classList.remove('d-none');
    }

    function clearError(form) {
        var box = form.querySelector('.settings-form-error');
        if (box) {
            box.textContent = '';
            box.classList.add('d-none');
        }
    }

    /* --------------------------- Form utilities ----------------------------- */

    function setField(form, name, value) {
        var field = form.elements[name];
        if (!field || typeof field.type === 'undefined') {
            return;
        }
        if (field.type === 'checkbox') {
            field.checked = value === 1 || value === '1' || value === true;
        } else if (field.type !== 'file') {
            field.value = (value === null || value === undefined) ? '' : value;
        }
    }

    function fillForm(form, data) {
        Object.keys(data).forEach(function (key) {
            setField(form, key, data[key]);
        });
    }

    function closeModal(form) {
        var modalEl = form.closest('.modal');
        if (!modalEl || !window.bootstrap) {
            return;
        }
        var instance = window.bootstrap.Modal.getInstance(modalEl);
        if (instance) {
            instance.hide();
        }
    }

    /* ------------------------------ Requests -------------------------------- */

    function post(endpoint, formData) {
        formData.append('csrf_token', CSRF);
        return fetch(API + '?action=' + encodeURIComponent(endpoint), {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            return response.json();
        });
    }

    function applyResult(endpoint, res) {
        var key = prefix(endpoint);
        var id = TARGETS[key];

        if (id && res.html !== undefined) {
            var target = document.getElementById(id);
            if (target) {
                target.innerHTML = res.html;
            }
        }
        if (key === 'schedule') {
            var note = document.getElementById('scheduleSaved');
            if (note) {
                note.textContent = 'Saved just now.';
            }
        }
    }

    function submitForm(form) {
        clearError(form);

        var submit = form.querySelector('[type="submit"]');
        var endpoint = form.dataset.endpoint;
        if (submit) {
            submit.disabled = true;
        }

        post(endpoint, new FormData(form))
            .then(function (res) {
                if (!res.ok) {
                    showError(form, res.message || 'Unable to save. Please review the form.');
                    return;
                }
                applyResult(endpoint, res);
                closeModal(form);
                toast(res.message, 'success');
            })
            .catch(function () {
                showError(form, 'Something went wrong. Please try again.');
            })
            .then(function () {
                if (submit) {
                    submit.disabled = false;
                }
            });
    }

    /* --------------------- Modal open: reset + populate --------------------- */

    document.querySelectorAll('.modal').forEach(function (modal) {
        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            if (!trigger) {
                return;
            }

            var form = modal.querySelector('form[data-endpoint]');

            if (form) {
                form.reset();
                clearError(form);
            }

            // Shared department/designation modal: switch endpoint + heading.
            if (modal.id === 'nameModal' && trigger.dataset.endpoint) {
                if (form) {
                    form.dataset.endpoint = trigger.dataset.endpoint;
                }
                var labelEl = document.getElementById('nameModalLabel');
                if (labelEl && trigger.dataset.modalLabel) {
                    labelEl.textContent = trigger.dataset.modalLabel;
                }
            }

            var record = trigger.dataset.record;
            if (record && form) {
                try {
                    fillForm(form, JSON.parse(record));
                } catch (e) {
                    /* ignore malformed record */
                }
            }

            if (modal.id === 'policyViewModal' && record) {
                try {
                    renderPolicyView(JSON.parse(record));
                } catch (e) {
                    /* ignore malformed record */
                }
            }
        });
    });

    function renderPolicyView(data) {
        var active = data.is_active == 1; // eslint-disable-line eqeqeq

        document.getElementById('policyViewTitle').textContent = data.title || 'Policy';
        document.getElementById('policyViewCategory').textContent = data.category || 'General';
        document.getElementById('policyViewDate').textContent = data.effective_date || 'No effective date';

        var status = document.getElementById('policyViewStatus');
        status.textContent = active ? 'Active' : 'Inactive';
        status.className = 'badge badge-soft ' + (active ? 'bg-success' : 'bg-secondary');

        document.getElementById('policyViewContent').textContent = data.content || 'No content provided.';
    }

    /* ------------------------------- Events --------------------------------- */

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.matches || !form.matches('form.settings-form[data-endpoint]')) {
            return;
        }
        event.preventDefault();
        submitForm(form);
    });

    document.addEventListener('click', function (event) {
        var btn = event.target.closest('.settings-delete');
        if (!btn) {
            return;
        }
        event.preventDefault();

        var label = btn.dataset.label || 'this record';
        var confirmText = btn.dataset.confirmText || ('Delete "' + label + '"? This action cannot be undone.');
        if (!window.confirm(confirmText)) {
            return;
        }

        var endpoint = btn.dataset.endpoint;
        var data = new FormData();
        data.append('id', btn.dataset.id || '');

        btn.disabled = true;
        post(endpoint, data)
            .then(function (res) {
                if (!res.ok) {
                    toast(res.message || 'Unable to delete.', 'danger');
                    return;
                }
                applyResult(endpoint, res);
                toast(res.message, 'success');
            })
            .catch(function () {
                toast('Something went wrong. Please try again.', 'danger');
            })
            .then(function () {
                btn.disabled = false;
            });
    });
})();
