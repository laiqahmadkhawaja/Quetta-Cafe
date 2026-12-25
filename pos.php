<?php
$pageTitle = 'POS Billing — تیز بلنگ';
require_once __DIR__ . '/includes/header.php';

$cur = $settings['currency'];
$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order, id")->fetchAll();
$items = $pdo->query("SELECT m.*, c.name AS cat_name, c.group_type FROM menu_items m JOIN categories c ON c.id = m.category_id WHERE m.is_active = 1 ORDER BY c.sort_order, m.name")->fetchAll();
$customers = $pdo->query("SELECT id, name, balance_due FROM customers ORDER BY name")->fetchAll();
$accounts = getActiveAccounts($pdo);
?>

<div class="pos-layout">
    <!-- Left: Menu Selection -->
    <div>
        <div style="margin-bottom:12px;">
            <input type="text" id="menuSearch" class="form-control" placeholder="Search chai, paratha, omelette... (تلاش کریں)" oninput="filterMenu()">
        </div>

        <div class="pos-cats" id="catTabs">
            <button type="button" class="cat-pill active" onclick="selectCat(0, this)">All Items</button>
            <?php foreach ($categories as $c): ?>
                <button type="button" class="cat-pill" onclick="selectCat(<?= (int)$c['id'] ?>, this)">
                    <?= h($c['icon']) ?> <?= h($c['name']) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="pos-items-grid" id="menuGrid">
            <?php foreach ($items as $it): ?>
            <div class="pos-item-card"
                 data-cat="<?= (int)$it['category_id'] ?>"
                 data-search="<?= h(strtolower($it['name'] . ' ' . $it['name_ur'])) ?>"
                 onclick="addToCart(<?= (int)$it['id'] ?>, <?= h(json_encode($it['name'])) ?>, <?= (float)$it['price'] ?>)">
                <div>
                    <div class="pos-item-name"><?= h($it['name']) ?></div>
                    <?php if ($it['name_ur']): ?>
                        <div class="pos-item-ur"><?= h($it['name_ur']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="pos-item-price">
                    <?= formatMoney((float)$it['price'], $cur) ?>
                    <small style="font-weight:500; color:var(--muted);">/ <?= h($it['sale_unit'] ?: 'piece') ?></small>
                    <?php if (!empty($it['track_stock'])): ?>
                        <div style="font-size:11px; font-weight:600; color:<?= (float)$it['stock_qty'] > 0 ? 'var(--success)' : 'var(--danger)' ?>; margin-top:2px;">
                            Stock: <?= (float)$it['stock_qty'] ?> <?= h($it['sale_unit']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Right: Current Bill / Cart -->
    <div class="card cart-panel" id="cartPanel">
        <div class="card-header">
            <span class="card-title">Current Bill / موجودہ بل</span>
            <button type="button" class="btn btn-outline btn-sm" onclick="clearCart()">Clear</button>
        </div>

        <div class="cart-items" id="cartItems">
            <div style="text-align:center; padding:30px 10px; color:var(--muted);">
                Tap items on the left to add to bill.
            </div>
        </div>

        <div class="form-grid" style="margin-bottom:8px;">
            <div class="form-group" style="margin-bottom:0;">
                <label>Order Type</label>
                <select id="orderType" class="form-control">
                    <option value="Dine-In">Dine-In</option>
                    <option value="Takeaway">Takeaway (Parcel)</option>
                    <option value="Delivery">Delivery</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label>Table / Note</label>
                <input type="text" id="tableNo" class="form-control" placeholder="e.g. Table 4">
            </div>
        </div>

        <div class="form-grid" style="margin-bottom:8px;">
            <div class="form-group" style="margin-bottom:0;">
                <label>Payment</label>
                <select id="paymentMethod" class="form-control" onchange="toggleCustomerSelect()">
                    <option value="Cash">Cash</option>
                    <option value="JazzCash">JazzCash</option>
                    <option value="EasyPaisa">EasyPaisa</option>
                    <option value="Bank">Bank Transfer</option>
                    <?php if (!empty($settings['enable_udhaar'])): ?>
                    <option value="Udhaar">Udhaar (Credit)</option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label>Discount (<?= h($cur) ?>)</label>
                <input type="number" id="discountInput" class="form-control" value="0" min="0" oninput="renderCart()">
            </div>
        </div>

        <div class="form-group" id="accountWrap">
            <label>Receive Into Account (اکاؤنٹ)</label>
            <select id="accountId" class="form-control">
                <?php foreach ($accounts as $acc): ?>
                    <option value="<?= (int)$acc['id'] ?>" data-type="<?= h($acc['account_type']) ?>" data-default="<?= (int)$acc['is_default'] ?>">
                        <?= h($acc['name']) ?> (<?= formatMoney((float)$acc['current_balance'], $cur) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" id="customerWrap" style="display:none;">
            <label>Select Customer (for Udhaar)</label>
            <select id="customerId" class="form-control">
                <option value="">-- Choose Customer --</option>
                <?php foreach ($customers as $cu): ?>
                    <option value="<?= (int)$cu['id'] ?>"><?= h($cu['name']) ?> (Due: <?= formatMoney((float)$cu['balance_due'], $cur) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="border-top:1px solid var(--border); padding-top:12px; margin-top:8px;">
            <div style="display:flex; justify-content:space-between; font-size:14px; margin-bottom:4px;">
                <span>Subtotal</span>
                <strong id="subtotalDisplay"><?= h($cur) ?> 0</strong>
            </div>
            <div style="display:flex; justify-content:space-between; font-size:19px; font-weight:800; margin-bottom:12px;">
                <span>Total</span>
                <span id="totalDisplay" style="color:var(--primary-dark);"><?= h($cur) ?> 0</span>
            </div>
            <button type="button" id="saveBtn" class="btn btn-success" style="width:100%; font-size:15px;" onclick="submitOrder()">
                ✅ Save &amp; Print Bill
            </button>
        </div>
    </div>
</div>

<!-- Mobile Floating Cart Bar -->
<div class="mobile-cart-bar" id="mobileCartBar" onclick="document.getElementById('cartPanel').scrollIntoView({behavior:'smooth'})">
    <div>
        <strong id="mobCount">0 items</strong> &bull; <span id="mobTotal"><?= h($cur) ?> 0</span>
    </div>
    <span style="font-weight:700; color:#FCD34D;">View Bill ↓</span>
</div>

<script>
const CUR = <?= json_encode($cur) ?>;
let activeCat = 0;
let cart = []; // {id, name, price, qty, notes}

function selectCat(catId, btn) {
    activeCat = catId;
    document.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filterMenu();
}

function filterMenu() {
    const q = document.getElementById('menuSearch').value.trim().toLowerCase();
    document.querySelectorAll('.pos-item-card').forEach(card => {
        const catMatch = (activeCat === 0 || Number(card.dataset.cat) === activeCat);
        const searchMatch = (!q || card.dataset.search.includes(q));
        card.style.display = (catMatch && searchMatch) ? 'flex' : 'none';
    });
}

function addToCart(id, name, price) {
    const existing = cart.find(i => i.id === id);
    if (existing) {
        existing.qty += 1;
    } else {
        cart.push({ id, name, price, qty: 1, notes: '' });
    }
    renderCart();
}

function updateQty(idx, delta) {
    cart[idx].qty += delta;
    if (cart[idx].qty <= 0) {
        cart.splice(idx, 1);
    }
    renderCart();
}

function editNote(idx) {
    const n = prompt('Item note (e.g. Cheeni Kum, Extra Karak, Desi Ghee):', cart[idx].notes || '');
    if (n !== null) {
        cart[idx].notes = n.trim();
        renderCart();
    }
}

function clearCart() {
    cart = [];
    document.getElementById('discountInput').value = 0;
    renderCart();
}

function toggleCustomerSelect() {
    const pm = document.getElementById('paymentMethod').value;
    const isUdhaar = (pm === 'Udhaar');
    document.getElementById('customerWrap').style.display = isUdhaar ? 'block' : 'none';
    document.getElementById('accountWrap').style.display = isUdhaar ? 'none' : 'block';

    if (!isUdhaar) {
        const sel = document.getElementById('accountId');
        let bestIdx = -1;
        for (let i = 0; i < sel.options.length; i++) {
            const opt = sel.options[i];
            if (opt.dataset.type === pm) {
                if (opt.dataset.default === '1') { bestIdx = i; break; }
                if (bestIdx === -1) bestIdx = i;
            }
        }
        if (bestIdx !== -1) sel.selectedIndex = bestIdx;
    }
}
document.addEventListener('DOMContentLoaded', toggleCustomerSelect);

function renderCart() {
    const box = document.getElementById('cartItems');
    const mobBar = document.getElementById('mobileCartBar');
    let subtotal = 0;
    let totalQty = 0;

    if (cart.length === 0) {
        box.innerHTML = '<div style="text-align:center; padding:30px 10px; color:var(--muted);">Tap items on the left to add to bill.</div>';
        mobBar.style.display = 'none';
    } else {
        let html = '';
        cart.forEach((item, idx) => {
            const line = item.price * item.qty;
            subtotal += line;
            totalQty += item.qty;
            html += `
                <div class="cart-row">
                    <div style="flex:1; min-width:0;">
                        <div style="font-weight:700; font-size:13.5px;">${escapeHtml(item.name)}</div>
                        <div style="font-size:12px; color:var(--muted);">
                            ${CUR} ${item.price} x ${item.qty} = <strong>${CUR} ${line}</strong>
                            ${item.notes ? `<br><span style="color:var(--primary-dark);">Note: ${escapeHtml(item.notes)}</span>` : ''}
                        </div>
                        <a href="javascript:void(0)" onclick="editNote(${idx})" style="font-size:11px; color:var(--info);">+ Note</a>
                    </div>
                    <div class="qty-controls">
                        <button type="button" class="qty-btn" onclick="updateQty(${idx}, -1)">-</button>
                        <strong style="min-width:18px; text-align:center;">${item.qty}</strong>
                        <button type="button" class="qty-btn" onclick="updateQty(${idx}, 1)">+</button>
                    </div>
                </div>
            `;
        });
        box.innerHTML = html;
        if (window.innerWidth <= 1024) {
            mobBar.style.display = 'flex';
        }
    }

    const discount = Math.max(0, Number(document.getElementById('discountInput').value || 0));
    const total = Math.max(0, subtotal - discount);

    document.getElementById('subtotalDisplay').textContent = CUR + ' ' + subtotal.toLocaleString();
    document.getElementById('totalDisplay').textContent = CUR + ' ' + total.toLocaleString();
    document.getElementById('mobCount').textContent = totalQty + ' items';
    document.getElementById('mobTotal').textContent = CUR + ' ' + total.toLocaleString();
}

function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

async function submitOrder() {
    if (cart.length === 0) {
        alert('Please add items to the bill first.');
        return;
    }
    const pm = document.getElementById('paymentMethod').value;
    const customerId = document.getElementById('customerId').value;
    if (pm === 'Udhaar' && !customerId) {
        alert('Please select a customer for Udhaar.');
        return;
    }

    const btn = document.getElementById('saveBtn');
    btn.disabled = true;
    btn.textContent = 'Saving...';

    try {
        const res = await fetch('api/save_order.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                items: cart,
                order_type: document.getElementById('orderType').value,
                table_no: document.getElementById('tableNo').value,
                payment_method: pm,
                account_id: (pm === 'Udhaar') ? null : (document.getElementById('accountId').value || null),
                customer_id: customerId || null,
                discount: Number(document.getElementById('discountInput').value || 0)
            })
        });
        const data = await res.json();
        if (data.ok) {
            window.location.href = 'receipt.php?id=' + data.order_id;
        } else {
            alert(data.error || 'Error saving order');
            btn.disabled = false;
            btn.textContent = '✅ Save & Print Bill';
        }
    } catch (e) {
        alert('Network error: ' + e.message);
        btn.disabled = false;
        btn.textContent = '✅ Save & Print Bill';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
