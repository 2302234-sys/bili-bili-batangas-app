<?php
// vdashboard.php - FINAL UPDATED: Standardized Categories & Profile Logic
session_set_cookie_params(0, '/');
session_start();

require_once '../php/db_connect.php';

// Check login status
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header('Location: ../registration.html');
    exit;
}

$vendor_id = $_SESSION['user_id'];

// Fetch Vendor Details
$vendor_sql = "SELECT first_name, last_name, stall_name, status, is_open FROM vendor WHERE vendor_id = ?";
$v_stmt = $conn->prepare($vendor_sql);
$v_stmt->bind_param('i', $vendor_id);
$v_stmt->execute();
$vendor_data = $v_stmt->get_result()->fetch_assoc();

if (!$vendor_data) {
    header('Location: ../php/logout.php');
    exit;
}

if ($vendor_data['status'] === 'pending') {
    header('Location: ../pending.html');
    exit;
}
if ($vendor_data['status'] === 'rejected') {
    echo "Your account has been rejected. Please contact support.";
    exit;
}

$v_stmt->close();

$is_open = isset($vendor_data['is_open']) && $vendor_data['is_open'] === 'yes';
$business_name = $vendor_data['stall_name'] ?? 'My Shop';
$vendor_name = $vendor_data['first_name'] ?? 'Vendor'; 

// --- Data Fetching ---
$today = date('Y-m-d');

// 1. Product Count
$prod_res = $conn->query("SELECT COUNT(*) as count FROM product WHERE vendor_id = $vendor_id");
$prod_count = $prod_res->fetch_assoc()['count'] ?? 0;

// 2. Orders Today Count
$order_sql = "SELECT COUNT(DISTINCT o.order_id) as count 
              FROM `order` o
              JOIN order_item oi ON o.order_id = oi.order_id
              JOIN product p ON oi.product_id = p.product_id
              WHERE p.vendor_id = $vendor_id AND DATE(o.order_date) = '$today'";
$order_count = $conn->query($order_sql)->fetch_assoc()['count'] ?? 0;

// 3. Sales Today Total
$sales_sql = "SELECT SUM(oi.price * oi.quantity) as total
              FROM order_item oi
              JOIN product p ON oi.product_id = p.product_id
              JOIN `order` o ON oi.order_id = o.order_id
              LEFT JOIN delivery d ON o.order_id = d.order_id
              WHERE p.vendor_id = $vendor_id
              AND DATE(o.order_date) = '$today'
              AND (o.order_status = 'completed' OR d.delivery_status = 'delivered')";
$todays_sales = $conn->query($sales_sql)->fetch_assoc()['total'] ?? 0.00;

// 4. Shop Rating
$rate_sql = "SELECT AVG(r.shop_rating) as avg, COUNT(*) as cnt 
             FROM order_reviews r 
             JOIN delivery d ON r.order_id = d.order_id 
             WHERE d.vendor_id = $vendor_id";
$rate_res = $conn->query($rate_sql)->fetch_assoc();
$review_count = $rate_res['cnt'] ?? 0;
$shop_rating = ($review_count > 0) ? number_format($rate_res['avg'], 1) : '0.0';

// 5. Daily Sales (Last 7 Days)
$daily_sales_data = [];
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $daily_sales_data[$date] = 0;
}

$daily_sql = "SELECT DATE(o.order_date) as date, SUM(oi.price * oi.quantity) as total 
              FROM order_item oi
              JOIN product p ON oi.product_id = p.product_id 
              JOIN `order` o ON oi.order_id = o.order_id 
              LEFT JOIN delivery d ON o.order_id = d.order_id 
              WHERE p.vendor_id = $vendor_id 
              AND (o.order_status = 'completed' OR d.delivery_status = 'delivered')
              AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
              GROUP BY DATE(o.order_date)";

$daily_res = $conn->query($daily_sql);
while($row = $daily_res->fetch_assoc()) {
    $daily_sales_data[$row['date']] = $row['total'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($business_name); ?> - Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <style>
        :root { --primary: #76944C; --header-yellow: #FFC107; --accent: #FFD21F; --dark: #385E1E; --bg: #f4f6f8; --text: #333; --white: #fff; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background-image: url('../pics/bg.png'); background-size: cover; background-attachment: fixed; color: var(--text); min-height: 100vh; }

        .top-header { background: var(--header-yellow); padding: 0.8rem 2rem; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .brand-logo { font-weight: 800; font-size: 1.3rem; display: flex; align-items: center; gap: 10px; color: white; }
        .header-controls { display: flex; gap: 20px; align-items: center; }
        .header-img { height: 50px; width: auto; object-fit: contain; margin-right: 10px; }
        
        .user-pill { background: rgba(255,255,255,0.2); padding: 5px 15px; border-radius: 30px; color: white; font-weight: 600; cursor: pointer; transition: 0.2s; display: flex; align-items: center; gap: 8px; }
        .user-pill:hover { background: rgba(255,255,255,0.4); }

        .dashboard-container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; display: grid; grid-template-columns: 3fr 1.2fr; gap: 2rem; }
        .main-panel, .sidebar-widgets { display: flex; flex-direction: column; gap: 2rem; }

        /* ORDERS */
        .order-section { background: white; border-radius: 20px; padding: 1.5rem; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .tabs-nav { display: flex; gap: 10px; border-bottom: 2px solid #eee; margin-bottom: 20px; overflow-x: auto; }
        .tab-btn { background: none; border: none; padding: 10px 20px; font-weight: 700; color: #888; cursor: pointer; border-bottom: 3px solid transparent; white-space: nowrap; }
        .tab-btn:hover, .tab-btn.active { color: var(--primary); border-bottom-color: var(--primary); }
        
        .order-card { border: 1px solid #eee; border-radius: 12px; padding: 15px; margin-bottom: 15px; background: #fafafa; }
        .order-header { display: flex; justify-content: space-between; margin-bottom: 10px; font-weight: 700; }
        .order-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #eee; padding-top: 10px; margin-top: 10px; }
        .btn-action { padding: 8px 16px; border-radius: 20px; border: none; font-weight: 700; cursor: pointer; font-size: 0.8rem; }
        .btn-green { background: #4CAF50; color: white; }
        .btn-blue { background: #2196F3; color: white; }
        .btn-orange { background: #FF9800; color: white; }

        /* INVENTORY */
        .inventory-card { background: #66BB6A; border-radius: 20px; padding: 1.5rem; color: white; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 15px; }
        .product-item { background: white; border-radius: 12px; padding: 10px; position: relative; color: #333; transition: transform 0.2s; }
        .product-item:hover { transform: translateY(-3px); }
        .product-img { width: 100%; height: 120px; object-fit: contain; background: #fff; border-radius: 8px; margin-bottom: 8px; border: 1px solid #eee; }
        .product-desc { font-size: 0.75rem; color: #666; margin-bottom: 8px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 2.6em; }
        .edit-btn { position: absolute; top: 10px; right: 10px; background: white; border-radius: 50%; width: 25px; height: 25px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 5px rgba(0,0,0,0.2); cursor: pointer; color: #333; }

        /* SIDEBAR */
        .status-btn { padding: 15px; border-radius: 15px; border: none; font-weight: 800; cursor: pointer; width: 100%; margin-bottom: 10px; }
        .btn-open.active { background: var(--header-yellow); color: white; }
        .btn-open { background: #FFF9C4; color: #FBC02D; }
        .btn-closed.active { background: #9E9E9E; color: white; }
        .btn-closed { background: #E0E0E0; color: #757575; }
        
        .snapshot-card { background: white; border-radius: 15px; padding: 1.5rem; border: 3px solid #AB47BC; text-align: center; cursor: pointer; transition: transform 0.2s; }
        .snapshot-card:hover { transform: translateY(-3px); }
        .snapshot-total { font-size: 2.5rem; font-weight: 900; color: var(--primary); }

        /* Sales History Widget */
        .sales-history-widget { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 4px 10px rgba(0,0,0,0.1); margin-top: 1.5rem; }
        .sales-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee; font-size: 0.9rem; }
        .sales-row:last-child { border-bottom: none; }
        .sales-date { color: #666; }
        .sales-amt { font-weight: 700; color: #2E7D32; }

        /* MODALS */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 2rem; border-radius: 15px; width: 90%; max-width: 500px; max-height: 90vh; overflow-y: auto; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 10px; }
        .empty-state { text-align: center; padding: 2rem; color: #999; font-style: italic; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: bold; text-transform: uppercase; color: white; }
        
        /* Avatar & Preview */
        .avatar-img { width: 35px; height: 35px; border-radius: 50%; object-fit: cover; border: 2px solid white; display: none; margin-right: 10px; }
        .profile-preview { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary); display: block; margin: 0 auto 10px; }

        @media (max-width: 900px) { .dashboard-container { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

    <header class="top-header">
        <div class="brand-logo">
            <img src="../pics/headerlogo.png" alt="Bili-Bili Logo" class="header-img">
                Vendor
        </div>
        <div class="header-controls">
            <div class="user-pill" onclick="openProfileModal()">
                <img src="" class="avatar-img" id="headerAvatarImg">
                <i class="fas fa-user-circle" id="headerAvatarIcon" style="margin-right: 5px;"></i> 
                Hi, <?php echo htmlspecialchars($vendor_name); ?>
            </div>
            <div class="user-pill" style="background:rgba(0,0,0,0.2);" onclick="logout()">Logout</div>
        </div>
    </header>

    <div class="dashboard-container">
        <main class="main-panel">
            <section class="order-section">
                <div class="tabs-nav">
                    <button class="tab-btn active" onclick="showTab('new')">New Orders <span id="cnt-new"></span></button>
                    <button class="tab-btn" onclick="showTab('prep')">Preparing <span id="cnt-prep"></span></button>
                    <button class="tab-btn" onclick="showTab('ready')">Ready <span id="cnt-ready"></span></button>
                    <button class="tab-btn" onclick="showTab('delivery')">On Delivery <span id="cnt-del"></span></button>
                    <button class="tab-btn" onclick="showTab('history')" id="historyTabBtn">History</button>
                </div>

                <div id="tab-new" class="tab-content">Loading...</div>
                <div id="tab-prep" class="tab-content" style="display:none;">Loading...</div>
                <div id="tab-ready" class="tab-content" style="display:none;">Loading...</div>
                <div id="tab-delivery" class="tab-content" style="display:none;">Loading...</div>
                <div id="tab-history" class="tab-content" style="display:none;">Loading...</div>
            </section>

            <section class="inventory-card">
                <div class="panel-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                    <div style="font-weight:700; font-size:1.2rem;"><i class="fas fa-boxes"></i> Inventory</div>
                    <button class="user-pill" style="background:#FF9800; border:none;" onclick="openAddModal()">+ Add Product</button>
                </div>
                <div id="productsContainer" class="product-grid"><div class="empty-state">Loading...</div></div>
            </section>
        </main>

        <aside class="sidebar-widgets">
            <div style="background:white; border-radius:15px; padding:1.5rem; text-align:center; box-shadow:0 4px 10px rgba(0,0,0,0.1); border-top:4px solid var(--header-yellow); margin-bottom:1.5rem;">
                <h4 style="color:#333; margin:0;">SHOP RATING</h4>
                <div style="color:#FFC107; font-size:1.5rem; margin:5px 0;">
                    <i class="fas fa-star"></i> <strong><?php echo $shop_rating; ?></strong>
                </div>
                <small style="color:#888;"><?php echo $review_count; ?> Reviews</small>
            </div>

            <div class="status-widget">
                <button id="btnOpen" class="status-btn btn-open <?php echo $is_open ? 'active' : ''; ?>" onclick="setStatus('yes')">OPEN SHOP</button>
                <button id="btnClose" class="status-btn btn-closed <?php echo !$is_open ? 'active' : ''; ?>" onclick="setStatus('no')">CLOSE SHOP</button>
            </div>

            <div class="snapshot-card" onclick="openHistoryTab()" title="Click for Sales History">
                <h4 style="color:#2E7D32; margin-bottom:5px;">TODAY'S SALES</h4>
                <div class="snapshot-total">₱<?php echo number_format($todays_sales, 0); ?></div>
                <div style="border-top:1px solid #eee; margin-top:10px; padding-top:10px; display:flex; justify-content:space-between; font-weight:bold; color:#666;">
                    <span>Orders Processed:</span><span><?php echo $order_count; ?></span>
                </div>
                <div style="font-size:0.75rem; color:#999; margin-top:10px;">Click to view History</div>
                    
                <div class="sales-history-widget">
                    <h4 style="color:#555; margin-bottom:15px; font-size:0.9rem; text-transform:uppercase;">Recent Performance</h4>
                    <?php foreach($daily_sales_data as $date => $amount): ?>
                        <div class="sales-row">
                            <span class="sales-date"><?php echo ($date == $today) ? 'Today' : date('M d', strtotime($date)); ?></span>
                            <span class="sales-amt">₱<?php echo number_format($amount, 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>
    </div>

    <!-- PRODUCT MODAL -->
    <div class="modal" id="productModal">
        <div class="modal-content">
            <h2 style="margin-bottom:15px;">Product Details</h2>
            <form id="productForm" enctype="multipart/form-data">
                <input type="hidden" id="productId" name="product_id">
                <input type="text" id="productName" name="productName" class="form-control" placeholder="Product Name" required>
                
                <select id="category" name="category" class="form-control" required>
                    <option value="">Select Category</option>
                    <option value="Meat & Poultry">Meat & Poultry</option>
                    <option value="Fish & Seafood">Fish & Seafood</option>
                    <option value="Vegetables">Vegetables</option>
                    <option value="Fruits">Fruits</option>
                    <option value="Rice & Grains">Rice & Grains</option>
                    <option value="Eggs & Dairy">Eggs & Dairy</option>
                    <option value="Spices & Condiments">Spices & Condiments</option>
                    <option value="Dried Goods">Dried Goods</option>
                    <option value="Snacks & Kakanin">Snacks & Kakanin</option>
                    <option value="Home Essentials">Home Essentials</option>
                </select>

                <textarea id="description" name="description" class="form-control" rows="2" placeholder="Description"></textarea>
                <input type="number" id="price" name="price" step="0.01" class="form-control" placeholder="Price" required>
                <input type="number" id="stock" name="stock" class="form-control" placeholder="Stock" required>
                <div style="margin-bottom:10px;">
                    <label style="display:block; font-size:0.9rem;">Product Image:</label>
                    <input type="file" name="productImage" id="productImage" class="form-control" accept="image/*">
                    <img id="imagePreview" style="max-width:100px; display:none; margin-top:5px; border-radius:5px;">
                </div>
                <div style="display:flex; gap:10px;">
                    <button type="button" onclick="closeModal('productModal')" class="btn-action" style="background:#eee; color:#333;">Cancel</button>
                    <button type="submit" class="btn-action btn-green">Save</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="profileModal">
    <div class="modal-content">
        <h2 style="margin-bottom:15px;">Edit Profile</h2>
        <form id="profileForm" enctype="multipart/form-data">
            <div style="text-align:center; margin-bottom:15px;">
    <img src="../pics/default-avatar.png" id="modalProfilePreview" class="profile-preview">
    
    <input type="file" name="profile_image" id="profileImageInput" style="display: none;" accept="image/*">
    
    <label for="profileImageInput" style="cursor: pointer; color: green; font-weight: bold; font-size: 0.9rem;">
        <i class="fas fa-camera"></i> Change Picture
    </label>
</div>

            <label style="font-size:0.9rem; font-weight:600; color:#555;">Shop Business Name</label>
            <input type="text" id="profileShopName" name="stall_name" class="form-control" placeholder="Enter Shop Name" required>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <input type="text" id="profileFirstName" name="first_name" class="form-control" placeholder="First Name" required>
                <input type="text" id="profileLastName" name="last_name" class="form-control" placeholder="Last Name" required>
            </div>
            <input type="tel" id="profilePhone" name="phone" class="form-control" placeholder="Phone" required>
            <textarea id="profileAddress" name="address" class="form-control" placeholder="Address" required></textarea>
            
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
        <button type="button" onclick="closeModal('profileModal')" class="btn-action" style="background:#eee; color:#333;">Close</button>
        <button type="submit" class="btn-action btn-green">Save Changes</button>
    </div>
</form>
    </div>
</div>

    <script>
        let allProducts = [];
        document.addEventListener('DOMContentLoaded', function() {
            loadProducts();
            loadOrders();
            initHeaderAvatar(); // Initialize Avatar Logic
            setInterval(loadOrders, 5000); 
            
            // Image Preview Listeners
            document.getElementById('productImage').addEventListener('change', function(e) {
                if(e.target.files[0]) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        document.getElementById('imagePreview').src = e.target.result;
                        document.getElementById('imagePreview').style.display = 'block';
                    }
                    reader.readAsDataURL(e.target.files[0]);
                }
            });

            document.getElementById('profileImageInput').addEventListener('change', function(e) {
                if(e.target.files[0]) {
                    const reader = new FileReader();
                    reader.onload = (e) => document.getElementById('modalProfilePreview').src = e.target.result;
                    reader.readAsDataURL(e.target.files[0]);
                }
            });
        });

        // --- TABS ---
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
            document.getElementById('tab-' + tabName).style.display = 'block';
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            const btn = document.querySelector(`.tab-btn[onclick="showTab('${tabName}')"]`);
            if(btn) btn.classList.add('active');
        }
        function openHistoryTab() { showTab('history'); document.getElementById('historyTabBtn').scrollIntoView({behavior:'smooth'}); }

        // --- ORDERS ---
        async function loadOrders() {
            try {
                const res = await fetch('../php/get_vendor_orders.php');
                const data = await res.json();
                
                if(data.success) {
                    const orders = data.orders;
                    
                    const newOrders = orders.filter(o => o.status === 'pending');
                    const prepOrders = orders.filter(o => o.status === 'processing');
                    const readyOrders = orders.filter(o => ['ready', 'accepted', 'at_vendor'].includes(o.status));
                    const delOrders = orders.filter(o => ['on_delivery', 'picked_up'].includes(o.status) || ['on_delivery', 'picked_up'].includes(o.delivery_status));
                    const histOrders = orders.filter(o => ['completed', 'delivered', 'cancelled', 'rejected'].includes(o.status) || o.delivery_status === 'delivered');

                    if(newOrders.length) document.getElementById('cnt-new').innerText = `(${newOrders.length})`;
                    if(prepOrders.length) document.getElementById('cnt-prep').innerText = `(${prepOrders.length})`;
                    if(readyOrders.length) document.getElementById('cnt-ready').innerText = `(${readyOrders.length})`;
                    if(delOrders.length) document.getElementById('cnt-del').innerText = `(${delOrders.length})`;

                    renderList('tab-new', newOrders, 'new');
                    renderList('tab-prep', prepOrders, 'prep');
                    renderList('tab-ready', readyOrders, 'ready');
                    renderList('tab-delivery', delOrders, 'del');
                    renderList('tab-history', histOrders, 'hist');
                }
            } catch(e) {}
        }

        function renderList(id, list, type) {
            const el = document.getElementById(id);
            if(!list.length) { el.innerHTML = '<div class="empty-state">No orders.</div>'; return; }
            
            el.innerHTML = list.map(o => {
                let btn = '';
                let badge = `<span class="badge" style="background:#888">${o.status}</span>`;
                let total = o.items.reduce((s, i) => s + parseFloat(i.price), 0);

                if(type === 'new') {
                    btn = `<button class="btn-action btn-green" onclick="updOrder(${o.order_id}, 'processing')">Accept Order</button>`;
                    badge = `<span class="badge" style="background:#FF9800">New</span>`;
                } else if(type === 'prep') {
                    btn = `<button class="btn-action btn-blue" onclick="updOrder(${o.order_id}, 'ready')">Mark Ready</button>`;
                    badge = `<span class="badge" style="background:#2196F3">Preparing</span>`;
                } else if(type === 'ready') {
                    btn = `<span style="font-size:0.8rem; color:#2E7D32;"><b>Waiting for Rider</b></span>`;
                    if(o.type === 'pickup') btn = `<button class="btn-action btn-green" onclick="updOrder(${o.order_id}, 'completed')">Complete (Pickup)</button>`;
                    badge = `<span class="badge" style="background:#4CAF50">Ready</span>`;
                } else if(type === 'del') {
                    btn = `<span style="font-size:0.8rem; color:#FF9800;"><b>Rider on the way</b></span>`;
                    badge = `<span class="badge" style="background:#FF9800">On Delivery</span>`;
                } else if(type === 'hist') {
                    let color = o.status === 'cancelled' ? '#F44336' : '#4CAF50';
                    badge = `<span class="badge" style="background:${color}">${o.status.toUpperCase()}</span>`;
                }

                return `
                <div class="order-card">
                    <div class="order-header"><span>Order #${o.order_id} <small>(${o.customer})</small></span> ${badge}</div>
                    <div style="font-size:0.9rem; color:#555; margin-bottom:10px;">${o.items.map(i => `<div>• ${i.qty}x ${i.product}</div>`).join('')}</div>
                    <div class="order-footer">
                        <span style="font-weight:bold;">Total: ₱${total.toFixed(2)}</span> ${btn}
                    </div>
                </div>`;
            }).join('');
        }

        async function updOrder(id, status) {
            if(!confirm('Update status?')) return;
            const fd = new FormData(); fd.append('order_id', id); fd.append('status', status);
            await fetch('../php/update_order_status.php', { method: 'POST', body: fd });
            loadOrders(); location.reload();
        }

        // --- INVENTORY & ACTIONS ---
        async function loadProducts() {
            const res = await fetch('../php/get_vendor_products.php');
            const data = await res.json();
            if(data.success) {
                allProducts = data.products;
                document.getElementById('productsContainer').innerHTML = allProducts.map(p => `
                    <div class="product-item">
                        <div class="edit-btn" onclick="editProduct(${p.product_id})"><i class="fas fa-pen"></i></div>
                        <img src="${p.product_image ? '../'+p.product_image : 'https://placehold.co/150'}" class="product-img">
                        <div class="product-info">
                            <h4>${p.product_name}</h4>
                            <div class="product-desc">${p.description || '--'}</div>
                            <div style="display:flex; justify-content:space-between; margin-top:5px;">
                                <small>Stock: ${p.current_stock}</small>
                                <strong style="color:#2E7D32;">₱${parseFloat(p.price).toFixed(2)}</strong>
                            </div>
                        </div>
                    </div>`).join('');
            }
        }

        async function setStatus(s) {
            document.getElementById('btnOpen').className = s === 'yes' ? 'status-btn btn-open active' : 'status-btn btn-open';
            document.getElementById('btnClose').className = s === 'no' ? 'status-btn btn-closed active' : 'status-btn btn-closed';
            const fd = new FormData(); fd.append('status', s);
            await fetch('../php/update_vendor_status.php', { method: 'POST', body: fd });
        }

        function openAddModal() { 
            document.getElementById('productForm').reset(); 
            document.getElementById('productId').value=''; 
            document.getElementById('imagePreview').style.display = 'none';
            document.getElementById('productModal').classList.add('active'); 
        }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        function logout() { if(confirm('Logout?')) window.location.href='../php/logout.php'; }
        
        function editProduct(id) {
            const p = allProducts.find(x => x.product_id === id);
            if(p) {
                document.getElementById('productId').value = p.product_id;
                document.getElementById('productName').value = p.product_name;
                document.getElementById('category').value = p.category;
                document.getElementById('description').value = p.description;
                document.getElementById('price').value = p.price;
                document.getElementById('stock').value = p.current_stock;
                
                if(p.product_image) {
                    document.getElementById('imagePreview').src = '../' + p.product_image;
                    document.getElementById('imagePreview').style.display = 'block';
                }
                
                document.getElementById('productModal').classList.add('active');
            }
        }

        document.getElementById('productForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const url = document.getElementById('productId').value ? '../php/update_product.php' : '../php/add_product.php';
            try {
                const res = await fetch(url, { method: 'POST', body: new FormData(this) });
                const data = await res.json();
                if(data.success) { alert('Saved!'); closeModal('productModal'); loadProducts(); }
                else { alert('Error: ' + data.message); }
            } catch(e) { alert('Network Error'); }
        });

        // --- UPDATED PROFILE LOGIC (Image Upload) ---
        async function openProfileModal() { 
            document.getElementById('profileModal').classList.add('active');
            const res = await fetch('../php/get_current_user.php');
            const d = await res.json();
            if(d.success) { 
                document.getElementById('profileShopName').value = d.user.stall_name || '';
                document.getElementById('profileFirstName').value = d.user.first_name;
                document.getElementById('profileLastName').value = d.user.last_name;
                document.getElementById('profilePhone').value = d.user.phone;
                document.getElementById('profileAddress').value = d.user.address;
                
                if(d.user.profile_image) {
                    document.getElementById('modalProfilePreview').src = '../' + d.user.profile_image;
                } else {
                    document.getElementById('modalProfilePreview').src = 'https://ui-avatars.com/api/?name=' + d.user.first_name + '+' + d.user.last_name;
                }
            }
        }

        document.getElementById('profileForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            try {
                const res = await fetch('../php/update_profile.php', { method:'POST', body:new FormData(this) }); 
                const d = await res.json();
                if(d.success) {
                    alert('Saved');
                    location.reload();
                } else {
                    alert('Error saving profile');
                }
            } catch(e) { console.error(e); }
        });

        // --- HEADER AVATAR INIT ---
        async function initHeaderAvatar() {
            try {
                const res = await fetch('../php/get_current_user.php');
                const d = await res.json();
                if(d.success && d.user.profile_image) {
                    document.getElementById('headerAvatarImg').src = '../' + d.user.profile_image;
                    document.getElementById('headerAvatarImg').style.display = 'block';
                    document.getElementById('headerAvatarIcon').style.display = 'none';
                }
            } catch(e){}
        }
    </script>
</body>
</html>