<?php

namespace app\Controllers\Api;

use app\Core\Controller;
use app\Core\Database;
use app\Services\OrderPricingService;
use app\Services\StockService;

class PosController extends Controller {
    public function __construct() {
        $this->requireApiRole(['admin', 'kasir']);
    }

    public function create_order() {
        $this->requirePost();
        $this->requireApiCsrf();

        $input = $this->getPostData();
        if (empty($input['items']) || !is_array($input['items'])) {
            $this->json(['status' => 'error', 'message' => 'Keranjang kosong.'], 422);
        }

        $orderType = ($input['order_type'] ?? '') === 'Takeaway' ? 'Takeaway' : 'Dine In';
        $tableId = $orderType === 'Dine In'
            ? filter_var($input['table_id'] ?? null, FILTER_VALIDATE_INT)
            : null;
        $paymentStatus = ($input['payment_status'] ?? '') === 'Lunas' ? 'Lunas' : 'Belum Dibayar';
        $paymentMethod = in_array(($input['payment_method'] ?? ''), ['Tunai', 'QRIS'], true)
            ? $input['payment_method']
            : null;
        $idempotencyKey = trim((string)($input['idempotency_key'] ?? ''));

        if ($orderType === 'Dine In' && !$tableId) {
            $this->json(['status' => 'error', 'message' => 'Meja wajib dipilih.'], 422);
        }
        if ($paymentStatus === 'Lunas' && !$paymentMethod) {
            $this->json(['status' => 'error', 'message' => 'Metode pembayaran tidak valid.'], 422);
        }
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 100) {
            $idempotencyKey = 'pos_' . bin2hex(random_bytes(16));
        }

        $db = new Database();
        $db->query("SELECT order_number FROM orders WHERE idempotency_key = :key");
        $db->bind(':key', $idempotencyKey);
        $existing = $db->single();
        if ($existing) {
            $this->json([
                'status' => 'success',
                'order_number' => $existing['order_number'],
                'message' => 'Pesanan sudah diterima sebelumnya.',
            ]);
        }

        try {
            $db->beginTransaction();

            if ($tableId) {
                $db->query("SELECT id FROM tables_master WHERE id = :id AND is_active = 1 FOR UPDATE");
                $db->bind(':id', $tableId);
                if (!$db->single()) {
                    throw new \InvalidArgumentException('Meja tidak tersedia atau sudah dinonaktifkan.');
                }
            }

            $pricing = (new OrderPricingService())->validate($db, $input['items']);
            $validatedItems = $pricing['items'];
            $subtotal = $pricing['subtotal'];
            $orderNumber = 'ORD-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

            $amountReceived = 0.0;
            $changeAmount = 0.0;
            if ($paymentStatus === 'Lunas') {
                if ($paymentMethod === 'Tunai') {
                    $amountReceived = (float)($input['amount_received'] ?? 0);
                    if ($amountReceived < $subtotal) {
                        throw new \InvalidArgumentException('Uang yang diterima kurang dari total tagihan.');
                    }
                    $changeAmount = $amountReceived - $subtotal;
                } else {
                    $amountReceived = $subtotal;
                }
            }

            $db->query("INSERT INTO orders
                        (order_number, table_id, order_type, source, status, payment_status,
                         subtotal, total_amount, idempotency_key, accepted_by, accepted_at)
                        VALUES
                        (:order_number, :table_id, :order_type, 'POS', 'Diterima', :payment_status,
                         :subtotal, :total_amount, :idempotency_key, :accepted_by, NOW())");
            $db->bind(':order_number', $orderNumber);
            $db->bind(':table_id', $tableId);
            $db->bind(':order_type', $orderType);
            $db->bind(':payment_status', $paymentStatus);
            $db->bind(':subtotal', $subtotal);
            $db->bind(':total_amount', $subtotal);
            $db->bind(':idempotency_key', $idempotencyKey);
            $db->bind(':accepted_by', (int)$_SESSION['user_id']);
            $db->execute();
            $orderId = (int)$db->lastInsertId();

            foreach ($validatedItems as $item) {
                $db->query("INSERT INTO order_items
                            (order_id, product_id, product_name_snapshot, price_snapshot, quantity, subtotal, item_note)
                            VALUES (:order_id, :product_id, :name, :price, :quantity, :subtotal, :note)");
                $db->bind(':order_id', $orderId);
                $db->bind(':product_id', $item['product_id']);
                $db->bind(':name', $item['product_name']);
                $db->bind(':price', $item['price']);
                $db->bind(':quantity', $item['qty']);
                $db->bind(':subtotal', $item['subtotal']);
                $db->bind(':note', $item['note']);
                $db->execute();

                $orderItemId = (int)$db->lastInsertId();
                foreach ($item['options'] as $option) {
                    $db->query("INSERT INTO order_item_options
                                (order_item_id, option_name_snapshot, value_name_snapshot, additional_price_snapshot)
                                VALUES (:order_item_id, :option_name, :value_name, :price)");
                    $db->bind(':order_item_id', $orderItemId);
                    $db->bind(':option_name', $option['option_name']);
                    $db->bind(':value_name', $option['value_name']);
                    $db->bind(':price', $option['price']);
                    $db->execute();
                }
            }

            (new StockService())->deductForOrder(
                $db,
                $orderId,
                $orderNumber,
                (int)$_SESSION['user_id']
            );

            $db->query("INSERT INTO order_status_histories
                        (order_id, previous_status, new_status, user_id, note)
                        VALUES (:order_id, NULL, 'Diterima', :user_id, 'Pesanan dibuat melalui POS')");
            $db->bind(':order_id', $orderId);
            $db->bind(':user_id', (int)$_SESSION['user_id']);
            $db->execute();

            if ($tableId) {
                $db->query("UPDATE tables_master SET status = 'Digunakan' WHERE id = :id");
                $db->bind(':id', $tableId);
                $db->execute();
            }

            if ($paymentStatus === 'Lunas') {
                $db->query("INSERT INTO payments
                            (order_id, payment_method, amount, amount_received, change_amount,
                             status, confirmed_by, confirmed_at)
                            VALUES
                            (:order_id, :method, :amount, :received, :change,
                             'Lunas', :confirmed_by, NOW())");
                $db->bind(':order_id', $orderId);
                $db->bind(':method', $paymentMethod);
                $db->bind(':amount', $subtotal);
                $db->bind(':received', $amountReceived);
                $db->bind(':change', $changeAmount);
                $db->bind(':confirmed_by', (int)$_SESSION['user_id']);
                $db->execute();
            }

            $db->commit();
            $this->json(['status' => 'success', 'order_number' => $orderNumber]);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            $db->rollBack();
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log('Create POS order failed: ' . $e->getMessage());
            $this->json(['status' => 'error', 'message' => 'Pesanan gagal diproses. Silakan coba lagi.'], 500);
        }
    }

    public function check_new_orders() {
        $db = new Database();
        $db->query("SELECT COUNT(id) AS count FROM orders WHERE source = 'QR' AND status = 'Baru'");
        $result = $db->single();
        $this->json(['count' => (int)($result['count'] ?? 0)]);
    }

    public function update_status() {
        $this->requirePost();
        $this->requireApiCsrf();

        $input = $this->getPostData();
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        $newStatus = (string)($input['status'] ?? '');
        if (!$id || $newStatus === '') {
            $this->json(['status' => 'error', 'message' => 'Data tidak lengkap.'], 422);
        }

        $allowedTransitions = [
            'Baru' => ['Diterima', 'Dibatalkan'],
            'Diterima' => ['Sedang Dibuat', 'Siap Disajikan', 'Selesai', 'Dibatalkan'],
            'Sedang Dibuat' => ['Siap Disajikan', 'Dibatalkan'],
            'Siap Disajikan' => ['Sudah Disajikan', 'Selesai', 'Dibatalkan'],
            'Sudah Disajikan' => ['Selesai', 'Dibatalkan'],
        ];

        $db = new Database();
        try {
            $db->beginTransaction();
            $db->query("SELECT id, order_number, table_id, status
                        FROM orders WHERE id = :id FOR UPDATE");
            $db->bind(':id', $id);
            $order = $db->single();

            if (!$order) {
                throw new \InvalidArgumentException('Pesanan tidak ditemukan.');
            }
            $oldStatus = $order['status'];
            if (!in_array($newStatus, $allowedTransitions[$oldStatus] ?? [], true)) {
                throw new \InvalidArgumentException("Perubahan status {$oldStatus} ke {$newStatus} tidak diizinkan.");
            }

            $stockService = new StockService();
            if ($oldStatus === 'Baru' && $newStatus === 'Diterima') {
                $stockService->deductForOrder($db, $id, $order['order_number'], (int)$_SESSION['user_id']);
            } elseif ($newStatus === 'Dibatalkan' && $oldStatus !== 'Baru') {
                $stockService->refundForOrder($db, $id, $order['order_number'], (int)$_SESSION['user_id']);
            }

            $acceptedSql = $newStatus === 'Diterima'
                ? ', accepted_by = :user_id, accepted_at = NOW()'
                : '';
            $completedSql = $newStatus === 'Selesai' ? ', completed_at = NOW()' : '';
            $db->query("UPDATE orders SET status = :status{$acceptedSql}{$completedSql} WHERE id = :id");
            $db->bind(':status', $newStatus);
            $db->bind(':id', $id);
            if ($newStatus === 'Diterima') {
                $db->bind(':user_id', (int)$_SESSION['user_id']);
            }
            $db->execute();

            $db->query("INSERT INTO order_status_histories
                        (order_id, previous_status, new_status, user_id)
                        VALUES (:order_id, :previous_status, :new_status, :user_id)");
            $db->bind(':order_id', $id);
            $db->bind(':previous_status', $oldStatus);
            $db->bind(':new_status', $newStatus);
            $db->bind(':user_id', (int)$_SESSION['user_id']);
            $db->execute();

            if (in_array($newStatus, ['Selesai', 'Dibatalkan'], true) && $order['table_id']) {
                $this->releaseTableIfIdle($db, (int)$order['table_id'], $id);
            }

            $db->commit();
            $this->json(['status' => 'success']);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            $db->rollBack();
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log('Update order status failed: ' . $e->getMessage());
            $this->json(['status' => 'error', 'message' => 'Status pesanan gagal diperbarui.'], 500);
        }
    }

    public function update_payment() {
        $this->requirePost();
        $this->requireApiCsrf();

        $input = $this->getPostData();
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || ($input['payment_status'] ?? '') !== 'Lunas') {
            $this->json(['status' => 'error', 'message' => 'Data pembayaran tidak valid.'], 422);
        }

        $db = new Database();
        try {
            $db->beginTransaction();
            $db->query("SELECT id, total_amount, payment_status, status FROM orders WHERE id = :id FOR UPDATE");
            $db->bind(':id', $id);
            $order = $db->single();
            if (!$order) {
                throw new \InvalidArgumentException('Pesanan tidak ditemukan.');
            }
            if (in_array($order['status'], ['Dibatalkan', 'Ditolak'], true)) {
                throw new \InvalidArgumentException('Pesanan yang dibatalkan tidak dapat ditandai lunas.');
            }
            if ($order['payment_status'] === 'Lunas') {
                $db->commit();
                $this->json(['status' => 'success']);
            }

            $db->query("UPDATE orders SET payment_status = 'Lunas' WHERE id = :id");
            $db->bind(':id', $id);
            $db->execute();

            $db->query("SELECT id FROM payments WHERE order_id = :id ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $db->bind(':id', $id);
            $payment = $db->single();
            if ($payment) {
                $db->query("UPDATE payments
                            SET status = 'Lunas', confirmed_by = :user_id, confirmed_at = NOW()
                            WHERE id = :payment_id");
                $db->bind(':user_id', (int)$_SESSION['user_id']);
                $db->bind(':payment_id', $payment['id']);
                $db->execute();
            } else {
                $db->query("INSERT INTO payments
                            (order_id, payment_method, amount, amount_received, change_amount,
                             status, confirmed_by, confirmed_at)
                            VALUES (:order_id, 'Tunai', :amount, :received, 0,
                                    'Lunas', :user_id, NOW())");
                $db->bind(':order_id', $id);
                $db->bind(':amount', $order['total_amount']);
                $db->bind(':received', $order['total_amount']);
                $db->bind(':user_id', (int)$_SESSION['user_id']);
                $db->execute();
            }

            $db->commit();
            $this->json(['status' => 'success']);
        } catch (\InvalidArgumentException $e) {
            $db->rollBack();
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log('Update payment failed: ' . $e->getMessage());
            $this->json(['status' => 'error', 'message' => 'Pembayaran gagal diperbarui.'], 500);
        }
    }

    private function releaseTableIfIdle(Database $db, int $tableId, int $currentOrderId): void {
        $db->query("SELECT COUNT(*) AS total
                    FROM orders
                    WHERE table_id = :table_id
                      AND id <> :order_id
                      AND status NOT IN ('Selesai', 'Dibatalkan', 'Ditolak')");
        $db->bind(':table_id', $tableId);
        $db->bind(':order_id', $currentOrderId);
        $activeOrders = (int)($db->single()['total'] ?? 0);

        if ($activeOrders === 0) {
            $db->query("UPDATE tables_master SET status = 'Kosong' WHERE id = :table_id");
            $db->bind(':table_id', $tableId);
            $db->execute();
        }
    }
}
