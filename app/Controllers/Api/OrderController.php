<?php

namespace app\Controllers\Api;

use app\Core\Controller;
use app\Core\Database;
use app\Services\OrderPricingService;

class OrderController extends Controller {

    public function create() {
        $this->requirePost();
        $this->requireApiCsrf();

        $input = $this->getPostData();
        if (empty($input['items']) || !is_array($input['items'])) {
            $this->json(['status' => 'error', 'message' => 'Keranjang kosong.'], 422);
        }

        $tableId = filter_var($input['table_id'] ?? null, FILTER_VALIDATE_INT);
        $tableCode = trim((string)($input['table_code'] ?? ''));
        $tableToken = trim((string)($input['table_token'] ?? ''));
        $customerName = mb_substr(trim((string)($input['customer_name'] ?? '')), 0, 100);
        $paymentMethod = in_array(($input['payment_method'] ?? ''), ['Tunai', 'QRIS'], true)
            ? $input['payment_method']
            : 'Tunai';
        $idempotencyKey = trim((string)($input['idempotency_key'] ?? ''));

        if (!$tableId || $tableCode === '' || $tableToken === '') {
            $this->json(['status' => 'error', 'message' => 'Identitas meja tidak valid. Silakan scan ulang QR meja.'], 422);
        }

        if ($idempotencyKey === '' || strlen($idempotencyKey) > 100) {
            $idempotencyKey = 'qr_' . bin2hex(random_bytes(16));
        }

        $db = new Database();
        $db->query("SELECT order_number, customer_token, table_id FROM orders WHERE idempotency_key = :key");
        $db->bind(':key', $idempotencyKey);
        $existing = $db->single();
        if ($existing) {
            if ((int)$existing['table_id'] !== (int)$tableId) {
                $this->json(['status' => 'error', 'message' => 'Idempotency key tidak valid.'], 409);
            }
            $this->json([
                'status' => 'success',
                'order_number' => $existing['order_number'],
                'customer_token' => $existing['customer_token'],
                'message' => 'Pesanan sudah diterima sebelumnya.',
            ]);
        }

        try {
            $db->beginTransaction();

            $db->query("SELECT id, table_code, qr_token
                        FROM tables_master
                        WHERE id = :id AND table_code = :code AND is_active = 1
                        FOR UPDATE");
            $db->bind(':id', $tableId);
            $db->bind(':code', $tableCode);
            $table = $db->single();

            if (!$table || !hash_equals((string)$table['qr_token'], $tableToken)) {
                throw new \InvalidArgumentException('QR meja tidak valid atau sudah diperbarui. Silakan scan ulang.');
            }

            $pricing = (new OrderPricingService())->validate($db, $input['items']);
            $validatedItems = $pricing['items'];
            $subtotal = $pricing['subtotal'];
            $orderNumber = 'ORD-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $customerToken = bin2hex(random_bytes(32));
            $paymentStatus = $paymentMethod === 'QRIS' ? 'Menunggu Konfirmasi' : 'Belum Dibayar';

            $db->query("INSERT INTO orders
                        (order_number, table_id, customer_name, order_type, source, status,
                         payment_status, subtotal, total_amount, idempotency_key, customer_token)
                        VALUES
                        (:order_number, :table_id, :customer_name, 'Dine In', 'QR', 'Baru',
                         :payment_status, :subtotal, :total_amount, :idempotency_key, :customer_token)");
            $db->bind(':order_number', $orderNumber);
            $db->bind(':table_id', $tableId);
            $db->bind(':customer_name', $customerName);
            $db->bind(':payment_status', $paymentStatus);
            $db->bind(':subtotal', $subtotal);
            $db->bind(':total_amount', $subtotal);
            $db->bind(':idempotency_key', $idempotencyKey);
            $db->bind(':customer_token', $customerToken);
            $db->execute();

            $orderId = (int)$db->lastInsertId();

            $db->query("INSERT INTO order_status_histories
                        (order_id, previous_status, new_status, note)
                        VALUES (:order_id, NULL, 'Baru', 'Pesanan dibuat melalui QR meja')");
            $db->bind(':order_id', $orderId);
            $db->execute();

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

            $db->query("UPDATE tables_master SET status = 'Digunakan' WHERE id = :id");
            $db->bind(':id', $tableId);
            $db->execute();

            if ($paymentMethod === 'QRIS') {
                $db->query("INSERT INTO payments (order_id, payment_method, amount, status)
                            VALUES (:order_id, 'QRIS', :amount, 'Menunggu')");
                $db->bind(':order_id', $orderId);
                $db->bind(':amount', $subtotal);
                $db->execute();
            }

            $db->commit();
            $this->json([
                'status' => 'success',
                'order_number' => $orderNumber,
                'customer_token' => $customerToken,
            ]);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            $db->rollBack();
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log('Create customer order failed: ' . $e->getMessage());
            $this->json(['status' => 'error', 'message' => 'Pesanan gagal diproses. Silakan coba lagi.'], 500);
        }
    }

    public function check_status($orderNumber = null) {
        if (!$orderNumber) {
            $this->json(['status' => 'error', 'message' => 'Nomor pesanan tidak valid.'], 400);
        }

        $token = trim((string)($_GET['token'] ?? ''));
        $db = new Database();
        $db->query("SELECT status, payment_status, customer_token
                    FROM orders WHERE order_number = :order_number");
        $db->bind(':order_number', $orderNumber);
        $order = $db->single();

        if (!$order) {
            $this->json(['status' => 'error', 'message' => 'Pesanan tidak ditemukan.'], 404);
        }
        if (!empty($order['customer_token']) && !hash_equals((string)$order['customer_token'], $token)) {
            $this->json(['status' => 'error', 'message' => 'Akses pesanan tidak valid.'], 403);
        }

        unset($order['customer_token']);
        $this->json(['status' => 'success', 'order' => $order]);
    }
}
