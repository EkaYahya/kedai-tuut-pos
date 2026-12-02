// Cart State is isolated per QR/table so one guest session cannot leak into another table.
const CUSTOMER_CART_KEY = 'kt_cart_' + (tableCode || tableId || 'takeaway');
const CUSTOMER_PENDING_KEY = 'kt_pending_order_' + (tableCode || tableId || 'takeaway');
let cart = [];
let pendingOrderKey = null;

try {
    pendingOrderKey = sessionStorage.getItem(CUSTOMER_PENDING_KEY) || null;
    const storedCart = localStorage.getItem(CUSTOMER_CART_KEY) || localStorage.getItem('kt_cart');
    const parsedCart = storedCart ? JSON.parse(storedCart) : [];
    cart = Array.isArray(parsedCart) ? parsedCart : [];
    if (!localStorage.getItem(CUSTOMER_CART_KEY) && cart.length > 0) {
        localStorage.setItem(CUSTOMER_CART_KEY, JSON.stringify(cart));
    }
    localStorage.removeItem('kt_cart');
} catch (error) {
    cart = [];
    try { localStorage.removeItem(CUSTOMER_CART_KEY); } catch (storageError) {}
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function saveCart() {
    pendingOrderKey = null;
    try {
        sessionStorage.removeItem(CUSTOMER_PENDING_KEY);
        localStorage.setItem(CUSTOMER_CART_KEY, JSON.stringify(cart));
    } catch (error) {}
    updateCartUI();
}

function showToast(msg) {
    const toast = document.getElementById('toastMsg');
    toast.innerText = msg;
    toast.style.display = 'block';
    setTimeout(() => {
        toast.style.display = 'none';
    }, 3000);
}

let currentProductForOptions = null;
let currentOptionsData = [];

function openOptionsModal(product) {
    currentProductForOptions = product;
    document.getElementById('optProductName').innerText = product.name;
    document.getElementById('optBasePrice').innerText = formatRupiah(product.price);
    document.getElementById('optSubtotal').innerText = formatRupiah(product.price);
    document.getElementById('optList').innerHTML = '';
    document.getElementById('optNote').value = '';
    
    document.getElementById('optLoading').style.display = 'block';
    document.getElementById('optContainer').style.display = 'none';
    document.getElementById('optionsModal').style.display = 'flex';
    
    fetch(baseUrl + '/api/product/options/' + product.id)
        .then(res => res.json())
        .then(data => {
            document.getElementById('optLoading').style.display = 'none';
            document.getElementById('optContainer').style.display = 'block';
            
            if (data.status === 'success') {
                currentOptionsData = data.options;
                renderOptions(currentOptionsData);
            } else {
                alert('Gagal memuat pilihan');
                closeOptionsModal();
            }
        })
        .catch(err => {
            document.getElementById('optLoading').innerText = 'Gagal memuat.';
        });
}

function renderOptions(options) {
    const container = document.getElementById('optList');
    container.innerHTML = '';
    
    options.forEach(opt => {
        const div = document.createElement('div');
        div.className = 'mb-3';
        const isRequired = opt.is_required == 1;
        
        let html = `<strong>${escapeHtml(opt.name)}</strong> ${isRequired ? '<span class="text-danger">*</span>' : ''}<br>`;
        const firstAvailableIndex = opt.values.findIndex(val => val.is_available == 1);
        
        opt.values.forEach((val, idx) => {
            const inputType = isRequired ? 'radio' : 'checkbox';
            const inputName = `opt_${opt.id}`;
            const inputId = `val_${val.id}`;
            const priceText = val.additional_price > 0 ? ` (+${formatRupiah(val.additional_price)})` : '';
            
            const isAvailable = val.is_available == 1;
            const checked = (isRequired && idx === firstAvailableIndex && isAvailable) ? 'checked' : '';
            const disabled = isAvailable ? '' : 'disabled';
            const availabilityText = isAvailable ? '' : '<span class="text-danger">(Habis)</span>';
            const optionLabel = escapeHtml(`${opt.name}: ${val.value_name}`);
            
            html += `
                <div class="form-check" style="margin-bottom: 5px;">
                    <input class="form-check-input opt-input" type="${inputType}" name="${inputName}" id="${inputId}" value="${val.id}" data-price="${val.additional_price}" data-name="${optionLabel}" onchange="calculateOptSubtotal()" ${checked} ${disabled}>
                    <label class="form-check-label" for="${inputId}" style="font-size: 14px;">
                        ${escapeHtml(val.value_name)} <span class="text-secondary">${priceText}</span> ${availabilityText}
                    </label>
                </div>
            `;
        });
        div.innerHTML = html;
        container.appendChild(div);
    });
    
    calculateOptSubtotal();
}

function calculateOptSubtotal() {
    let sub = parseFloat(currentProductForOptions.price);
    document.querySelectorAll('.opt-input:checked').forEach(el => {
        sub += parseFloat(el.getAttribute('data-price') || 0);
    });
    document.getElementById('optSubtotal').innerText = formatRupiah(sub);
    return sub;
}

function closeOptionsModal() {
    document.getElementById('optionsModal').style.display = 'none';
    currentProductForOptions = null;
    currentOptionsData = [];
}

function submitOptionsToCart() {
    // Validate required options (radios are auto-validated if one is checked, but let's be sure)
    let selectedOptions = [];
    let isValid = true;
    
    currentOptionsData.forEach(opt => {
        if (opt.is_required == 1) {
            const checked = document.querySelector(`input[name="opt_${opt.id}"]:checked`);
            if (!checked) {
                alert(`Pilihan ${opt.name} wajib diisi.`);
                isValid = false;
            }
        }
    });
    
    if (!isValid) return;
    
    // Gather selected options
    document.querySelectorAll('.opt-input:checked').forEach(el => {
        selectedOptions.push({
            id: el.value,
            name: el.getAttribute('data-name'),
            price: parseFloat(el.getAttribute('data-price') || 0)
        });
    });
    
    const note = document.getElementById('optNote').value;
    const finalPrice = calculateOptSubtotal();
    
    addToCart(currentProductForOptions, selectedOptions, finalPrice, note);
    closeOptionsModal();
}

function addToCart(product, options = [], finalPrice = 0, note = '') {
    if (finalPrice === 0) finalPrice = product.price;
    
    // Create unique ID for cart item based on product ID and selected options
    const optionsString = options.map(o => o.id).sort().join(',');
    const uniqueId = product.id + '_' + optionsString;
    
    const existing = cart.find(item => item.uniqueId === uniqueId);
    if (existing) {
        existing.qty += 1;
        if (note) existing.note = (existing.note ? existing.note + ', ' : '') + note;
    } else {
        cart.push({
            uniqueId: uniqueId,
            id: product.id,
            name: product.name,
            price: finalPrice,
            qty: 1,
            note: note,
            options: options
        });
    }
    saveCart();
    showToast(product.name + ' ditambahkan ke keranjang');
}

function updateQty(uniqueId, change) {
    const item = cart.find(i => i.uniqueId === uniqueId);
    if (item) {
        item.qty += change;
        if (item.qty <= 0) {
            cart = cart.filter(i => i.uniqueId !== uniqueId);
        }
        saveCart();
    }
}

function updateNote(uniqueId, note) {
    const item = cart.find(i => i.uniqueId === uniqueId);
    if (item) {
        item.note = note;
        saveCart();
    }
}

function formatRupiah(amount) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
}

function updateCartUI() {
    const count = cart.reduce((sum, item) => sum + item.qty, 0);
    const total = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
    
    document.getElementById('cartItemCount').innerText = count;
    document.getElementById('cartTotalDisplay').innerText = formatRupiah(total);
    
    if (count > 0) {
        document.getElementById('cartToggleBtn').style.display = 'block';
    } else {
        document.getElementById('cartToggleBtn').style.display = 'none';
        if (document.getElementById('cartModal').style.display === 'flex') {
            closeCart();
        }
    }

    // Update Modal
    const container = document.getElementById('cartItemsContainer');
    if (!container) return;
    
    container.innerHTML = '';
    if (cart.length > 0) {
        document.getElementById('checkoutSection').style.display = 'block';
        document.getElementById('emptyCartMsg').style.display = 'none';
        
        cart.forEach(item => {
            const div = document.createElement('div');
            div.className = 'cart-item';
            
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
                <div class="d-flex justify-content-between align-items-center">
                    <input type="text" class="form-control form-control-sm" style="width: 50%; font-size: 12px; height: 30px; min-height: 30px;" placeholder="Catatan: ex. Tanpa es" value="${escapeHtml(item.note)}" onchange="updateNote('${escapeHtml(item.uniqueId)}', this.value)">
                    <div class="qty-control">
                        <button class="qty-btn" onclick="updateQty('${item.uniqueId}', -1)">-</button>
                        <span style="font-weight: 500; min-width: 20px; text-align: center;">${item.qty}</span>
                        <button class="qty-btn" onclick="updateQty('${item.uniqueId}', 1)">+</button>
                    </div>
                </div>
            `;
            container.appendChild(div);
        });
        
        document.getElementById('cartSubtotal').innerText = formatRupiah(total);
        document.getElementById('cartTotal').innerText = formatRupiah(total);
    } else {
        document.getElementById('checkoutSection').style.display = 'none';
        document.getElementById('emptyCartMsg').style.display = 'block';
    }
}

function openCart() {
    updateCartUI();
    document.getElementById('cartModal').style.display = 'flex';
}

function closeCart() {
    document.getElementById('cartModal').style.display = 'none';
}

// Generate idempotency token
function generateIdempotencyKey() {
    const randomPart = crypto.randomUUID
        ? crypto.randomUUID()
        : `${Date.now()}_${Math.random().toString(36).slice(2)}`;
    return 'qr_' + randomPart;
}

function submitOrder() {
    if (cart.length === 0) return;
    
    const btn = document.getElementById('btnSubmitOrder');
    btn.disabled = true;
    btn.innerText = 'Memproses...';
    
    pendingOrderKey = pendingOrderKey || generateIdempotencyKey();
    try { sessionStorage.setItem(CUSTOMER_PENDING_KEY, pendingOrderKey); } catch (error) {}
    const payload = {
        table_id: tableId,
        table_code: tableCode,
        table_token: tableToken,
        customer_name: document.getElementById('custName').value,
        payment_method: document.getElementById('paymentMethod').value,
        idempotency_key: pendingOrderKey,
        items: cart
    };
    
    fetch(baseUrl + '/api/order/create', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            // Clear cart
            cart = [];
            saveCart();
            // Redirect to success / status page
            const token = encodeURIComponent(data.customer_token || '');
            window.location.href = baseUrl + '/order/status/' + encodeURIComponent(data.order_number) + '?token=' + token;
        } else {
            alert(data.message || 'Terjadi kesalahan saat memproses pesanan.');
            btn.disabled = false;
            btn.innerText = 'Pesan sekarang';
        }
    })
    .catch(err => {
        alert('Koneksi terputus. Silakan coba lagi nanti.');
        btn.disabled = false;
        btn.innerText = 'Pesan sekarang';
    });
}

// Search & Scroll logic
document.getElementById('searchMenu')?.addEventListener('input', function(e) {
    const term = e.target.value.toLowerCase().trim();
    const items = document.querySelectorAll('.menu-item');
    let visibleCount = 0;
    items.forEach(item => {
        if ((item.getAttribute('data-search') || '').includes(term)) {
            item.style.display = '';
            visibleCount += 1;
        } else {
            item.style.display = 'none';
        }
    });

    document.querySelectorAll('.menu-section').forEach(section => {
        const hasVisibleItem = [...section.querySelectorAll('.menu-item')]
            .some(item => item.style.display !== 'none');
        section.style.display = hasVisibleItem ? '' : 'none';
    });

    const emptyState = document.getElementById('menuEmptyState');
    if (emptyState) emptyState.hidden = visibleCount > 0;
});

function scrollToCategory(id, event) {
    event.preventDefault();
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
    event.target.classList.add('active');
    
    if (id === 'all') {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } else {
        const el = document.getElementById(id);
        if (el) {
            // offset for fixed header
            const y = el.getBoundingClientRect().top + window.pageYOffset - 120;
            window.scrollTo({ top: y, behavior: 'smooth' });
        }
    }
}

// Init
document.addEventListener('DOMContentLoaded', updateCartUI);
