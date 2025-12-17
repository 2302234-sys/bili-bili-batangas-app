<?php
// r_dash.php - FINAL RESPONSIVE FIX
session_set_cookie_params(0, '/');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'rider') {
    header('Location: ../registration.html');
    exit;
}

require_once '../php/db_connect.php';

$rider_id = $_SESSION['user_id'];

// 1. Fetch Rider Details
$sql = "SELECT * FROM rider WHERE rider_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $rider_id);
$stmt->execute();
$result = $stmt->get_result();
$rider = $result->fetch_assoc();
$stmt->close();

$rider_name = $rider['name'];
$rider_status = $rider['status'];
$is_online = $rider['availability_status'] === 'yes';

// 2. Fetch Earnings
$earnings_sql = "SELECT COALESCE(SUM(delivery_fee), 0) as total FROM delivery WHERE rider_id = ? AND delivery_status = 'delivered'";
$estmt = $conn->prepare($earnings_sql);
$estmt->bind_param('i', $rider_id);
$estmt->execute();
$total_earnings = $estmt->get_result()->fetch_assoc()['total']; 

// 3. Fetch Today's Deliveries
$today_sql = "SELECT COUNT(*) as count FROM delivery WHERE rider_id = ? AND delivery_status = 'delivered' AND DATE(delivery_time) = CURDATE()";
$tstmt = $conn->prepare($today_sql);
$tstmt->bind_param('i', $rider_id);
$tstmt->execute();
$today_deliveries = $tstmt->get_result()->fetch_assoc()['count'];

// 4. Calculate Real Rating
$rating_sql = "
    SELECT 
        COUNT(*) as review_count, 
        COALESCE(AVG(orv.rider_rating), 0) as avg_rating 
    FROM delivery d 
    JOIN order_reviews orv ON d.order_id = orv.order_id 
    WHERE d.rider_id = ?
";
$rstmt = $conn->prepare($rating_sql);
$rstmt->bind_param('i', $rider_id);
$rstmt->execute();
$rating_data = $rstmt->get_result()->fetch_assoc();
$real_rating = $rating_data['avg_rating'];
$review_count = $rating_data['review_count'];

$rating_display = ($review_count > 0) ? number_format($real_rating, 1) . ' ⭐' : '<span style="font-size:1.5rem; color:#888;">New</span>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Rider Dashboard - Bili-Bili</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { 
            --primary: #76944C; 
            --header-yellow: #FFC107; 
            --accent: #FFD21F; 
            --dark: #385E1E; 
            --online: #10b981; 
            --offline: #ef4444; 
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Inter', Arial, sans-serif; 
            background-image: url('../pics/bg.png');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-repeat: no-repeat;
            padding-bottom: 80px; /* Space for scrolling */
        }

        /* HEADER */
        .header { 
            background: var(--header-yellow); 
            color: white; 
            padding: 0.8rem 2rem; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .logo { 
            font-size: 1.3rem; 
            font-weight: 800; 
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
        }

        .logo-img { height: 40px; width: auto; object-fit: contain; }

        .header-buttons { display: flex; gap: 10px; align-items: center; }

        .user-info { 
            display: flex; align-items: center; gap: 8px; cursor: pointer; 
            padding: 6px 12px; border-radius: 30px; 
            background: rgba(255,255,255,0.2); 
            font-weight: 600; color: white; font-size: 0.9rem;
        }
        
        .logout-btn { 
            background: rgba(255,255,255,0.2); color: white; border: 2px solid white;
            padding: 6px 15px; border-radius: 25px; cursor: pointer; font-weight: bold; font-size: 0.9rem;
        }

        .container { max-width: 1200px; margin: 2rem auto; padding: 0 1.5rem; }

        /* STATUS CARD */
        .status-card { 
            background: white; border-radius: 15px; padding: 1.5rem; 
            margin-bottom: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            display: flex; justify-content: space-between; align-items: center; 
        }
        .status-badge { padding: 0.5rem 1rem; border-radius: 25px; font-weight: 700; display: inline-block; }
        .status-badge.online { background: var(--online); color: white; }
        .status-badge.offline { background: var(--offline); color: white; }
        
        .toggle-switch { position: relative; width: 70px; height: 36px; background: var(--offline); border-radius: 25px; cursor: pointer; transition: background 0.3s; }
        .toggle-switch.active { background: var(--online); }
        .toggle-slider { position: absolute; top: 3px; left: 3px; width: 30px; height: 30px; background: white; border-radius: 50%; transition: left 0.3s; }
        .toggle-switch.active .toggle-slider { left: 37px; }
        
        /* STATS GRID */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
        .stat-card { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        .stat-card h3 { color: #666; font-size: 0.85rem; margin-bottom: 0.5rem; text-transform: uppercase; }
        .stat-value { font-size: 1.8rem; font-weight: 800; color: var(--primary); }
        
        /* DELIVERIES */
        .deliveries-section { background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        
        .tabs { display: flex; gap: 10px; margin-bottom: 1.5rem; overflow-x: auto; padding-bottom: 5px; }
        .tab-btn { padding: 10px 20px; border: none; background: #f0f0f0; border-radius: 20px; cursor: pointer; font-weight: bold; color: #666; white-space: nowrap; flex: 1; }
        .tab-btn.active { background: var(--primary); color: white; }
        
        /* CARDS */
        .delivery-card { border: 1px solid #eee; border-radius: 12px; padding: 1.2rem; margin-bottom: 1rem; background: #fafafa; }
        .delivery-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .delivery-id { font-weight: 800; color: var(--primary); font-size: 1rem; }
        
        .action-btn-large { width: 100%; padding: 12px; border-radius: 8px; border: none; font-weight: 800; cursor: pointer; font-size: 1rem; margin-top: 10px; }
        .btn-green { background: #10b981; color: white; }
        .btn-yellow { background: #FFD21F; color: #333; }
        .btn-blue { background: #3b82f6; color: white; }
        .empty-state { text-align: center; padding: 2rem; color: #999; }

        /* MODAL */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 2000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; border-radius: 15px; padding: 1.5rem; width: 90%; max-width: 400px; max-height: 90vh; overflow-y: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .close-modal { cursor: pointer; font-size: 1.5rem; color: #999; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-size: 16px; /* Prevents zoom on mobile */ }
        .btn-save { width: 100%; padding: 12px; background: var(--primary); color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 1rem; }

        .profile-upload-container { text-align: center; margin-bottom: 15px; }
        .profile-preview { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary); }

        /* --- MOBILE RESPONSIVENESS --- */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                padding: 1rem;
                text-align: center;
            }

            .logo { 
                width: 100%; 
                justify-content: center; 
                margin-bottom: 5px;
            }

            .header-buttons {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
                gap: 10px;
            }

            .user-info span {
                /* Hide name on very small screens if needed, or keep it */
                font-size: 0.85rem;
            }

            .container {
                padding: 1rem;
                margin-top: 1rem;
            }

            .status-card {
                flex-direction: column;
                gap: 15px;
                text-align: center;
                padding: 1.2rem;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr; /* 2 columns on mobile */
                gap: 10px;
            }
            /* Make the Rating card full width on mobile */
            .stats-grid .stat-card:last-child {
                grid-column: span 2;
            }

            .stat-value { font-size: 1.5rem; }

            .deliveries-section {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <img src="../pics/headerlogo.png" alt="Logo" class="logo-img">
            Rider
        </div>
        <div class="header-buttons">
            <div class="user-info" onclick="document.getElementById('helpModal').classList.add('active')">
                <i class="fas fa-question-circle"></i> Help
            </div>
            <div class="user-info" onclick="openProfileModal()">
                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($rider_name); ?>
            </div>
            <button class="logout-btn" onclick="logout()">
                <i class="fas fa-sign-out-alt"></i>
            </button>
        </div>
    </header>

    <div class="container">
        <?php if ($rider_status === 'pending' || $rider_status === 'rejected'): ?>
            <div class="pending-approval"><h3>Account <?php echo ucfirst($rider_status); ?></h3><p>Please contact admin support regarding your application status.</p></div>
        <?php else: ?>
            <div class="status-card">
                <div>
                    <h2 style="font-size:1.1rem; margin-bottom:5px;">Availability</h2>
                    <span class="status-badge <?php echo $is_online ? 'online' : 'offline'; ?>" id="statusBadge"><?php echo $is_online ? '● Online' : '● Offline'; ?></span>
                </div>
                <div class="status-toggle"><div class="toggle-switch <?php echo $is_online ? 'active' : ''; ?>" id="statusToggle" onclick="toggleStatus()"><div class="toggle-slider"></div></div></div>
            </div>

            <div class="stats-grid">
                <div class="stat-card"><h3>Deliveries (Today)</h3><div class="stat-value"><?php echo $today_deliveries; ?></div></div>
                <div class="stat-card"><h3>Earnings</h3><div class="stat-value">₱<?php echo number_format($total_earnings, 0); ?></div></div>
                <div class="stat-card"><h3>My Rating</h3><div class="stat-value"><?php echo $rating_display; ?></div></div>
            </div>

            <div class="deliveries-section">
                <div class="tabs">
                    <button onclick="switchTab('active')" id="btnActive" class="tab-btn active">Active Orders</button>
                    <button onclick="switchTab('history')" id="btnHistory" class="tab-btn">History</button>
                </div>
                <div style="text-align:right; margin-bottom:10px;">
                    <button onclick="loadDeliveries()" style="background:none; border:none; color:#666; font-size:0.9rem; cursor:pointer;"><i class="fas fa-sync-alt"></i> Refresh</button>
                </div>

                <div id="activeContainer"><div class="delivery-list" id="deliveriesList">Loading...</div></div>
                <div id="historyContainer" style="display: none;"><div class="delivery-list" id="historyList">Loading...</div></div>
            </div>
        <?php endif; ?>
    </div>

    <div class="modal" id="profileModal">
        <div class="modal-content">
            <div class="modal-header"><h2>Edit Profile</h2><span class="close-modal" onclick="document.getElementById('profileModal').classList.remove('active')">×</span></div>
            <form id="profileForm" enctype="multipart/form-data">
                <div class="profile-upload-container">
                    <img src="../pics/default-avatar.png" id="modalProfilePreview" class="profile-preview">
                    <input type="file" name="profile_image" id="profileImageInput" style="margin-top:10px; font-size:0.8rem;">
                </div>
                <div class="form-group"><label>Full Name</label><input type="text" id="profileName" name="full_name" required></div>
                <div class="form-group"><label>Email</label><input type="email" id="profileEmail" readonly style="background:#eee;"></div>
                <div class="form-group"><label>Phone</label><input type="tel" id="profilePhone" name="phone" required></div>
                <div class="form-group"><label>Address</label><textarea id="profileAddress" name="address" required></textarea></div>
                <div class="form-group" style="border-top:1px solid #eee; padding-top:1rem;"><label>New Password</label><input type="password" id="profileNewPassword" name="new_password"></div>
                <button type="submit" class="btn-save">Save Changes</button>
            </form>
        </div>
    </div>

    <div class="modal" id="helpModal">
        <div class="modal-content">
            <div class="modal-header"><h2>Help</h2><span class="close-modal" onclick="document.getElementById('helpModal').classList.remove('active')">×</span></div>
            <div class="faq-item"><div class="faq-question" onclick="this.parentElement.classList.toggle('active')">How to accept? <i class="fas fa-chevron-down"></i></div><div class="faq-answer">Go Online > Click 'Active' > Tap 'Accept Order'.</div></div>
            <div class="faq-item"><div class="faq-question" onclick="this.parentElement.classList.toggle('active')">Issues? <i class="fas fa-chevron-down"></i></div><div class="faq-answer">Call support immediately.</div></div>
            <div style="background:#E8F5E9; padding:15px; border-radius:10px; margin-top:20px; text-align:center;"><h3>Hotline</h3><p>0912-345-6789</p></div>
        </div>
    </div>

    <script>
        let isOnline = <?php echo $is_online ? 'true' : 'false'; ?>;
        document.addEventListener('DOMContentLoaded', loadDeliveries);

        // --- PROFILE ---
        async function openProfileModal() { 
            document.getElementById('profileModal').classList.add('active'); 
            try { 
                const res = await fetch('../php/get_current_user.php'); 
                const d=await res.json(); 
                if(d.success) { 
                    document.getElementById('profileName').value=d.user.name; 
                    document.getElementById('profileEmail').value=d.user.email; 
                    document.getElementById('profilePhone').value=d.user.phone; 
                    document.getElementById('profileAddress').value=d.user.address; 
                    if(d.user.profile_image) document.getElementById('modalProfilePreview').src = '../' + d.user.profile_image;
                } 
            } catch(e){} 
        }
        document.getElementById('profileForm').addEventListener('submit', async function(e) { 
            e.preventDefault(); 
            try { 
                const res = await fetch('../php/update_profile.php', { method:'POST', body:new FormData(this) }); 
                const d=await res.json(); 
                if(d.success) { alert('Saved!'); location.reload(); } else alert(d.message); 
            } catch(e){} 
        });

        // Image Preview
        document.getElementById('profileImageInput').addEventListener('change', function(e) {
            if(e.target.files[0]) {
                const reader = new FileReader();
                reader.onload = (e) => document.getElementById('modalProfilePreview').src = e.target.result;
                reader.readAsDataURL(e.target.files[0]);
            }
        });

        // --- STATUS TOGGLE ---
        async function toggleStatus() { const s = isOnline ? 'no' : 'yes'; await fetch('../php/update_rider_status.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`status=${s}` }); isOnline=!isOnline; updateUI(); }
        function updateUI() { document.getElementById('statusToggle').className=`toggle-switch ${isOnline?'active':''}`; document.getElementById('statusBadge').className=`status-badge ${isOnline?'online':'offline'}`; document.getElementById('statusBadge').innerText=isOnline?'● Online':'● Offline'; }
        
        function logout() { if(confirm('Logout?')) window.location.href='../php/logout.php'; }

        // --- TABS LOGIC ---
        function switchTab(tab) {
            document.getElementById('btnActive').className = tab==='active' ? 'tab-btn active' : 'tab-btn';
            document.getElementById('btnHistory').className = tab==='history' ? 'tab-btn active' : 'tab-btn';
            
            if (tab === 'active') {
                document.getElementById('activeContainer').style.display = 'block';
                document.getElementById('historyContainer').style.display = 'none';
                loadDeliveries();
            } else {
                document.getElementById('activeContainer').style.display = 'none';
                document.getElementById('historyContainer').style.display = 'block';
                loadHistory(); 
            }
        }

        // --- ACTIVE ORDERS ---
        async function loadDeliveries() { 
            const container = document.getElementById('deliveriesList');
            try { 
                const res = await fetch('../php/get_available_deliveries.php'); 
                const data = await res.json(); 
                
                if(!data.success || data.deliveries.length === 0) {
                    container.innerHTML = '<div class="empty-state">No deliveries available</div>';
                    return;
                }

                container.innerHTML = data.deliveries.map(d => {
                    let btn = '';
                    let progress = '';

                    if(d.is_mine) {
                        const s = d.status;
                        const s1 = (s === 'accepted' || s === 'at_vendor' || s === 'picked_up') ? 'active' : '';
                        const s2 = (s === 'at_vendor' || s === 'picked_up') ? 'active' : '';
                        const s3 = (s === 'picked_up') ? 'active' : '';

                        progress = `<div class="step-progress"><div class="step-dot ${s1}"><i class="fas fa-motorcycle"></i></div><div class="step-dot ${s2}"><i class="fas fa-box"></i></div><div class="step-dot ${s3}"><i class="fas fa-home"></i></div></div>`;

                        if(s === 'accepted') btn = `<button class="action-btn-large btn-yellow" onclick="updateStep(${d.order_id}, 'arrive_vendor')">I've Arrived at Shop</button>`;
                        else if(s === 'at_vendor') btn = `<button class="action-btn-large btn-blue" onclick="updateStep(${d.order_id}, 'confirm_pickup')">Confirm Pickup</button>`;
                        else if(s === 'picked_up') btn = `<button class="action-btn-large btn-green" onclick="updateStep(${d.order_id}, 'complete')">Mark Delivered</button>`;
                    } else {
                        btn = `<button class="action-btn-large btn-green" onclick="updateStep(${d.order_id}, 'accept')">Accept Order</button>`;
                    }

                    return `
                        <div class="delivery-card" style="${d.is_mine?'border-color:var(--primary); background:#f0fdf4;':''}">
                            <div class="delivery-header"><span class="delivery-id">Order #${d.order_id}</span><span>${d.status.toUpperCase()}</span></div>
                            ${progress}
                            <p><strong>Customer:</strong> ${d.customer}</p>
                            <p><strong>Location:</strong> ${d.address}</p>
                            <div style="display:flex; justify-content:space-between; margin-top:5px; font-weight:bold;">
                                <span>Fee: ₱50.00</span>
                                <span>Total: ₱${parseFloat(d.amount).toFixed(2)}</span>
                            </div>
                            ${btn}
                        </div>
                    `;
                }).join('');
            } catch(e){ console.error(e); } 
        }

        async function updateStep(id, action) {
            if(!confirm('Proceed with this action?')) return;
            const fd = new FormData(); fd.append('order_id', id); fd.append('action', action);
            await fetch('../php/rider_action.php', { method:'POST', body:fd });
            loadDeliveries();
        }

        // --- HISTORY LOGIC ---
        async function loadHistory() {
            const container = document.getElementById('historyList');
            container.innerHTML = '<div class="empty-state">Loading history...</div>';
            try {
                const res = await fetch('../php/get_rider_history.php');
                const data = await res.json();
                
                if(!data.success || data.history.length === 0) {
                    container.innerHTML = '<div class="empty-state">No history found</div>';
                    return;
                }

                container.innerHTML = data.history.map(h => `
                    <div class="delivery-card" style="opacity:0.8; border-left:4px solid #10b981;">
                        <div class="delivery-header">
                            <span class="delivery-id">Order #${h.id}</span>
                            <span style="color:#10b981; font-weight:bold;">DELIVERED</span>
                        </div>
                        <p><i class="far fa-clock"></i> ${h.date}</p>
                        <p><i class="fas fa-map-marker-alt"></i> ${h.address}</p>
                        <p style="margin-top:5px; font-weight:bold;"><i class="fas fa-money-bill"></i> Earned: ₱${parseFloat(h.fee).toFixed(2)}</p>
                    </div>
                `).join('');
            } catch(e) { 
                container.innerHTML = '<div class="empty-state">Error loading history</div>'; 
            }
        }
    </script>
</body>
</html>