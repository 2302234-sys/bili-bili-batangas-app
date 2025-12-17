<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Bili-Bili Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Inter', sans-serif;
            background: #f9fafb;
        }
        
        .header {
            background: white;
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
        
        .nav {
            display: flex;
            gap: 2rem;
        }
        
        .nav a {
            color: #1f2937;
            text-decoration: none;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: background 0.3s;
        }
        
        .nav a:hover, .nav a.active {
            background: #76944C;
            color: white;
        }
        
        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .page-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 4px solid #76944C;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            color: #1f2937;
        }
        
        .stat-change {
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }
        
        .stat-change.positive {
            color: #10b981;
        }
        
        .stat-change.negative {
            color: #ef4444;
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .chart-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .chart-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .table-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        th {
            font-weight: 600;
            color: #4b5563;
            background: #f9fafb;
        }
        
        tr:hover {
            background: #f9fafb;
        }
        
        .trend-bar {
            display: flex;
            gap: 0.5rem;
            align-items: flex-end;
            height: 200px;
        }
        
        .trend-bar-item {
            flex: 1;
            background: #76944C;
            border-radius: 4px 4px 0 0;
            min-height: 20px;
            position: relative;
            transition: background 0.3s;
        }
        
        .trend-bar-item:hover {
            background: #385E1E;
        }
        
        .trend-label {
            text-align: center;
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 0.5rem;
        }
        
        .loading {
            text-align: center;
            padding: 3rem;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <header class="header">
        <h1 style="font-size: 1.5rem; font-weight: 700;">Bili-Bili Admin</h1>
        <nav class="nav">
            <a href="admin_dash.php"><i class="fas fa-users"></i> Users</a>
            <a href="admin_analytics.php" class="active"><i class="fas fa-chart-line"></i> Analytics</a>
            <a href="../php/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </nav>
    </header>

    <div class="container">
        <h1 class="page-title"><i class="fas fa-chart-bar"></i> Analytics Dashboard</h1>

        <!-- Key Metrics -->
        <div class="stats-grid" id="metricsGrid">
            <div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading metrics...</div>
        </div>

        <!-- Charts -->
        <div class="charts-grid">
            <div class="chart-card">
                <h3 class="chart-title">Revenue Trend (Last 7 Days)</h3>
                <div id="revenueTrend"></div>
            </div>

            <div class="chart-card">
                <h3 class="chart-title">Orders by Status</h3>
                <div id="ordersByStatus"></div>
            </div>
        </div>

        <!-- Top Products -->
        <div class="table-card">
            <h3 class="chart-title">Top Selling Products</h3>
            <table id="topProductsTable">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Vendor</th>
                        <th>Units Sold</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td colspan="4" class="loading">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            loadAnalytics();
        });

        async function loadAnalytics() {
            try {
                const response = await fetch('../php/get_analytics.php');
                const data = await response.json();

                if (data.success) {
                    displayMetrics(data.metrics);
                    displayRevenueTrend(data.revenueTrend);
                    displayOrdersByStatus(data.ordersByStatus);
                    displayTopProducts(data.topProducts);
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }

        function displayMetrics(metrics) {
            const container = document.getElementById('metricsGrid');
            
            container.innerHTML = `
                <div class="stat-card">
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-value">₱${Number(metrics.totalRevenue || 0).toLocaleString()}</div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> +12% from last month
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Total Orders</div>
                    <div class="stat-value">${metrics.totalOrders || 0}</div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> +8% from last week
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Active Vendors</div>
                    <div class="stat-value">${metrics.activeVendors || 0}</div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Active Customers</div>
                    <div class="stat-value">${metrics.activeCustomers || 0}</div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Average Order Value</div>
                    <div class="stat-value">₱${Number(metrics.avgOrderValue || 0).toFixed(2)}</div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Products Listed</div>
                    <div class="stat-value">${metrics.totalProducts || 0}</div>
                </div>
            `;
        }

        function displayRevenueTrend(trend) {
            const container = document.getElementById('revenueTrend');
            
            if (!trend || trend.length === 0) {
                container.innerHTML = '<p style="text-align: center; color: #9ca3af;">No data available</p>';
                return;
            }

            const maxValue = Math.max(...trend.map(t => t.revenue));
            
            container.innerHTML = `
                <div class="trend-bar">
                    ${trend.map(day => `
                        <div style="display: flex; flex-direction: column; align-items: center; flex: 1;">
                            <div class="trend-bar-item" style="height: ${(day.revenue / maxValue) * 100}%;" title="₱${day.revenue}"></div>
                            <div class="trend-label">${new Date(day.date).toLocaleDateString('en-US', {month: 'short', day: 'numeric'})}</div>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        function displayOrdersByStatus(orders) {
            const container = document.getElementById('ordersByStatus');
            
            if (!orders || orders.length === 0) {
                container.innerHTML = '<p style="text-align: center; color: #9ca3af;">No orders yet</p>';
                return;
            }

            const colors = {
                'pending': '#f59e0b',
                'processing': '#3b82f6',
                'ready': '#10b981',
                'delivered': '#10b981',
                'cancelled': '#ef4444'
            };

            const total = orders.reduce((sum, o) => sum + o.count, 0);

            container.innerHTML = `
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    ${orders.map(order => `
                        <div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span style="font-weight: 600; text-transform: capitalize;">${order.status}</span>
                                <span style="font-weight: 700;">${order.count}</span>
                            </div>
                            <div style="background: #f3f4f6; height: 10px; border-radius: 5px; overflow: hidden;">
                                <div style="background: ${colors[order.status] || '#76944C'}; height: 100%; width: ${(order.count / total * 100).toFixed(1)}%;"></div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        function displayTopProducts(products) {
            const tbody = document.querySelector('#topProductsTable tbody');
            
            if (!products || products.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align: center; color: #9ca3af;">No products sold yet</td></tr>';
                return;
            }

            tbody.innerHTML = products.map(product => `
                <tr>
                    <td><strong>${product.product_name}</strong></td>
                    <td>${product.vendor_name}</td>
                    <td>${product.units_sold}</td>
                    <td style="font-weight: 700; color: #76944C;">₱${Number(product.revenue).toFixed(2)}</td>
                </tr>
            `).join('');
        }
    </script>
</body>
</html>