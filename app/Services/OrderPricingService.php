<?php

namespace app\Services;

use app\Core\Database;

class OrderPricingService {
    public function validate(Database $db, array $items): array {
        if (empty($items)) {
            throw new \InvalidArgumentException('Keranjang kosong.');
        }

        $validatedItems = [];
        $subtotal = 0.0;
        $requestedByProduct = [];

        foreach ($items as $item) {
            $productId = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['qty'] ?? null, FILTER_VALIDATE_INT);

            if (!$productId || !$quantity || $quantity < 1 || $quantity > 99) {
                throw new \InvalidArgumentException('Produk atau jumlah pesanan tidak valid.');
            }

            $db->query("SELECT id, name, price, current_stock, has_unlimited_stock, is_available
                        FROM products
                        WHERE id = :id AND is_active = 1
                        FOR UPDATE");
            $db->bind(':id', $productId);
            $product = $db->single();

            if (!$product || !(int)$product['is_available']) {
                throw new \RuntimeException('Produk tidak ditemukan atau sedang tidak tersedia.');
            }

            $requestedByProduct[$productId] = ($requestedByProduct[$productId] ?? 0) + $quantity;
            if (!(int)$product['has_unlimited_stock'] && (int)$product['current_stock'] < $requestedByProduct[$productId]) {
                throw new \RuntimeException("Stok {$product['name']} tidak mencukupi. Tersisa: {$product['current_stock']}");
            }

            $selectedOptionIds = [];
            foreach (($item['options'] ?? []) as $option) {
                $optionValueId = filter_var($option['id'] ?? null, FILTER_VALIDATE_INT);
                if (!$optionValueId || in_array($optionValueId, $selectedOptionIds, true)) {
                    throw new \InvalidArgumentException('Pilihan produk tidak valid.');
                }
                $selectedOptionIds[] = $optionValueId;
            }

            $db->query("SELECT id FROM product_options WHERE product_id = :product_id AND is_required = 1");
            $db->bind(':product_id', $productId);
            $requiredOptionIds = array_map('intval', array_column($db->resultSet(), 'id'));

            $validatedOptions = [];
            $selectedCounts = [];
            $additionalPrice = 0.0;

            foreach ($selectedOptionIds as $optionValueId) {
                $db->query("SELECT pov.id, pov.value_name, pov.additional_price, pov.is_available,
                                   po.id AS option_id, po.name AS option_name, po.is_required
                            FROM product_option_values pov
                            JOIN product_options po ON po.id = pov.option_id
                            WHERE pov.id = :value_id AND po.product_id = :product_id");
                $db->bind(':value_id', $optionValueId);
                $db->bind(':product_id', $productId);
                $optionValue = $db->single();

                if (!$optionValue || !(int)$optionValue['is_available']) {
                    throw new \RuntimeException('Salah satu pilihan produk tidak tersedia.');
                }

                $optionId = (int)$optionValue['option_id'];
                $selectedCounts[$optionId] = ($selectedCounts[$optionId] ?? 0) + 1;
                if ((int)$optionValue['is_required'] && $selectedCounts[$optionId] > 1) {
                    throw new \InvalidArgumentException("Pilihan {$optionValue['option_name']} hanya boleh dipilih satu kali.");
                }

                $optionPrice = (float)$optionValue['additional_price'];
                $additionalPrice += $optionPrice;
                $validatedOptions[] = [
                    'id' => (int)$optionValue['id'],
                    'option_id' => $optionId,
                    'option_name' => $optionValue['option_name'],
                    'value_name' => $optionValue['value_name'],
                    'price' => $optionPrice,
                ];
            }

            foreach ($requiredOptionIds as $requiredOptionId) {
                if (($selectedCounts[$requiredOptionId] ?? 0) !== 1) {
                    throw new \InvalidArgumentException('Semua pilihan wajib harus diisi.');
                }
            }

            $unitPrice = (float)$product['price'] + $additionalPrice;
            $lineSubtotal = $unitPrice * $quantity;
            $subtotal += $lineSubtotal;

            $validatedItems[] = [
                'product_id' => (int)$product['id'],
                'product_name' => $product['name'],
                'price' => $unitPrice,
                'qty' => $quantity,
                'note' => mb_substr(trim((string)($item['note'] ?? '')), 0, 500),
                'subtotal' => $lineSubtotal,
                'options' => $validatedOptions,
            ];
        }

        return ['items' => $validatedItems, 'subtotal' => $subtotal];
    }
}
