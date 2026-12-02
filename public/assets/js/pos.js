// POS State
let posCart = [];
let posTotalAmount = 0;
let pendingPosOrderKey = null;
const POS_DRAFT_KEY = 'kt_pos_draft_v1';
const POS_DRAFT_MAX_AGE = 8 * 60 * 60 * 1000;
let restoredPosDraft = false;

function formatRupiah(amount) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function restorePosDraft() {
    try {
        const rawDraft = sessionStorage.getItem(POS_DRAFT_KEY);
        if (!rawDraft) return;

        const draft = JSON.parse(rawDraft);
        if (!draft || !Array.isArray(draft.cart) || Date.now() - Number(draft.updatedAt || 0) > POS_DRAFT_MAX_AGE) {
            sessionStorage.removeItem(POS_DRAFT_KEY);
            return;
        }

        posCart = draft.cart.filter(item => item && item.id && Number(item.qty) > 0);
        const tableSelect = document.getElementById('posTable');
        if (tableSelect && [...tableSelect.options].some(option => option.value === String(draft.tableId || ''))) {
            tableSelect.value = String(draft.tableId || '');
        }
        restoredPosDraft = posCart.length > 0;
    } catch (error) {
        sessionStorage.removeItem(POS_DRAFT_KEY);
    }
}

function persistPosDraft() {
    const status = document.getElementById('posDraftStatus');
    if (posCart.length === 0) {
        try { sessionStorage.removeItem(POS_DRAFT_KEY); } catch (error) {}
        if (status) status.innerText = 'Siap menerima pesanan';
        return;
    }

    try {
        sessionStorage.setItem(POS_DRAFT_KEY, JSON.stringify({
            cart: posCart,
            tableId: document.getElementById('posTable')?.value || '',
            updatedAt: Date.now()
        }));
    } catch (error) {}

    if (status) {
        status.innerText = restoredPosDraft ? 'Draft dipulihkan' : 'Tersimpan otomatis';
    }
    restoredPosDraft = false;
}

function clearPosDraft() {
    try { sessionStorage.removeItem(POS_DRAFT_KEY); } catch (error) {}
}

let posCurrentProductForOptions = null;
let posCurrentOptionsData = [];

function openPosOptionsModal(product) {
    posCurrentProductForOptions = product;
    document.getElementById('posOptProductName').innerText = product.name;
    document.getElementById('posOptBasePrice').innerText = formatRupiah(product.price);
    document.getElementById('posOptSubtotal').innerText = formatRupiah(product.price);
    document.getElementById('posOptList').innerHTML = '';
    document.getElementById('posOptNote').value = '';
    
    document.getElementById('posOptLoading').style.display = 'block';
    document.getElementById('posOptContainer').style.display = 'none';
    document.getElementById('posOptionsModal').style.display = 'flex';
    
    fetch(baseUrl + '/api/product/options/' + product.id)
        .then(res => res.json())
        .then(data => {
            document.getElementById('posOptLoading').style.display = 'none';
            document.getElementById('posOptContainer').style.display = 'block';
            
            if (data.status === 'success') {
                posCurrentOptionsData = data.options;
                renderPosOptions(posCurrentOptionsData);
                // focus on note for quick typing
                setTimeout(() => document.getElementById('posOptNote').focus(), 100);
            } else {
                alert('Gagal memuat pilihan');
                closePosOptionsModal();
            }
        })
        .catch(err => {
            document.getElementById('posOptLoading').innerText = 'Gagal memuat.';
        });
}

function renderPosOptions(options) {
    const container = document.getElementById('posOptList');
    container.innerHTML = '';
    
    options.forEach(opt => {
        const div = document.createElement('div');
        div.className = 'mb-3';
        const isRequired = opt.is_required == 1;
        
        let html = `<strong>${escapeHtml(opt.name)}</strong> ${isRequired ? '<span class="text-danger">*</span>' : ''}<br>`;
        const firstAvailableIndex = opt.values.findIndex(val => val.is_available == 1);
        
        opt.values.forEach((val, idx) => {
            const inputType = isRequired ? 'radio' : 'checkbox';
            const inputName = `pos_opt_${opt.id}`;
            const inputId = `pos_val_${val.id}`;
            const priceText = val.additional_price > 0 ? ` (+${formatRupiah(val.additional_price)})` : '';
            
            const isAvailable = val.is_available == 1;
            const disabledAttr = !isAvailable ? 'disabled' : '';
            const outOfStockText = !isAvailable ? '<span class="text-danger ml-1">(Habis)</span>' : '';
            
            // Only auto-check if it's available
            const checked = (isRequired && idx === firstAvailableIndex && isAvailable) ? 'checked' : '';
            const optionLabel = escapeHtml(`${opt.name}: ${val.value_name}`);
            
            html += `
                <div class="form-check" style="margin-bottom: 5px;">
                    <input class="form-check-input pos-opt-input" type="${inputType}" name="${inputName}" id="${inputId}" value="${val.id}" data-price="${val.additional_price}" data-name="${optionLabel}" onchange="calculatePosOptSubtotal()" ${checked} ${disabledAttr}>
                    <label class="form-check-label ${!isAvailable ? 'text-muted' : ''}" for="${inputId}" style="font-size: 14px;">
                        ${escapeHtml(val.value_name)} <span class="text-secondary">${priceText}</span> ${outOfStockText}
                    </label>
                </div>
            `;
        });
        div.innerHTML = html;
        container.appendChild(div);
    });
    
    calculatePosOptSubtotal();
}

function calculatePosOptSubtotal() {
    let sub = parseFloat(posCurrentProductForOptions.price);
    document.querySelectorAll('.pos-opt-input:checked').forEach(el => {
        sub += parseFloat(el.getAttribute('data-price') || 0);
    });
    document.getElementById('posOptSubtotal').innerText = formatRupiah(sub);
    return sub;
}

function closePosOptionsModal() {
    document.getElementById('posOptionsModal').style.display = 'none';
    posCurrentProductForOptions = null;
    posCurrentOptionsData = [];
    document.getElementById('posSearch').focus(); // return focus
}

function submitPosOptionsToCart() {
    let selectedOptions = [];
    let isValid = true;
    
    posCurrentOptionsData.forEach(opt => {
        if (opt.is_required == 1) {
            const checked = document.querySelector(`input[name="pos_opt_${opt.id}"]:checked`);
            if (!checked) {
                alert(`Pilihan ${opt.name} wajib diisi.`);
                isValid = false;
            }
        }
    });
    
    if (!isValid) return;
    
    document.querySelectorAll('.pos-opt-input:checked').forEach(el => {
        selectedOptions.push({
            id: el.value,
            name: el.getAttribute('data-name'),
            price: parseFloat(el.getAttribute('data-price') || 0)
        });
    });
    
    const note = document.getElementById('posOptNote').value;
    const finalPrice = calculatePosOptSubtotal();
    
    addPosItem(posCurrentProductForOptions, selectedOptions, finalPrice, note);
    closePosOptionsModal();
}

function addPosItem(product, options = [], finalPrice = 0, note = '') {
    if (!product.available) {
        alert("Menu sedang habis.");
        return;
    }
    
    if (finalPrice === 0) finalPrice = product.price;
    pendingPosOrderKey = null;
    
    const optionsString = options.map(o => o.id).sort().join(',');
    const uniqueId = product.id + '_' + optionsString;
    
    const existing = posCart.find(i => i.uniqueId === uniqueId);
    if (existing) {
        existing.qty += 1;
        if (note) existing.note = (existing.note ? existing.note + ', ' : '') + note;
    } else {
        posCart.push({
            uniqueId: uniqueId,
            id: product.id,
            name: product.name,
            price: finalPrice,
            qty: 1,
            note: note,
            options: options
        });
    }
    renderPosCart();
}

function updatePosQty(uniqueId, change) {
    pendingPosOrderKey = null;
    const item = posCart.find(i => i.uniqueId === uniqueId);
    if (item) {
        item.qty += change;
        if (item.qty <= 0) {
            posCart = posCart.filter(i => i.uniqueId !== uniqueId);
        }
        renderPosCart();
    }
}

function updatePosNote(uniqueId, note) {
    pendingPosOrderKey = null;
    const item = posCart.find(i => i.uniqueId === uniqueId);
    if (item) {
        item.note = note;
        persistPosDraft();
    }
}

function clearPosCart() {
    if (confirm("Kosongkan keranjang?")) {
        posCart = [];
        pendingPosOrderKey = null;
        clearPosDraft();
        renderPosCart();
    }
}

function renderPosCart() {
    const container = document.getElementById('posCartItems');
    container.innerHTML = '';
    
    posTotalAmount = posCart.reduce((sum, item) => sum + (item.price * item.qty), 0);
    
    if (posCart.length === 0) {
        container.innerHTML = `
            <div class="pos-cart-empty">
                <span class="pos-cart-empty-mark">+</span>
                <strong>Pesanan masih kosong</strong>
                <span>Pilih menu di sebelah kiri untuk mulai membuat pesanan.</span>
            </div>
        `;
    } else {
        posCart.forEach(item => {
            const div = document.createElement('div');
            div.className = 'pos-cart-item d-block';
            let optionsHtml = '';
            if (item.options && item.options.length > 0) {
                optionsHtml = '<div style="font-size: 11px; color: var(--text-secondary); margin-bottom: 5px;">' + 
                              item.options.map(o => escapeHtml(o.name)).join('<br>') + '</div>';
            }
            
            div.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong style="font-size: 14px;">${escapeHtml(item.name)}</strong>
                    <strong style="color: var(--navy-700);">${formatRupiah(item.price * item.qty)}</strong>
                </div>
                ${optionsHtml}
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <input type="text" class="form-control form-control-sm" style="width: 50%; font-size: 12px; height: 30px;" placeholder="Catatan" value="${escapeHtml(item.note)}" onchange="updatePosNote('${escapeHtml(item.uniqueId)}', this.value)">
                    <div class="qty-control">
                        <button class="qty-btn" onclick="updatePosQty('${item.uniqueId}', -1)">-</button>
                        <span style="font-weight: 500; min-width: 20px; text-align: center;">${item.qty}</span>
                        <button class="qty-btn" onclick="updatePosQty('${item.uniqueId}', 1)">+</button>
                    </div>
                </div>
            `;
            container.appendChild(div);
        });
    }
    
    document.getElementById('posSubtotal').innerText = formatRupiah(posTotalAmount);
    document.getElementById('posTotal').innerText = formatRupiah(posTotalAmount);
    
    // Update mobile FAB
    const mobileCount = document.getElementById('mobileCartCount');
    const mobileTotal = document.getElementById('mobileCartTotal');
    if (mobileCount) mobileCount.innerText = posCart.reduce((sum, item) => sum + item.qty, 0);
    if (mobileTotal) mobileTotal.innerText = formatRupiah(posTotalAmount);
    persistPosDraft();
}

// Search and Filter
document.getElementById('posSearch')?.addEventListener('input', function(e) {
    const term = e.target.value.toLowerCase();
    const cards = document.querySelectorAll('.pos-product-card');
    cards.forEach(card => {
        if (card.getAttribute('data-name').includes(term)) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
    updateProductEmptyState();
});

function filterCategory(catId, btn) {
    document.querySelectorAll('.pos-cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    
    const cards = document.querySelectorAll('.pos-product-card');
    cards.forEach(card => {
        if (catId === 'all' || card.getAttribute('data-cat') === catId) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
    updateProductEmptyState();
}

function updateProductEmptyState() {
    const emptyState = document.getElementById('posProductEmpty');
    if (!emptyState) return;
    const hasVisibleProduct = [...document.querySelectorAll('.pos-product-card')]
        .some(card => card.style.display !== 'none');
    emptyState.hidden = hasVisibleProduct;
}

// Payment Modal Logic
function openPaymentModal() {
    if (posCart.length === 0) {
        alert("Keranjang kosong!");
        return;
    }
    const tableId = document.getElementById('posTable').value;
    if (!tableId) {
        alert("Silakan pilih meja atau takeaway.");
        return;
    }

    document.getElementById('payTotalDisplay').innerText = formatRupiah(posTotalAmount);
    document.getElementById('paySummaryTotal').innerText = formatRupiah(posTotalAmount);
    document.getElementById('paymentItemsPreview').innerHTML = posCart.map(item => {
        const optionText = item.options?.length
            ? `<small>${item.options.map(option => escapeHtml(option.name)).join(' &middot; ')}</small>`
            : '';
        return `
            <div class="payment-preview-item">
                <div>
                    <strong>${escapeHtml(item.name)}</strong>
                    <span>${item.qty} &times; ${formatRupiah(item.price)}</span>
                    ${optionText}
                </div>
                <b>${formatRupiah(item.price * item.qty)}</b>
            </div>
        `;
    }).join('');
    document.getElementById('payReceived').value = '';
    document.getElementById('payChangeDisplay').innerText = 'Rp 0';
    renderQuickCashAmounts();
    document.getElementById('paymentModal').style.display = 'flex';
    toggleCashInput();
}

function closePaymentModal() {
    document.getElementById('paymentModal').style.display = 'none';
}

function toggleCashInput() {
    const method = document.getElementById('payMethod').value;
    const cashPanel = document.getElementById('cashPanel');
    const changeGroup = document.getElementById('changeGroup');
    if (method === 'QRIS') {
        cashPanel.style.display = 'none';
        changeGroup.style.display = 'none';
    } else {
        cashPanel.style.display = 'block';
        changeGroup.style.display = 'flex';
        requestAnimationFrame(() => document.getElementById('payReceived').focus());
    }
}

function renderQuickCashAmounts() {
    const container = document.getElementById('quickCashAmounts');
    if (!container) return;

    const roundUp = step => Math.ceil(posTotalAmount / step) * step;
    const amounts = [...new Set([
        posTotalAmount,
        roundUp(10000),
        roundUp(20000),
        roundUp(50000),
        roundUp(100000)
    ])].filter(amount => amount >= posTotalAmount).slice(0, 4);

    container.innerHTML = amounts.map(amount => `
        <button type="button" onclick="setCashAmount(${amount})">${formatRupiah(amount)}</button>
    `).join('');
}

function setCashAmount(amount) {
    document.getElementById('payReceived').value = amount;
    calculateChange();
}

function appendCashDigit(digit) {
    const input = document.getElementById('payReceived');
    const current = String(input.value || '').replace(/\D/g, '');
    input.value = current === '0' ? digit : current + digit;
    calculateChange();
}

function removeCashDigit() {
    const input = document.getElementById('payReceived');
    input.value = String(input.value || '').slice(0, -1);
    calculateChange();
}

function calculateChange() {
    const received = parseFloat(document.getElementById('payReceived').value) || 0;
    const change = received - posTotalAmount;
    if (change >= 0) {
        document.getElementById('payChangeDisplay').innerText = formatRupiah(change);
        document.getElementById('payChangeDisplay').style.color = 'var(--success)';
    } else {
        document.getElementById('payChangeDisplay').innerText = 'Uang Kurang';
        document.getElementById('payChangeDisplay').style.color = 'var(--danger)';
    }
}

function processPayment() {
    const method = document.getElementById('payMethod').value;
    let received = 0;
    let change = 0;
    
    if (method === 'Tunai') {
        received = parseFloat(document.getElementById('payReceived').value) || 0;
        if (received < posTotalAmount) {
            alert("Uang yang diterima kurang dari total tagihan.");
            return;
        }
        change = received - posTotalAmount;
    }

    submitPosOrder(method, received, change, 'Lunas');
}

function saveOrderOnly() {
    if (posCart.length === 0) {
        alert("Keranjang kosong!");
        return;
    }
    const tableId = document.getElementById('posTable').value;
    if (!tableId) {
        alert("Silakan pilih meja atau takeaway.");
        return;
    }
    submitPosOrder('Belum Pilih', 0, 0, 'Belum Dibayar');
}

function generateIdempotencyKey() {
    const randomPart = crypto.randomUUID
        ? crypto.randomUUID()
        : `${Date.now()}_${Math.random().toString(36).slice(2)}`;
    return 'pos_' + randomPart;
}

function submitPosOrder(paymentMethod, amountReceived, amountChange, paymentStatus) {
    const btn = document.getElementById('btnProcessPayment');
    const originalButtonText = btn?.innerHTML;
    if (btn) {
        btn.disabled = true;
        btn.innerText = 'Memproses...';
    }
    
    const tableVal = document.getElementById('posTable').value;
    const tableId = tableVal === 'takeaway' ? null : tableVal;
    
    pendingPosOrderKey = pendingPosOrderKey || generateIdempotencyKey();
    const payload = {
        table_id: tableId,
        order_type: tableVal === 'takeaway' ? 'Takeaway' : 'Dine In',
        source: 'POS',
        payment_method: paymentMethod,
        payment_status: paymentStatus,
        amount_received: amountReceived,
        amount_change: amountChange,
        idempotency_key: pendingPosOrderKey,
        items: posCart
    };
    
    fetch(baseUrl + '/api/pos/create_order', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalButtonText;
        }
        if (data.status === 'success') {
            posCart = [];
            pendingPosOrderKey = null;
            clearPosDraft();
            renderPosCart();
            document.getElementById('posTable').value = '';
            closePaymentModal();
            showOrderSuccess(data.order_number, paymentStatus);
        } else {
            alert(data.message || 'Gagal membuat pesanan.');
        }
    })
    .catch(err => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalButtonText;
        }
        alert('Koneksi terputus. Silakan coba lagi.');
    });
}

function showOrderSuccess(orderNumber, paymentStatus) {
    document.getElementById('successOrderNumber').innerText = orderNumber;
    document.getElementById('successMessage').innerText = paymentStatus === 'Lunas'
        ? 'Pembayaran tercatat dan pesanan diteruskan ke operasional.'
        : 'Pesanan disimpan dan dapat dilunasi dari halaman pesanan aktif.';
    document.getElementById('successPrintLink').href = baseUrl + '/pos/print_receipt/' + encodeURIComponent(orderNumber);
    document.getElementById('orderSuccessModal').style.display = 'flex';
}

function startNewPosOrder() {
    document.getElementById('orderSuccessModal').style.display = 'none';
    document.getElementById('posSearch')?.focus();
}

function toggleMobileCart() {
    const cartArea = document.getElementById('posCartArea');
    const overlay = document.querySelector('.pos-cart-overlay');
    cartArea.classList.toggle('open');
    overlay.classList.toggle('open');
}

// Keyboard Shortcuts
document.addEventListener('keydown', function(e) {
    if (e.key === 'F4') {
        e.preventDefault();
        openPaymentModal();
    } else if (e.key === 'F2') {
        e.preventDefault();
        saveOrderOnly();
    } else if (e.key === 'Escape') {
        if (document.getElementById('orderSuccessModal').style.display === 'flex') {
            startNewPosOrder();
        } else if (document.getElementById('posOptionsModal').style.display === 'flex') {
            closePosOptionsModal();
        } else {
            closePaymentModal();
        }
    } else if (e.key === '/') {
        // Prevent default if we are not in an input already
        if (document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
            e.preventDefault();
            document.getElementById('posSearch').focus();
        }
    }
});

// Init
restorePosDraft();
document.getElementById('posTable')?.addEventListener('change', persistPosDraft);
renderPosCart();
