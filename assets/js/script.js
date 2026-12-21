/* ==========================================================================
   HRMS - Frontend behaviour
   Vanilla JavaScript, no dependencies (Bootstrap bundle is loaded separately).
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {
    initSidebar();
    initPasswordToggles();
    initAutoDismissAlerts();
    initTableFilters();
    initConfirmForms();
    initClock();
    initCharts();
});

/* ---------------------------------------------------------------- Sidebar */
function initSidebar() {
    var sidebar = document.getElementById('appSidebar');
    var toggle = document.getElementById('sidebarToggle');
    var backdrop = document.getElementById('sidebarBackdrop');

    if (!sidebar || !toggle) {
        return;
    }

    function open() {
        sidebar.classList.add('open');
        if (backdrop) {
            backdrop.classList.add('show');
        }
    }

    function close() {
        sidebar.classList.remove('open');
        if (backdrop) {
            backdrop.classList.remove('show');
        }
    }

    toggle.addEventListener('click', function () {
        sidebar.classList.contains('open') ? close() : open();
    });

    if (backdrop) {
        backdrop.addEventListener('click', close);
    }

    sidebar.querySelectorAll('.sidebar-link').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                close();
            }
        });
    });
}

/* ------------------------------------------------- Password visibility */
function initPasswordToggles() {
    document.querySelectorAll('[data-pw-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.querySelector(button.getAttribute('data-pw-toggle'));
            if (!input) {
                return;
            }

            var isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');
            button.innerHTML = '<i class="bi bi-' + (isPassword ? 'eye-slash' : 'eye') + '"></i>';
            button.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        });
    });
}

/* --------------------------------------------------- Auto dismiss alerts */
function initAutoDismissAlerts() {
    document.querySelectorAll('.app-alert.alert-success, .app-alert.alert-info').forEach(function (alert) {
        setTimeout(function () {
            if (window.bootstrap && window.bootstrap.Alert) {
                window.bootstrap.Alert.getOrCreateInstance(alert).close();
            }
        }, 5000);
    });
}

/* ------------------------------------------------- Table search & filter */
/**
 * Markup contract:
 *   <div data-table-tools>
 *     <input data-table-search>
 *     <select data-table-filter="department">...
 *   <table data-table>
 *     <tbody><tr data-search="text" data-department="IT">
 */
function initTableFilters() {
    document.querySelectorAll('[data-table-tools]').forEach(function (tools) {
        var search = tools.querySelector('[data-table-search]');
        var filters = tools.querySelectorAll('[data-table-filter]');
        var table = tools.getAttribute('data-table-tools')
            ? document.querySelector(tools.getAttribute('data-table-tools'))
            : null;

        if (!table) {
            var scope = tools.parentElement;
            table = scope ? scope.querySelector('table[data-table]') : null;
        }

        if (!table) {
            return;
        }

        var rows = table.querySelectorAll('tbody tr[data-search]');
        var countSelector = tools.getAttribute('data-table-count');
        var counter = countSelector ? document.querySelector(countSelector) : null;

        function apply() {
            var query = search ? search.value.trim().toLowerCase() : '';
            var visible = 0;

            rows.forEach(function (row) {
                var matchesSearch = query === '' || (row.getAttribute('data-search') || '').indexOf(query) !== -1;
                var matchesFilters = true;

                filters.forEach(function (filter) {
                    var field = filter.getAttribute('data-table-filter');
                    var value = filter.value;
                    if (value && value !== 'all') {
                        if ((row.getAttribute('data-' + field) || '') !== value) {
                            matchesFilters = false;
                        }
                    }
                });

                var show = matchesSearch && matchesFilters;
                row.style.display = show ? '' : 'none';
                if (show) {
                    visible++;
                }
            });

            if (counter) {
                counter.textContent = visible;
            }

            var emptyRow = table.querySelector('tr[data-empty-row]');
            if (emptyRow) {
                emptyRow.style.display = visible === 0 ? '' : 'none';
            }
        }

        if (search) {
            search.addEventListener('input', apply);
        }
        filters.forEach(function (filter) {
            filter.addEventListener('change', apply);
        });

        apply();
    });
}

/* ------------------------------------------------------- Confirm submits */
function initConfirmForms() {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });
}

/* --------------------------------------------------------- Live clock */
function initClock() {
    var clock = document.querySelector('[data-clock]');
    if (!clock) {
        return;
    }

    function tick() {
        var now = new Date();
        clock.textContent = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }

    tick();
    setInterval(tick, 1000);
}

/* --------------------------------------------------------------- Charts */
/**
 * Renders every chart declared by the page in window.HRMS_CHARTS.
 * Each entry: { id: 'canvasId', config: { ...Chart.js config } }
 */
function initCharts() {
    if (!window.Chart || !Array.isArray(window.HRMS_CHARTS)) {
        return;
    }

    window.HRMS_CHARTS.forEach(function (chart) {
        var canvas = document.getElementById(chart.id);
        if (!canvas) {
            return;
        }
        new Chart(canvas, chart.config);
    });
}
