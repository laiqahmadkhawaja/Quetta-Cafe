<?php
/**
 * Migration 002: Seed initial Quetta Cafe demo data (runs once if settings is empty).
 */
return function (PDO $pdo): void {
    $exists = (int)$pdo->query("SELECT COUNT(*) FROM settings")->fetchColumn();
    if ($exists > 0) {
        return;
    }

    // 1. Default Cafe Settings
    $pdo->prepare("INSERT INTO settings (cafe_name, cafe_tagline, phone, address, currency, receipt_footer, enable_udhaar) VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute([
            'Quetta Bismillah Chai & Paratha',
            'Authentic Karak Chai & Crispy Parathas',
            '0300-1234567',
            'Main Rashid Minhas Road, Karachi',
            'Rs.',
            'Shukriya! Dobara Tashreef Layein.',
            1
        ]);

    // 2. Default Users (Admin & Cashier)
    $adminPin = password_hash('1234', PASSWORD_DEFAULT);
    $cashierPin = password_hash('0000', PASSWORD_DEFAULT);
    $stmtUser = $pdo->prepare("INSERT INTO users (name, username, pin_hash, role) VALUES (?, ?, ?, ?)");
    $stmtUser->execute(['Haji Khan (Owner)', 'admin', $adminPin, 'admin']);
    $stmtUser->execute(['Bilal (Cashier)', 'cashier', $cashierPin, 'cashier']);

    // 3. Categories
    $categories = [
        ['Chai & Beverages', 'چائے اور مشروبات', 'chai', '☕', 1],
        ['Parathas', 'پراٹھے', 'paratha', '🫓', 2],
        ['Eggs & Nashta', 'انڈے اور ناشتہ', 'nashta', '🍳', 3],
        ['Kabab & Sides', 'کباب اور لوازمات', 'sides', '🍖', 4],
        ['Combos & Deals', 'ڈیلز', 'deals', '⭐', 5],
    ];
    $catIds = [];
    $stmtCat = $pdo->prepare("INSERT INTO categories (name, name_ur, group_type, icon, sort_order) VALUES (?, ?, ?, ?, ?)");
    foreach ($categories as $c) {
        $stmtCat->execute($c);
        $catIds[$c[2]] = (int)$pdo->lastInsertId();
    }

    // 4. Menu Items
    $items = [
        [$catIds['chai'], 'Karak Chai', 'کڑک چائے', 80, 1],
        [$catIds['chai'], 'Doodh Patti', 'دودھ پتی', 100, 1],
        [$catIds['chai'], 'Special Malai Chai', 'سپیشل ملائی چائے', 130, 1],
        [$catIds['chai'], 'Matka Chai', 'مٹکہ چائے', 150, 1],
        [$catIds['chai'], 'Kashmiri Chai (Pink)', 'کشمیری چائے', 160, 1],
        [$catIds['chai'], 'Peshawari Kahwa', 'پشاوری قہوہ', 70, 1],
        [$catIds['chai'], 'Elaichi Chai', 'الائچی چائے', 110, 1],
        [$catIds['paratha'], 'Sada Lacha Paratha', 'سادہ لچھا پراٹھا', 90, 1],
        [$catIds['paratha'], 'Anda Paratha', 'انڈا پراٹھا', 150, 1],
        [$catIds['paratha'], 'Aloo Paratha', 'آلو پراٹھا', 140, 1],
        [$catIds['paratha'], 'Cheese Paratha', 'چیز پراٹھا', 220, 1],
        [$catIds['paratha'], 'Aloo Cheese Paratha', 'آلو چیز پراٹھا', 250, 1],
        [$catIds['paratha'], 'Chicken Cheese Paratha', 'چکن چیز پراٹھا', 320, 1],
        [$catIds['paratha'], 'Cheeni / Malai Paratha', 'چینی ملائی پراٹھا', 160, 1],
        [$catIds['paratha'], 'Nutella Paratha', 'نوٹیلا پراٹھا', 280, 1],
        [$catIds['nashta'], 'Anda Omelette', 'انڈا آملیٹ', 100, 1],
        [$catIds['nashta'], 'Half Fry Egg', 'ہاف فرائی انڈا', 80, 1],
        [$catIds['nashta'], 'Boiled Egg (2 pcs)', 'ابلے انڈے', 100, 1],
        [$catIds['nashta'], 'Fresh Malai Plate', 'تازہ ملائی پلیٹ', 120, 1],
        [$catIds['nashta'], 'Chana / Daal Plate', 'چنا / دال پلیٹ', 150, 1],
        [$catIds['sides'], 'Chapli Kabab', 'چپلی کباب', 180, 1],
        [$catIds['sides'], 'Shami Kabab (2 pcs)', 'شامی کباب', 140, 1],
        [$catIds['sides'], 'Bun Kabab', 'بن کباب', 160, 1],
        [$catIds['deals'], 'Nashta Deal (Anda Paratha + Karak Chai)', 'ناشتہ ڈیل', 210, 1],
        [$catIds['deals'], 'Dost Deal (2 Sada Paratha + 2 Chai)', 'دوست ڈیل', 320, 1],
    ];
    $stmtItem = $pdo->prepare("INSERT INTO menu_items (category_id, name, name_ur, price, is_active) VALUES (?, ?, ?, ?, ?)");
    $menuIds = [];
    foreach ($items as $it) {
        $stmtItem->execute($it);
        $menuIds[$it[1]] = (int)$pdo->lastInsertId();
    }

    // 5. Suppliers
    $suppliers = [
        ['Bismillah Egg Traders', 'Haji Aslam', '0301-5551122', 'Eggs (Trays)'],
        ['Al-Madina Dairy Farm', 'Ustad Tariq', '0321-8884433', 'Fresh Milk & Malai'],
        ['Quetta Flour Mills', 'Najeebullah', '0333-4449988', 'Fine Aata & Maida'],
        ['Peshawar Tea Depot', 'Gulab Khan', '0345-7772211', 'Chai Patti & Elaichi'],
        ['Khyber Gas & Oil', 'Sher Ali', '0312-9996655', 'LPG Cylinder & Ghee'],
    ];
    $supIds = [];
    $stmtSup = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, supplies_note, balance_due) VALUES (?, ?, ?, ?, 0)");
    foreach ($suppliers as $s) {
        $stmtSup->execute($s);
        $supIds[] = (int)$pdo->lastInsertId();
    }

    // 6. Raw Materials Stock
    $materials = [
        ['Eggs (30-pc Tray)', 'tray', 14, 5],
        ['Fresh Milk', 'liter', 65, 20],
        ['Fine Aata / Maida', 'kg', 120, 25],
        ['Chai Patti', 'kg', 12, 3],
        ['Cooking Ghee / Oil', 'kg', 28, 8],
        ['Sugar (Cheeni)', 'kg', 30, 10],
    ];
    $matIds = [];
    $stmtMat = $pdo->prepare("INSERT INTO raw_materials (name, unit, current_stock, min_stock) VALUES (?, ?, ?, ?)");
    foreach ($materials as $m) {
        $stmtMat->execute($m);
        $matIds[] = (int)$pdo->lastInsertId();
    }

    // 7. Sample Bulk Purchases & Supplier Payments
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $purchases = [
        [$supIds[0], $matIds[0], 'Eggs (30-pc Tray)', 10, 'tray', 850, 8500, 5000, $today, 'Morning egg tray delivery'],
        [$supIds[1], $matIds[1], 'Fresh Milk', 80, 'liter', 210, 16800, 16800, $today, 'Morning & evening milk'],
        [$supIds[2], $matIds[2], 'Fine Aata / Maida', 100, 'kg', 155, 15500, 10000, $yesterday, '2 bags x 50kg'],
    ];
    $stmtPur = $pdo->prepare("INSERT INTO supplier_purchases (supplier_id, material_id, item_name, qty, unit, unit_price, total_amount, paid_amount, purchase_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($purchases as $p) {
        $stmtPur->execute($p);
        $due = $p[6] - $p[7];
        if ($due > 0) {
            $pdo->prepare("UPDATE suppliers SET balance_due = balance_due + ? WHERE id = ?")->execute([$due, $p[0]]);
        }
        if ($p[7] > 0) {
            $pdo->prepare("INSERT INTO supplier_payments (supplier_id, amount, payment_method, payment_date, notes) VALUES (?, ?, 'Cash', ?, ?)")
                ->execute([$p[0], $p[7], $p[8], 'Paid at purchase: ' . $p[2]]);
        }
    }

    // 8. Sample Regular Customers
    $customers = [
        ['Ustad Majeed (Workshop)', '0302-1112233', 640],
        ['Ali Raza (Nearby Shop)', '0313-4445566', 0],
        ['Imran Driver', '0344-7778899', 230],
    ];
    $custIds = [];
    $stmtCust = $pdo->prepare("INSERT INTO customers (name, phone, balance_due) VALUES (?, ?, ?)");
    foreach ($customers as $cu) {
        $stmtCust->execute($cu);
        $custIds[] = (int)$pdo->lastInsertId();
    }

    // 9. Sample Daily Expenses
    $expenses = [
        ['Gas / Cylinder', 2200, 'Cash', 'Bismillah Gas', $today, '11.8kg commercial cylinder refill'],
        ['Staff Wage / Chaiwala', 1500, 'Cash', 'Master Gul (Paratha)', $today, 'Daily ustaad wage'],
        ['Ice & Disposable Cups', 450, 'Cash', 'Local Market', $today, 'Parcel cups & ice block'],
        ['Electricity / Generator', 800, 'Cash', 'Petrol for Gen', $today, 'Load shedding backup'],
    ];
    $stmtExp = $pdo->prepare("INSERT INTO expenses (category, amount, payment_method, paid_to, expense_date, notes) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($expenses as $ex) {
        $stmtExp->execute($ex);
    }

    // 10. Sample Today's Orders
    $sampleOrders = [
        ['Dine-In', 'Table 1', 'Cash', 'Paid', null, [
            ['Karak Chai', 80, 4],
            ['Anda Paratha', 150, 2],
            ['Sada Lacha Paratha', 90, 2],
        ]],
        ['Dine-In', 'Table 3', 'JazzCash', 'Paid', null, [
            ['Doodh Patti', 100, 3],
            ['Cheese Paratha', 220, 1],
            ['Chicken Cheese Paratha', 320, 1],
        ]],
        ['Takeaway', 'Parcel', 'Cash', 'Paid', null, [
            ['Karak Chai', 80, 6],
            ['Aloo Paratha', 140, 3],
            ['Anda Omelette', 100, 2],
        ]],
        ['Dine-In', 'Table 2', 'Udhaar', 'Pending', $custIds[0], [
            ['Karak Chai', 80, 3],
            ['Sada Lacha Paratha', 90, 2],
            ['Chapli Kabab', 180, 1],
        ]],
        ['Dine-In', 'Table 5', 'Cash', 'Paid', null, [
            ['Matka Chai', 150, 2],
            ['Anda Paratha', 150, 2],
            ['Fresh Malai Plate', 120, 1],
        ]],
    ];

    $stmtOrd = $pdo->prepare("INSERT INTO orders (order_no, order_type, table_no, payment_method, payment_status, customer_id, subtotal, discount, total_amount, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?)");
    $stmtOrdItem = $pdo->prepare("INSERT INTO order_items (order_id, menu_item_id, item_name, qty, unit_price, line_total, notes) VALUES (?, ?, ?, ?, ?, ?, '')");

    $idx = 1;
    foreach ($sampleOrders as $o) {
        $subtotal = 0;
        foreach ($o[5] as $line) {
            $subtotal += $line[1] * $line[2];
        }
        $orderNo = 'QC-' . date('ymd') . '-' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
        $createdAt = date('Y-m-d H:i:s', strtotime("-" . (6 - $idx) * 25 . " minutes"));
        $stmtOrd->execute([$orderNo, $o[0], $o[1], $o[2], $o[3], $o[4], $subtotal, $subtotal, $createdAt]);
        $orderId = (int)$pdo->lastInsertId();
        foreach ($o[5] as $line) {
            $stmtOrdItem->execute([$orderId, $menuIds[$line[0]], $line[0], $line[2], $line[1], $line[1] * $line[2]]);
        }
        $idx++;
    }
};
