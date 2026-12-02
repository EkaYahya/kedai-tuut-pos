-- Seed Roles
INSERT INTO roles (name, description) VALUES 
('Admin', 'Pemilik atau Pengelola'),
('Kasir', 'Kasir Depan'),
('Dapur', 'Dapur atau Bar');

-- Seed Users. Password awal: admin12345, kasir12345, dapur12345.
INSERT INTO users (username, password_hash, full_name, role_id) VALUES
('admin', '$2y$10$dYs6WBgjwks1VTqd5cQA0.rK72KEULoVlpigT8B8IbrdtYoGsRyGm', 'Admin Kedai Tuut', 1),
('kasir', '$2y$10$T90OD6FwxIUvrM0A9lSVvOl8CVdtJc0tEPbde4b5o10DMYC.NVerS', 'Kasir Pagi', 2),
('dapur', '$2y$10$L9ceB3Y0C8Y5xp5SW4nefe8nol8fDCsirbxuS1CUHRx.tnHUDdqpO', 'Dapur Utama', 3);

-- For now, let's put these categories:
INSERT INTO categories (name, description, sort_order) VALUES
('Kopi', 'Aneka olahan kopi', 1),
('Minuman Panas', 'Minuman hangat penghilang penat', 2),
('Minuman Dingin', 'Minuman segar dingin', 3),
('Minuman Segar', 'Minuman pelepas dahaga', 4),
('Makanan', 'Makanan berat', 5),
('Cemilan', 'Teman nongkrong', 6),
('Roti Bakar', 'Roti bakar aneka rasa', 7);

-- Seed Products
INSERT INTO products (sku, name, category_id, description, price, has_unlimited_stock, current_stock) VALUES
('KOP-01', 'Kopi Hitam', 1, 'Kopi hitam tubruk asli', 5000.00, TRUE, 0),
('KOP-02', 'Kopi Susu', 1, 'Kopi dengan paduan susu kental manis', 7000.00, TRUE, 0),
('MIN-01', 'Es Teh', 3, 'Es teh manis segar', 5000.00, TRUE, 0),
('MIN-02', 'Aneka Nutrisari', 4, 'Minuman serbuk aneka rasa buah', 6000.00, TRUE, 0),
('MIN-03', 'Extra Joss Susu', 4, 'Extra Joss dengan susu', 8000.00, TRUE, 0),
('MAK-01', 'Nasi Telur', 5, 'Nasi putih dengan telur', 10000.00, FALSE, 20),
('MAK-02', 'Nasi Telur dan Topping', 5, 'Nasi telur dengan tambahan sosis/nugget', 13000.00, FALSE, 20),
('MAK-03', 'Nasi Goreng', 5, 'Nasi goreng spesial warkop', 13000.00, FALSE, 15),
('ROT-01', 'Roti Bakar Cokelat', 7, 'Roti bakar dengan selai cokelat', 10000.00, FALSE, 10),
('ROT-02', 'Roti Bakar Keju', 7, 'Roti bakar dengan keju parut', 10000.00, FALSE, 10),
('CEM-01', 'Aneka Cemilan', 6, 'Kentang goreng, sosis, dll', 10000.00, FALSE, 15);

-- Seed Tables
INSERT INTO tables_master (table_code, name, area, capacity, qr_token) VALUES
('T01', 'Meja 01', 'Indoor', 2, 'token_m01_abc123'),
('T02', 'Meja 02', 'Indoor', 2, 'token_m02_abc123'),
('T03', 'Meja 03', 'Indoor', 4, 'token_m03_abc123'),
('T04', 'Meja 04', 'Indoor', 4, 'token_m04_abc123'),
('T05', 'Meja 05', 'Teras', 2, 'token_m05_abc123'),
('T06', 'Meja 06', 'Teras', 2, 'token_m06_abc123'),
('T07', 'Meja 07', 'Teras', 4, 'token_m07_abc123'),
('T08', 'Meja 08', 'Teras', 4, 'token_m08_abc123'),
('T09', 'Meja 09', 'Depan', 2, 'token_m09_abc123'),
('T10', 'Meja 10', 'Depan', 2, 'token_m10_abc123');

-- Seed Settings
INSERT INTO settings (setting_key, setting_value, description) VALUES
('business_name', 'Kedai Tuut', 'Nama bisnis yang tampil di seluruh aplikasi'),
('app_name', 'Kedai Tuut POS', 'Nama aplikasi/warkop'),
('store_address', 'Jl. Contoh Warkop No. 1', 'Alamat warkop'),
('store_phone', '081234567890', 'Nomor WhatsApp'),
('is_store_open', '1', 'Status Buka (1) atau Tutup (0)'),
('tax_percentage', '0', 'Pajak (persen)'),
('service_percentage', '0', 'Biaya Layanan (persen)'),
('receipt_footer', 'Terima kasih telah berkunjung ke Kedai Tuut!', 'Pesan bawah struk');
