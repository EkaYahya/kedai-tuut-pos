<div class="ticket-grid" id="ticketGrid">
    <div class="kds-empty" id="emptyState">
        <div>Memuat antrean pesanan...</div>
    </div>
</div>

<script>
    let lastOrderCount = 0;
    let notificationAudioContext = null;

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function playNotificationSound() {
        try {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            notificationAudioContext = notificationAudioContext || new AudioContextClass();
            const context = notificationAudioContext;
            if (context.state === 'suspended') {
                context.resume();
            }
            const oscillator = context.createOscillator();
            const gain = context.createGain();
            oscillator.frequency.value = 880;
            gain.gain.setValueAtTime(0.15, context.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, context.currentTime + 0.25);
            oscillator.connect(gain);
            gain.connect(context.destination);
            oscillator.start();
            oscillator.stop(context.currentTime + 0.25);
        } catch (error) {
            console.debug('Notifikasi suara tidak tersedia.', error);
        }
    }

    function fetchOrders() {
        fetch(baseUrl + '/api/kitchen/active_orders')
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    renderTickets(data.orders);
                    
                    // Play sound if new order comes in
                    if(data.orders.length > lastOrderCount && lastOrderCount !== 0) {
                        playNotificationSound();
                    }
                    lastOrderCount = data.orders.length;
                }
            })
            .catch(e => console.error('Error fetching orders:', e));
    }

    function renderTickets(orders) {
        const grid = document.getElementById('ticketGrid');
        if (orders.length === 0) {
            grid.innerHTML = '<div class="kds-empty"><div>Antrean kosong.<br><small>Pesanan baru akan muncul otomatis di sini.</small></div></div>';
            return;
        }

        let html = '';

        orders.forEach(o => {
            // Check if order is old (e.g. > 15 minutes)
            const orderTime = new Date(o.created_at);
            const now = new Date();
            const diffMin = Math.floor((now - orderTime) / 60000);
            
            const isUrgent = diffMin >= 15;
            const headerClass = isUrgent ? 'urgent' : '';
            
            let itemsHtml = '';
            if(o.items && o.items.length > 0) {
                o.items.forEach(item => {
                    let optionsHtml = '';
                    if (item.options && item.options.length > 0) {
                        optionsHtml = '<div class="ticket-options">';
                        item.options.forEach(opt => {
                            optionsHtml += `- ${escapeHtml(opt.option_name)}: ${escapeHtml(opt.option_value_name)}<br>`;
                        });
                        optionsHtml += '</div>';
                    }
                    
                    itemsHtml += `
                        <div class="ticket-item">
                            <div>
                                <strong>${Number(item.quantity)}x</strong> ${escapeHtml(item.product_name_snapshot)}
                                ${optionsHtml}
                                ${item.item_note ? `<div class="ticket-note">Catatan: ${escapeHtml(item.item_note)}</div>` : ''}
                            </div>
                        </div>
                    `;
                });
            } else {
                itemsHtml = '<div class="text-center text-secondary">Tidak ada detail item</div>';
            }

            html += `
                <div class="ticket">
                    <div class="ticket-header ${headerClass}">
                        <h3 style="margin: 0; font-size: 18px;">${escapeHtml(o.order_number)}</h3>
                        <span class="badge ${isUrgent ? 'badge-danger' : 'badge-warning'}">${diffMin} menit</span>
                    </div>
                    <div class="ticket-meta">
                        Tipe: <strong>${escapeHtml(o.order_type)} ${o.table_name ? '('+escapeHtml(o.table_name)+')' : ''}</strong>
                    </div>
                    <div class="ticket-body">
                        ${itemsHtml}
                    </div>
                    <div class="ticket-footer">
                        <button type="button" class="btn btn-success w-100" onclick="markAsReady(${o.id})">Tandai siap disajikan</button>
                    </div>
                </div>
            `;
        });

        grid.innerHTML = html;
    }

    function markAsReady(orderId) {
        if(confirm('Tandai pesanan ini SIAP DISAJIKAN?')) {
            fetch(baseUrl + '/api/kitchen/mark_ready', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({id: orderId})
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    fetchOrders();
                } else {
                    alert(data.message);
                }
            });
        }
    }

    // Poll every 5 seconds
    setInterval(fetchOrders, 5000);
    // Initial fetch
    fetchOrders();

    document.body.addEventListener('click', function enableNotificationAudio() {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (AudioContextClass) {
            notificationAudioContext = notificationAudioContext || new AudioContextClass();
            notificationAudioContext.resume();
        }
    }, { once: true });

</script>
