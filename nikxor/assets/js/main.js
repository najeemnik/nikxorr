/**
 * NiKXor - Business & Inventory Management System
 * Vanilla JavaScript Utilities & Form Enhancements
 */

document.addEventListener('DOMContentLoaded', function() {
    initNumberNormalization();
    initConfirmDialogs();
    initSalesCalculator();
    initTableSearch();
    initMobileNav();
});

const digitMap = {
    '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4',
    '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9',
    '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4',
    '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9',
    '٫': '.', '٬': ''
};

/**
 * Localizes a number for display: Persian digits in RTL (Dari/Pashto) mode,
 * Latin digits in English mode. Mirrors PHP to_persian_num().
 */
const __FA_DIGITS = '۰۱۲۳۴۵۶۷۸۹';
function appNum(value, fractionDigits) {
    let n = Number(value || 0);
    let s = (typeof fractionDigits === 'number') ? n.toFixed(fractionDigits) : n.toLocaleString('en-US');
    if (document.documentElement.getAttribute('dir') === 'rtl') {
        s = s.replace(/[0-9]/g, d => __FA_DIGITS[+d]);
    }
    return s;
}

function normalizeDigits(str) {
    if (str === null || str === undefined) return '';
    let result = str.toString();
    for (const [k, v] of Object.entries(digitMap)) {
        if (result.includes(k)) {
            result = result.split(k).join(v);
        }
    }
    return result;
}

function insertTextAtCursor(el, text) {
    if (el.selectionStart !== undefined && el.selectionEnd !== undefined) {
        const start = el.selectionStart;
        const end = el.selectionEnd;
        const val = el.value || '';
        el.value = val.substring(0, start) + text + val.substring(end);
        el.selectionStart = el.selectionEnd = start + text.length;
    } else {
        el.value = (el.value || '') + text;
    }
}

document.addEventListener('keydown', function(e) {
    if (!e.target || !['INPUT', 'TEXTAREA'].includes(e.target.tagName)) return;
    const input = e.target;

    if (digitMap.hasOwnProperty(e.key)) {
        const mappedChar = digitMap[e.key];
        if (input.type === 'number') {
            try {
                input.type = 'text';
                input.setAttribute('inputmode', 'decimal');
                input.setAttribute('data-converted-number', '1');
            } catch (err) {}
        }
        e.preventDefault();
        insertTextAtCursor(input, mappedChar);
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
}, true);

function initNumberNormalization() {
    document.querySelectorAll('input[type="number"]').forEach(function(input) {
        try {
            input.type = 'text';
            input.setAttribute('inputmode', 'decimal');
            input.setAttribute('data-converted-number', '1');
        } catch (err) {}
    });

    document.querySelectorAll('input, textarea').forEach(function(input) {
        input.addEventListener('input', function() {
            const currentVal = this.value;
            const normalized = normalizeDigits(currentVal);
            if (currentVal !== normalized) {
                const start = this.selectionStart;
                this.value = normalized;
                if (start !== null && typeof this.setSelectionRange === 'function') {
                    try { this.setSelectionRange(start, start); } catch (err) {}
                }
            }
        });

        input.addEventListener('paste', function() {
            setTimeout(() => { this.value = normalizeDigits(this.value); }, 10);
        });
    });

    document.querySelectorAll('form').forEach(function(form) {
        form.addEventListener('submit', function() {
            form.querySelectorAll('input, textarea').forEach(function(field) {
                if (field.value) field.value = normalizeDigits(field.value);
            });
        });
    });
}

function initConfirmDialogs() {
    const fallbackConfirm = (window.NIKXOR_I18N && window.NIKXOR_I18N.confirmAction)
        ? window.NIKXOR_I18N.confirmAction
        : 'Are you sure you want to proceed with this action?';

    document.querySelectorAll('[data-confirm]').forEach(function(el) {
        el.addEventListener('click', function(e) {
            if (this.classList.contains('logout-btn') || (this.href && this.href.includes('logout.php'))) {
                return true;
            }
            const message = this.getAttribute('data-confirm') || fallbackConfirm;
            try {
                if (!confirm(message)) {
                    e.preventDefault();
                    return false;
                }
            } catch (err) {
                return true;
            }
        });
    });
}

function initSalesCalculator() {
    const productSelect = document.getElementById('sale_product_select');
    if (!productSelect) return;

    const i18n = window.NIKXOR_I18N || { currency: 'AFN', unitPiece: 'pcs', noSpecs: 'No specifications' };
    const qtyInput        = document.getElementById('sale_quantity');
    const priceInput      = document.getElementById('sale_price');
    const totalDisplay    = document.getElementById('sale_total_display');
    const profitDisplay   = document.getElementById('sale_profit_display');
    const stockBadge      = document.getElementById('product_stock_badge');
    const specsDisplay    = document.getElementById('product_specs_display');
    const purchaseDisplay = document.getElementById('product_purchase_display');

    function updateCalculations() {
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        if (!selectedOption || !selectedOption.value) {
            if (stockBadge) stockBadge.textContent = '-';
            if (specsDisplay) specsDisplay.textContent = '-';
            if (purchaseDisplay) purchaseDisplay.textContent = '-';
            if (totalDisplay) totalDisplay.textContent = '0 ' + i18n.currency;
            if (profitDisplay) profitDisplay.textContent = '0 ' + i18n.currency;
            return;
        }

        const availableStock = parseFloat(selectedOption.getAttribute('data-stock') || 0);
        const purchasePrice  = parseFloat(selectedOption.getAttribute('data-purchase') || 0);
        const expensePerItem = parseFloat(selectedOption.getAttribute('data-expense') || 0);
        const specs          = selectedOption.getAttribute('data-specs') || i18n.noSpecs;

        if (stockBadge) {
            stockBadge.textContent = availableStock + ' ' + i18n.unitPiece;
            if (availableStock <= 0) stockBadge.className = 'badge badge-danger';
            else if (availableStock <= 3) stockBadge.className = 'badge badge-warning';
            else stockBadge.className = 'badge badge-success';
        }

        if (specsDisplay) specsDisplay.textContent = specs;
        if (purchaseDisplay) purchaseDisplay.textContent = appNum(purchasePrice,0) + ' ' + i18n.currency;

        if (priceInput && (!priceInput.value || parseFloat(priceInput.value) === 0)) {
            const suggestedSale = purchasePrice + expensePerItem;
            if (suggestedSale > 0) priceInput.value = suggestedSale;
        }

        const enteredQty   = parseFloat(normalizeDigits(qtyInput ? qtyInput.value : 1)) || 0;
        const enteredPrice = parseFloat(normalizeDigits(priceInput ? priceInput.value : 0)) || 0;

        if (qtyInput) {
            qtyInput.style.borderColor = (enteredQty > availableStock) ? '#ef4444' : '';
        }

        const totalAmount = enteredQty * enteredPrice;
        const unitCost    = purchasePrice + expensePerItem;
        const totalProfit = (enteredPrice - unitCost) * enteredQty;

        if (totalDisplay) totalDisplay.textContent = appNum(totalAmount,0) + ' ' + i18n.currency;
        if (profitDisplay) {
            profitDisplay.textContent = appNum(totalProfit,0) + ' ' + i18n.currency;
            profitDisplay.style.color = (totalProfit < 0) ? '#ef4444' : '#15803d';
        }
    }

    productSelect.addEventListener('change', updateCalculations);
    if (qtyInput) qtyInput.addEventListener('input', updateCalculations);
    if (priceInput) priceInput.addEventListener('input', updateCalculations);
    updateCalculations();
}

function initTableSearch() {
    document.querySelectorAll('[data-table-search]').forEach(function(input) {
        const tableId = input.getAttribute('data-table-search');
        const table = document.getElementById(tableId);
        if (!table) return;

        input.addEventListener('keyup', function() {
            const query = normalizeDigits(this.value.toLowerCase().trim());
            table.querySelectorAll('tbody tr').forEach(function(row) {
                const text = normalizeDigits(row.textContent.toLowerCase());
                row.style.display = (text.indexOf(query) !== -1) ? '' : 'none';
            });
        });
    });
}

function initMobileNav() {
    const toggleBtn = document.getElementById('mobileMenuToggle');
    const sidebar   = document.querySelector('.app-sidebar');
    const overlay   = document.getElementById('mobileNavOverlay');
    const closeBtn  = document.getElementById('sidebarCloseBtn');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('sidebar-open');
        if (overlay) overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('sidebar-open');
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (sidebar && sidebar.classList.contains('sidebar-open')) closeSidebar();
            else openSidebar();
        });
    }
    if (closeBtn) closeBtn.addEventListener('click', function(e) { e.preventDefault(); closeSidebar(); });
    if (overlay) overlay.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeSidebar(); });
}
