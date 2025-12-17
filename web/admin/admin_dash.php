<?php
session_start();
error_reporting(0);
ini_set('display_errors', 0);

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bili-Bili Market Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f0f4e8;
            color: #1f2937;
        }
        
        .header {
            background:#ffce00;
            border-bottom: 1px solid #e5e7eb;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .header h1 { font-size: 1.5rem; font-weight: 700; }
        .logout-btn { background: #ef4444; color: white; padding: 0.5rem 1rem; border: none; border-radius: 0.375rem; cursor: pointer; font-weight: 600; }
        .container { padding: 2rem; max-width: 1400px; margin: 0 auto; }
        
        /* KPI Cards */
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .kpi-card { background: white; border-radius: 0.5rem; padding: 1.5rem; box-shadow: 0 4px 6px rgba(0,0,0,0.05); cursor: pointer; border-left: 4px solid #5a8035; transition: transform 0.2s; }
        .kpi-card:hover { transform: translateY(-5px); }
        .kpi-card h3 { font-size: 1rem; color: #6b7280; margin-bottom: 0.5rem; }
        .kpi-value { font-size: 2.25rem; font-weight: 800; color: #1f2937; }
        .kpi-card.pending { border-left-color: #f59e0b; }
        .kpi-card.customers { border-left-color: #3b82f6; }
        .kpi-card.vendors { border-left-color: #10b981; }
        .kpi-card.riders { border-left-color: #8b5cf6; }

        /* Top Performers */
        .top-performers-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .performer-card { background: white; border-radius: 0.75rem; padding: 1.5rem; box-shadow: 0 4px 8px rgba(0,0,0,0.08); border-top: 4px solid #5a8035; }
        .performer-header { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.25rem; font-weight: 700; font-size: 1.1rem; }
        .performer-content { padding: 1rem; background: #f0f4e8; border-radius: 0.5rem; }
        .performer-name { font-size: 1.25rem; font-weight: 700; color: #1f2937; margin-bottom: 0.5rem; }
        .stat-row { display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 5px; }
        .performer-badge { background: #fbbf24; color: #92400e; padding: 2px 8px; border-radius: 10px; font-size: 0.75rem; margin-left: 5px; }

        /* Tabs & Table */
        .dashboard-tabs { border-bottom: 2px solid #e5e7eb; margin-bottom: 1.5rem; display: flex; gap: 1rem; }
        .tab-button { background: none; border: none; padding: 0.75rem 1.5rem; cursor: pointer; color: #6b7280; font-weight: 600; border-bottom: 3px solid transparent; }
        .tab-button.active { color: #5a8035; border-bottom-color: #5a8035; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .table-container { overflow-x: auto; background: white; border-radius: 0.5rem; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #e5e7eb; font-size: 0.875rem; }
        th { font-weight: 600; color: #4b5563; background: #f3f4f6; }
        tr:hover { background-color: #f9fafb; cursor: pointer; }

        /* Badges */
        .status-badge { display: inline-block; padding: 0.3rem 0.8rem; border-radius: 15px; font-size: 0.85rem; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-approved { background: #d1fae5; color: #065f46; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        
        /* New Status Badges */
        .shop-open { background: #10b981; color: white; }
        .shop-closed { background: #ef4444; color: white; }
        .rider-avail { background: #3b82f6; color: white; }
        .rider-busy { background: #9ca3af; color: white; }

        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 2000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; border-radius: 15px; padding: 2rem; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto; }
        .modal-header { display: flex; justify-content: space-between; margin-bottom: 1.5rem; }
        .close-modal { cursor: pointer; font-size: 1.5rem; }
        .detail-row { display: flex; margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 1rem; }
        .detail-label { font-weight: 600; width: 150px; color: #6b7280; }
        .detail-value { flex: 1; }
        .permit-image { max-width: 100%; height: auto; border-radius: 8px; margin-top: 10px; }
        .modal-actions { display: flex; gap: 1rem; margin-top: 2rem; }
        .modal-btn { flex: 1; padding: 0.8rem; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .btn-approve { background: #10b981; color: white; }
        .btn-reject { background: #ef4444; color: white; }
        .btn-close { background: #e5e7eb; color: #333; }
        
        .nav-links { display:flex; gap: 20px; align-items: center;}
        .nav-link { color: #1f2937; text-decoration: none; font-weight: 600; }
        .nav-link:hover { color: #5a8035; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Bili-Bili Admin Panel</h1>
        <div class="nav-links">
            <a href="admin_analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics</a>
            <button class="logout-btn" onclick="logout()"><i class="fas fa-sign-out-alt"></i> Logout</button>
        </div>
    </div>

    <div class="container">
        <div class="kpi-grid">
            <div class="kpi-card" onclick="showTab('pending')"><h3>Pending Applications</h3><p class="kpi-value" id="kpiPending">0</p></div>
            <div class="kpi-card customers" onclick="showTab('customer')"><h3>Customers</h3><p class="kpi-value" id="kpiCustomers">0</p></div>
            <div class="kpi-card vendors" onclick="showTab('vendor')"><h3>Active Vendors</h3><p class="kpi-value" id="kpiActiveVendors">0</p></div>
            <div class="kpi-card riders" onclick="showTab('rider')"><h3>Active Riders</h3><p class="kpi-value" id="kpiActiveRiders">0</p></div>
        </div>

        <div class="top-performers-grid">
            <div class="performer-card">
                <div class="performer-header"><i class="fas fa-store"></i> Top Store</div>
                <div class="performer-content" id="topStore"><div style="text-align:center;color:#999;">Loading...</div></div>
            </div>
            <div class="performer-card">
                <div class="performer-header"><i class="fas fa-motorcycle"></i> Top Rider</div>
                <div class="performer-content" id="topRider"><div style="text-align:center;color:#999;">Loading...</div></div>
            </div>
        </div>

        <div class="dashboard-tabs">
            <button class="tab-button active" onclick="showTab('pending')">Pending Applications</button>
            <button class="tab-button" onclick="showTab('customer')">Customers</button>
            <button class="tab-button" onclick="showTab('vendor')">Active Vendors</button>
            <button class="tab-button" onclick="showTab('rider')">Active Riders</button>
        </div>

        <div id="pendingContent" class="tab-content active">
            <h2>Pending Applications</h2>
            <div class="table-container"><table id="pendingTable"></table></div>
        </div>

        <div id="customerContent" class="tab-content">
            <h2>All Customers</h2>
            <div class="table-container"><table id="customerTable"></table></div>
        </div>

        <div id="vendorContent" class="tab-content">
            <h2>Active Vendors</h2>
            <div class="table-container"><table id="vendorTable"></table></div>
        </div>

        <div id="riderContent" class="tab-content">
            <h2>Active Riders</h2>
            <div class="table-container"><table id="riderTable"></table></div>
        </div>
    </div>

    <div id="detailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h2 id="modalTitle">Details</h2><span class="close-modal" onclick="closeModal()">×</span></div>
            <div id="modalBody"></div>
            <div id="modalActions" class="modal-actions"></div>
        </div>
    </div>

    <script>
        // Global object to store the fetched user lists so we can access status inside modal easily
        let allUsersData = { activeVendors: [], activeRiders: [] }; 

        document.addEventListener('DOMContentLoaded', function() {
            loadAllData();
            loadTopPerformers();
            setInterval(() => { loadAllData(); loadTopPerformers(); }, 5000); // Auto-refresh every 5s
        });

        async function loadAllData() {
            try {
                // We ask for pending list type, but the PHP script actually returns ALL lists in the JSON object
                const response = await fetch('../php/admin_fetch_users.php?listType=pending');
                const data = await response.json();

                if (data.success) {
                    // Store for modal access later
                    allUsersData.activeVendors = data.activeVendors;
                    allUsersData.activeRiders = data.activeRiders;

                    // Update KPIs
                    document.getElementById('kpiPending').textContent = data.kpis.pendingApplications;
                    document.getElementById('kpiCustomers').textContent = data.kpis.customers;
                    document.getElementById('kpiActiveVendors').textContent = data.kpis.activeVendors;
                    document.getElementById('kpiActiveRiders').textContent = data.kpis.riders;

                    // Render Tables
                    renderPendingTable(data);
                    renderCustomerTable(data.customers);
                    renderVendorTable(data.activeVendors);
                    renderRiderTable(data.activeRiders);
                }
            } catch (error) { console.error('Fetch Error:', error); }
        }

        async function loadTopPerformers() {
            try {
                const response = await fetch('../php/get_top_performers.php');
                const data = await response.json();
                if (data.success) {
                    if (data.topStore) {
                        document.getElementById('topStore').innerHTML = `
                            <div class="performer-name">${data.topStore.name} <span class="performer-badge">#1</span></div>
                            <div class="stat-row"><span>Total Sales:</span> <b>₱${Number(data.topStore.total_sales).toLocaleString()}</b></div>
                            <div class="stat-row"><span>Orders:</span> <b>${data.topStore.total_orders}</b></div>`;
                    }
                    if (data.topRider) {
                        document.getElementById('topRider').innerHTML = `
                            <div class="performer-name">${data.topRider.name} <span class="performer-badge">#1</span></div>
                            <div class="stat-row"><span>Deliveries:</span> <b>${data.topRider.total_deliveries}</b></div>
                            <div class="stat-row"><span>Earnings:</span> <b>₱${Number(data.topRider.total_earnings).toLocaleString()}</b></div>`;
                    }
                }
            } catch (e) {}
        }

        // --- RENDER TABLES ---
        function renderPendingTable(data) {
            const table = document.getElementById('pendingTable');
            const allPending = [...data.pendingVendors, ...data.pendingRiders];
            table.innerHTML = `
                <thead><tr><th>Type</th><th>Name</th><th>Email</th><th>Status</th></tr></thead>
                <tbody>${allPending.length ? allPending.map(u => `
                    <tr onclick="viewDetails('${u.type}', ${u.id})">
                        <td>${u.type.toUpperCase()}</td><td>${u.name}</td><td>${u.email}</td>
                        <td><span class="status-badge status-pending">Pending</span></td>
                    </tr>`).join('') : '<tr><td colspan="4" style="text-align:center">No pending apps</td></tr>'}
                </tbody>`;
        }

        function renderCustomerTable(customers) {
            document.getElementById('customerTable').innerHTML = `
                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th></tr></thead>
                <tbody>${customers.length ? customers.map(c => `
                    <tr onclick="viewCustomerDetails('${c.name}', '${c.email}', '${c.phone}', '${c.address}')">
                        <td>${c.id}</td><td>${c.name}</td><td>${c.email}</td><td>${c.phone}</td>
                    </tr>`).join('') : '<tr><td colspan="4" style="text-align:center">No customers</td></tr>'}
                </tbody>`;
        }

        function renderVendorTable(vendors) {
            document.getElementById('vendorTable').innerHTML = `
                <thead><tr><th>ID</th><th>Store Name</th><th>Email</th><th>Account Status</th><th>Shop Status</th></tr></thead>
                <tbody>${vendors.length ? vendors.map(v => `
                    <tr onclick="viewDetails('vendor', ${v.id})">
                        <td>${v.id}</td><td>${v.name}</td><td>${v.email}</td>
                        <td><span class="status-badge ${v.status==='approved'?'status-approved':'status-pending'}">${v.status.toUpperCase()}</span></td>
                        <td><span class="status-badge ${v.is_open==='yes'?'shop-open':'shop-closed'}">${v.is_open==='yes'?'OPEN':'CLOSED'}</span></td>
                    </tr>`).join('') : '<tr><td colspan="5" style="text-align:center">No vendors</td></tr>'}
                </tbody>`;
        }

        function renderRiderTable(riders) {
            document.getElementById('riderTable').innerHTML = `
                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Account Status</th><th>Availability</th></tr></thead>
                <tbody>${riders.length ? riders.map(r => `
                    <tr onclick="viewDetails('rider', ${r.id})">
                        <td>${r.id}</td><td>${r.name}</td><td>${r.email}</td>
                        <td><span class="status-badge ${r.status==='approved'?'status-approved':'status-pending'}">${r.status.toUpperCase()}</span></td>
                        <td><span class="status-badge ${r.availability==='yes'?'rider-avail':'rider-busy'}">${r.availability==='yes'?'AVAILABLE':'OFFLINE'}</span></td>
                    </tr>`).join('') : '<tr><td colspan="5" style="text-align:center">No riders</td></tr>'}
                </tbody>`;
        }

        // --- DETAILS & ACTIONS ---
        function showTab(tab) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-button').forEach(el => el.classList.remove('active'));
            document.getElementById(tab + 'Content').classList.add('active');
            event.target.classList.add('active');
        }

        async function viewDetails(type, id) {
            try {
                // Fetch the single user details (permits, full address, etc.)
                const response = await fetch(`../php/get_user_details.php?type=${type}&id=${id}`);
                const data = await response.json();
                if (!data.success) return alert('Error loading details');
                
                const u = data.user;
                
                // Logic to inject the Live Status Row
                let extraStatusRow = '';
                
                if (type === 'vendor') {
                    // Try to find the status in our globally fetched list (most up to date)
                    // If not found in global list, fallback to what get_user_details returned (if it returns it)
                    const globalVendor = allUsersData.activeVendors.find(v => v.id == id);
                    const isOpen = globalVendor ? (globalVendor.is_open === 'yes') : (u.is_open === 'yes');
                    
                    extraStatusRow = `
                        <div class="detail-row">
                            <div class="detail-label">Current Shop Status:</div>
                            <div class="detail-value">
                                <span class="status-badge ${isOpen ? 'shop-open' : 'shop-closed'}">
                                    ${isOpen ? 'OPEN FOR ORDERS' : 'CLOSED'}
                                </span>
                            </div>
                        </div>`;
                } 
                else if (type === 'rider') {
                     const globalRider = allUsersData.activeRiders.find(r => r.id == id);
                     const isAvail = globalRider ? (globalRider.availability === 'yes') : (u.availability_status === 'yes');
                     
                     extraStatusRow = `
                        <div class="detail-row">
                            <div class="detail-label">Current Availability:</div>
                            <div class="detail-value">
                                <span class="status-badge ${isAvail ? 'rider-avail' : 'rider-busy'}">
                                    ${isAvail ? 'ACCEPTING DELIVERIES' : 'OFFLINE'}
                                </span>
                            </div>
                        </div>`;
                }

                let html = `
                    <div class="detail-row"><div class="detail-label">Type:</div><div class="detail-value">${type.toUpperCase()}</div></div>
                    <div class="detail-row"><div class="detail-label">Name:</div><div class="detail-value">${u.name || u.stall_name}</div></div>
                    <div class="detail-row"><div class="detail-label">Email:</div><div class="detail-value">${u.email}</div></div>
                    <div class="detail-row"><div class="detail-label">Phone:</div><div class="detail-value">${u.phone}</div></div>
                    <div class="detail-row"><div class="detail-label">Address:</div><div class="detail-value">${u.address}</div></div>
                    ${extraStatusRow}
                    <div class="detail-row"><div class="detail-label">Account Status:</div>
                        <div class="detail-value">
                            <select id="statusSelect" onchange="updateStatus(${id}, '${type}', this.value)" style="padding:5px;">
                                <option value="pending" ${u.status==='pending'?'selected':''}>Pending</option>
                                <option value="approved" ${u.status==='approved'?'selected':''}>Approved</option>
                                <option value="rejected" ${u.status==='rejected'?'selected':''}>Rejected</option>
                            </select>
                        </div>
                    </div>`;

                if(type === 'vendor' && u.permit_filepath) {
                    html += `<div class="detail-row"><div class="detail-label">Permit:</div><div class="detail-value"><img src="../${u.permit_filepath}" class="permit-image"></div></div>`;
                }
                if(type === 'rider' && u.license_filepath) {
                    html += `<div class="detail-row"><div class="detail-label">License:</div><div class="detail-value"><img src="../${u.license_filepath}" class="permit-image"></div></div>`;
                }

                document.getElementById('modalBody').innerHTML = html;
                document.getElementById('modalTitle').textContent = type.toUpperCase() + ' Details';
                document.getElementById('modalActions').innerHTML = u.status === 'pending' ? 
                    `<button class="modal-btn btn-approve" onclick="handleAction(${id}, '${type}', 'approve')">Approve</button>
                     <button class="modal-btn btn-reject" onclick="handleAction(${id}, '${type}', 'reject')">Reject</button>
                     <button class="modal-btn btn-close" onclick="closeModal()">Close</button>` 
                    : `<button class="modal-btn btn-close" onclick="closeModal()">Close</button>`;
                
                document.getElementById('detailModal').classList.add('active');

            } catch(e) { console.error(e); }
        }

        function viewCustomerDetails(name, email, phone, addr) {
            document.getElementById('modalBody').innerHTML = `
                <div class="detail-row"><div class="detail-label">Name:</div><div class="detail-value">${name}</div></div>
                <div class="detail-row"><div class="detail-label">Email:</div><div class="detail-value">${email}</div></div>
                <div class="detail-row"><div class="detail-label">Phone:</div><div class="detail-value">${phone}</div></div>
                <div class="detail-row"><div class="detail-label">Address:</div><div class="detail-value">${addr}</div></div>`;
            document.getElementById('modalTitle').textContent = 'Customer Details';
            document.getElementById('modalActions').innerHTML = `<button class="modal-btn btn-close" onclick="closeModal()">Close</button>`;
            document.getElementById('detailModal').classList.add('active');
        }

        function closeModal() { document.getElementById('detailModal').classList.remove('active'); }
        function logout() { if(confirm('Logout?')) window.location.href = '../php/logout.php'; }

        // --- API CALLS ---
        async function handleAction(id, type, action) {
            if(!confirm(`Confirm ${action}?`)) return;
            await fetch('../php/approve_application.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`id=${id}&type=${type}&action=${action}` });
            closeModal(); loadAllData();
        }

        async function updateStatus(id, type, status) {
            if(!confirm('Change account status?')) return;
            await fetch('../php/update_user_status.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`id=${id}&type=${type}&status=${status}` });
            loadAllData();
        }
    </script>
</body>
</html>