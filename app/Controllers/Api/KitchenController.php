<?php

namespace app\Controllers\Api;

use app\Core\Controller;
use app\Core\Database;

class KitchenController extends Controller {
    public function __construct() {
        $this->requireApiRole(['admin', 'dapur']);
    }

    public function active_orders() {
        $db = new Database();
        $db->query("SELECT o.id, o.order_number, o.order_type, o.status, o.created_at,
                           t.name AS table_name
                    FROM orders o
                    LEFT JOIN tables_master t ON o.table_id = t.id
                    WHERE o.status IN ('Diterima', 'Sedang Dibuat')
                    ORDER BY o.created_at ASC");
        $orders = $db->resultSet();

        if (empty($orders)) {
            $this->json(['status' => 'success', 'orders' => []]);
        }

        $orderPlaceholders = [];
        foreach ($orders as $index => $order) {
            $orderPlaceholders[] = ':order_' . $index;
        }

        $db->query("SELECT id, order_id, product_name_snapshot, quantity, item_note
                    FROM order_items
                    WHERE order_id IN (" . implode(',', $orderPlaceholders) . ")
                    ORDER BY id ASC");
        foreach ($orders as $index => $order) {
            $db->bind(':order_' . $index, (int)$order['id']);
        }
        $items = $db->resultSet();

        $optionsByItem = [];
        if (!empty($items)) {
            $itemPlaceholders = [];
            foreach ($items as $index => $item) {
                $itemPlaceholders[] = ':item_' . $index;
            }

            $db->query("SELECT order_item_id,
                               option_name_snapshot AS option_name,
                               value_name_snapshot AS option_value_name
                        FROM order_item_options
                        WHERE order_item_id IN (" . implode(',', $itemPlaceholders) . ")
                        ORDER BY id ASC");
            foreach ($items as $index => $item) {
                $db->bind(':item_' . $index, (int)$item['id']);
            }
            foreach ($db->resultSet() as $option) {
                $optionsByItem[$option['order_item_id']][] = $option;
            }
        }

        $itemsByOrder = [];
        foreach ($items as $item) {
            $item['options'] = $optionsByItem[$item['id']] ?? [];
            $itemsByOrder[$item['order_id']][] = $item;
        }
        foreach ($orders as &$order) {
            $order['items'] = $itemsByOrder[$order['id']] ?? [];
        }
        unset($order);

        $this->json(['status' => 'success', 'orders' => $orders]);
    }

    public function mark_ready() {
        $this->requirePost();
        $this->requireApiCsrf();

        $input = $this->getPostData();
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            $this->json(['status' => 'error', 'message' => 'ID pesanan tidak valid.'], 422);
        }

        $db = new Database();
        try {
            $db->beginTransaction();
            $db->query("SELECT status FROM orders WHERE id = :id FOR UPDATE");
            $db->bind(':id', $id);
            $order = $db->single();
            if (!$order) {
                throw new \InvalidArgumentException('Pesanan tidak ditemukan.');
            }
            if (!in_array($order['status'], ['Diterima', 'Sedang Dibuat'], true)) {
                throw new \InvalidArgumentException('Status pesanan tidak dapat diubah dari dapur.');
            }

            $db->query("UPDATE orders SET status = 'Siap Disajikan' WHERE id = :id");
            $db->bind(':id', $id);
            $db->execute();

            $db->query("INSERT INTO order_status_histories
                        (order_id, previous_status, new_status, user_id)
                        VALUES (:order_id, :previous_status, 'Siap Disajikan', :user_id)");
            $db->bind(':order_id', $id);
            $db->bind(':previous_status', $order['status']);
            $db->bind(':user_id', (int)$_SESSION['user_id']);
            $db->execute();

            $db->commit();
            $this->json(['status' => 'success']);
        } catch (\InvalidArgumentException $e) {
            $db->rollBack();
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log('Kitchen status update failed: ' . $e->getMessage());
            $this->json(['status' => 'error', 'message' => 'Status dapur gagal diperbarui.'], 500);
        }
    }
}
