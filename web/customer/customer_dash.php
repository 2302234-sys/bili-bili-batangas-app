<?php
// customer_dash.php - FINAL FIXED VERSION: Stock Limits, Profile Pic, & Categories
session_set_cookie_params(0, '/');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    header('Location: ../registration.html');
    exit;
}

$customer_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Bili-Bili Batangas - Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
    :root {
        --primary-yellow: #FFC107; 
        --primary-green: #43A047;  
        --dark-green: #1B5E20;     
        --white: #ffffff;
        --text-dark: #333333;
        --text-light: #ffffff;
        --gray-bg: #f5f5f5;
        --danger: #d32f2f;
        --gcash-blue: #007dfe; 
    }
    
    * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
    
    body {
        font-family: 'Poppins', sans-serif;
        background-color: var(--primary-green);
        color: var(--text-dark);
        padding-bottom: 50px;
        overflow-x: hidden;
    }

    /* --- HEADER --- */
    .top-header { 
        background-color: var(--primary-yellow); 
        padding: 0.8rem 2rem; 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        position: sticky; 
        top: 0; 
        z-index: 1000; 
        box-shadow: 0 2px 5px rgba(0,0,0,0.1); 
    }
    .logo { display: flex; align-items: center; text-decoration: none; }
    .logo-img { height: 50px; width: auto; object-fit: contain; display: block; }
    .search-container { flex: 1; max-width: 600px; margin: 0 2rem; position: relative; }
    .search-bar { width: 100%; padding: 0.8rem 1.5rem; border-radius: 50px; border: none; outline: none; font-family: 'Poppins', sans-serif; font-size: 0.95rem; box-shadow: inset 0 2px 5px rgba(0,0,0,0.05); }
    .search-icon-btn { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--text-dark); cursor: pointer; font-size: 1.1rem; }
    
    /* Menu Container */
    .header-actions { display: flex; align-items: center; gap: 1.5rem; color: var(--white); font-weight: 600; }
    .action-item { cursor: pointer; display: flex; align-items: center; gap: 8px; transition: opacity 0.2s; color: var(--white); text-shadow: 0 1px 2px rgba(0,0,0,0.1); }
    
    /* Hamburger Icon (Hidden on Desktop) */
    .hamburger-menu { display: none; font-size: 1.5rem; color: white; cursor: pointer; padding: 5px; }

    .user-profile { display: flex; align-items: center; gap: 10px; cursor: pointer; transition: transform 0.2s; }
    .user-profile:hover { transform: scale(1.05); }
    .avatar-circle { width: 40px; height: 40px; background: var(--white); color: var(--primary-yellow); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    .cart-badge { background: var(--danger); color: white; border-radius: 50%; padding: 2px 6px; font-size: 0.7rem; position: relative; top: -10px; right: 5px; border: 2px solid var(--primary-yellow); transition: transform 0.2s; }
    .cart-badge.bump { transform: scale(1.5); }
    
    /* --- NAV --- */
    .category-wrapper { position: relative; background: var(--white); padding: 0.5rem 0; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 2rem; display: flex; align-items: center; justify-content: center; }
    .sub-nav { width: 90%; overflow-x: auto; white-space: nowrap; display: flex; gap: 2rem; padding: 1rem 0; align-items: center; scroll-behavior: smooth; scrollbar-width: none; }
    .sub-nav::-webkit-scrollbar { display: none; }
    .nav-link { color: var(--text-dark); text-decoration: none; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: color 0.2s; flex-shrink: 0; padding: 8px 16px; border-radius: 20px; }
    .nav-link:hover, .nav-link.active { background-color: var(--primary-green); color: var(--white); }
    .nav-arrow { background: white; border: 1px solid #eee; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--dark-green); box-shadow: 0 2px 5px rgba(0,0,0,0.1); position: absolute; z-index: 10; transition: background 0.2s; }
    .nav-arrow:hover { background: var(--primary-yellow); }
    .nav-arrow.left { left: 10px; } .nav-arrow.right { right: 10px; }

    /* --- LAYOUT --- */
    .main-container { max-width: 1400px; margin: 0 auto; padding: 0 2rem; }
    .promo-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 3rem; }
    .promo-banner { background: #C8E6C9; border-radius: 20px; padding: 3rem; position: relative; overflow: hidden; height: 320px; display: flex; align-items: center; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
    .promo-content { z-index: 2; position: relative; }
    .promo-content h1 { color: var(--dark-green); font-size: 2.8rem; line-height: 1.2; margin-bottom: 1.5rem; font-weight: 800; }
    .promo-badge { background: var(--primary-yellow); color: var(--text-dark); padding: 8px 18px; border-radius: 50px; font-weight: 800; display: inline-block; margin-bottom: 15px; font-size: 0.9rem; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    .promo-side { display: flex; flex-direction: column; gap: 1.5rem; }
    .side-card { background: var(--white); border-radius: 20px; padding: 2rem; flex: 1; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: transform 0.2s; cursor: pointer; }
    .side-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
    .section-header { color: var(--white); margin-bottom: 1.5rem; font-size: 1.8rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }
    
    /* --- PRODUCTS --- */
    .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1.5rem; }
    .product-card { background: var(--white); border-radius: 16px; overflow: hidden; transition: transform 0.3s; display: flex; flex-direction: column; border: 1px solid rgba(0,0,0,0.05); box-shadow: 0 4px 6px rgba(0,0,0,0.05); height: 100%; }
    .product-card:hover { transform: translateY(-5px); box-shadow: 0 12px 24px rgba(0,0,0,0.15); }
    .product-image { width: 100%; height: 180px; object-fit: contain; background: #fff; padding: 15px; border-bottom: 1px solid #f0f0f0; }
    .product-details { padding: 1.2rem; flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
    .product-name { font-weight: 700; font-size: 1.1rem; margin-bottom: 0.5rem; color: var(--text-dark); overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .price-row { display: flex; justify-content: space-between; align-items: center; margin-top: 15px; height: 40px; }
    .price { font-weight: 800; font-size: 1.3rem; color: var(--dark-green); }
    .add-btn { background-color: var(--dark-green); color: var(--white); border: none; padding: 8px 20px; border-radius: 50px; font-size: 0.9rem; font-weight: 700; cursor: pointer; transition: all 0.3s; box-shadow: 0 4px 10px rgba(46, 125, 50, 0.2); }
    .add-btn:hover { background-color: var(--primary-green); transform: scale(1.05); }
    .add-btn:disabled { background-color: #ccc; cursor: not-allowed; }
    .qty-control { display: flex; align-items: center; background: white; border: 1px solid #ccc; border-radius: 5px; overflow: hidden; z-index: 10; position: relative; }
    .qty-btn { background: #eee; color: #333; border: none; width: 30px; height: 30px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-weight: bold; transition: background 0.2s; }
    .qty-btn:hover { background: #ddd; }
    .qty-val { padding: 0 10px; font-weight: 700; color: #333; font-size: 0.9rem; min-width: 30px; text-align: center; }
    .empty-state, .loading { grid-column: 1 / -1; text-align: center; color: var(--white); padding: 3rem; font-size: 1.2rem; }

    /* --- MODALS --- */
    .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); z-index: 3000; align-items: center; justify-content: center; }
    .modal.active { display: flex; }
    .modal-content { background: white; padding: 2.5rem; border-radius: 20px; width: 90%; max-width: 600px; max-height: 85vh; overflow-y: auto; box-shadow: 0 20px 50px rgba(0,0,0,0.2); }
    .modal-header-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 2px solid #eee; padding-bottom: 1rem; }
    .modal-title-text { color: var(--dark-green); font-weight: 800; font-size: 1.5rem; }
    .modal-close-btn { color: #999; cursor: pointer; font-size: 1.8rem; }
    .form-group { margin-bottom: 1.2rem; }
    .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 700; color: var(--text-dark); }
    .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 1rem; border: 2px solid #eee; border-radius: 12px; font-family: inherit; transition: border 0.3s; }
    .checkout-btn { width: 100%; padding: 1.2rem; background: var(--dark-green); color: white; border: none; border-radius: 50px; font-weight: 800; cursor: pointer; font-size: 1.1rem; }
    
    /* --- GCASH MODAL STYLES --- */
    .gcash-container { text-align: center; padding: 1rem; }
    .gcash-logo { color: var(--gcash-blue); font-size: 2rem; font-weight: 900; margin-bottom: 1rem; display:block; }
    .qr-placeholder { background: #fff; border: 4px solid var(--gcash-blue); border-radius: 15px; padding: 20px; display: inline-block; margin: 20px 0; }
    .qr-img { width: 200px; height: 200px; object-fit: contain; }
    .pay-btn { background: var(--gcash-blue); color: white; padding: 12px 30px; border-radius: 30px; font-weight: 700; border: none; cursor: pointer; width: 100%; margin-bottom: 10px; font-size: 1rem; transition: background 0.2s; }
    .pay-btn:hover { background: #005bb5; }
    .confirm-pay-btn { background: var(--primary-green); color: white; padding: 12px 30px; border-radius: 30px; font-weight: 700; border: none; cursor: pointer; width: 100%; font-size: 1rem; }
    
    /* --- MAP & FEE --- */
    #map { height: 250px; width: 100%; border-radius: 12px; margin-bottom: 1rem; border: 2px solid #eee; }
    .fee-box { background: #E8F5E9; padding: 1rem; border-radius: 12px; margin-top: 1rem; border: 1px solid #C8E6C9; }
    .fee-row { display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 0.9rem; }
    .fee-total { font-weight: 800; color: var(--dark-green); font-size: 1.1rem; border-top: 1px solid #ccc; padding-top: 5px; margin-top: 5px; }
    .discount-tag { color: #d32f2f; font-size: 0.8rem; font-style: italic; }

    /* --- SHOPS --- */
    .modal-content.shops-modal { max-width: 900px; background: #f0f7f4; }
    .shops-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1.5rem; margin-top: 1rem; }
    .shop-card { background: #fff; border-radius: 15px; padding: 1.5rem; text-align: center; transition: transform 0.2s; cursor: pointer; border: 1px solid #e0e0e0; position: relative; overflow: hidden; }
    .shop-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(46, 125, 50, 0.15); }
    .shop-image-placeholder { width: 80px; height: 80px; border-radius: 50%; background: #E8F5E9; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: var(--primary-green); margin: 0 auto 1rem; border: 2px solid var(--primary-green); }
    .view-stall-btn { background: var(--dark-green); color: white; padding: 0.6rem 1.2rem; border-radius: 20px; font-size: 0.85rem; font-weight: 700; border: none; width: 100%; }

    /* --- ORDER TRACKING --- */
    .modal-content.orders-modal { max-width: 900px; background: #f4f9f4; padding: 0; border-radius: 20px; overflow: hidden; display: flex; flex-direction: column; max-height: 85vh; }
    .orders-modal-header { background: white; padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; flex-shrink: 0; }
    #ordersListContainer { flex-grow: 1; overflow-y: auto; padding: 20px; }
    .status-card-header { background: white; padding: 30px; margin-bottom: 20px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    .timeline-container { position: relative; display: flex; justify-content: space-between; align-items: center; margin-top: 20px; padding: 0 10px; }
    .timeline-line-bg { position: absolute; top: 25px; left: 50px; right: 50px; height: 6px; background: #eee; z-index: 0; border-radius: 10px; }
    .timeline-line-active { position: absolute; top: 25px; left: 50px; height: 6px; background: #8BC34A; z-index: 1; border-radius: 10px; transition: width 0.5s ease; }
    .timeline-step { position: relative; z-index: 2; text-align: center; width: 80px; }
    .timeline-icon { width: 50px; height: 50px; background: white; border: 3px solid #FFC107; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-size: 1.2rem; color: #FFC107; transition: all 0.3s; }
    .timeline-step.completed .timeline-icon { border-color: #8BC34A; color: #8BC34A; background: white; }
    .timeline-label { font-size: 0.75rem; font-weight: 700; color: #FFC107; text-transform: uppercase; line-height: 1.2; }
    .timeline-step.completed .timeline-label { color: #8BC34A; }
    .rider-card { background: white; margin-bottom: 20px; padding: 15px 25px; border-radius: 50px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
    .rider-img { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid #FFC107; }
    .call-btn { background: #66BB6A; color: white; width: 45px; height: 45px; border-radius: 50%; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer; }
    .order-actions { display: flex; justify-content: center; gap: 15px; padding-bottom: 20px; }
    .view-details-btn { background: white; border: 2px solid #2E7D32; color: #2E7D32; padding: 10px 25px; border-radius: 25px; font-weight: 700; cursor: pointer; transition: all 0.2s; }
    .view-details-btn:hover { background: #E8F5E9; }
    .rate-btn { background: #FFC107; border: none; color: #333; padding: 10px 30px; border-radius: 25px; font-weight: 800; cursor: pointer; transition: all 0.2s; }
    .rate-btn:hover { background: #FFD54F; transform: translateY(-2px); }
    .order-details-list { background: white; margin-bottom: 20px; padding: 20px; border-radius: 15px; display: none; border: 1px dashed #2E7D32; }
    .detail-item { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed #eee; color: #555; }

    /* HELP & RATING */
    #ratingModal { z-index: 4000 !important; }
    .faq-item { margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
    .faq-question { font-weight: 700; color: var(--dark-green); cursor: pointer; display: flex; justify-content: space-between; }
    .faq-answer { display: none; margin-top: 5px; color: #666; font-size: 0.9rem; }
    .faq-item.active .faq-answer { display: block; }
    .star-rating i { font-size: 1.8rem; color: #ddd; cursor: pointer; }
    .star-rating i.active { color: #FFC107; }

    /* Cart Sidebar */
    .cart-sidebar { position: fixed; right: -450px; top: 0; width: 450px; height: 100vh; background: var(--white); box-shadow: -10px 0 30px rgba(0,0,0,0.1); transition: right 0.4s; z-index: 2000; display: flex; flex-direction: column; }
    .cart-sidebar.open { right: 0; }
    .cart-items { flex: 1; overflow-y: auto; padding: 1.5rem; }
    .cart-item { background: white; padding: 1rem; display: flex; gap: 1rem; margin-bottom: 1rem; box-shadow: 0 2px 5px rgba(0,0,0,0.05); align-items: center; justify-content: space-between; }
    .cart-footer { padding: 2rem; border-top: 1px solid #eee; background: white; }
    .close-cart { cursor: pointer; font-size: 2rem; line-height: 1; }

    /* PRODUCT DETAILS MODAL */
    .pd-container { display: flex; gap: 20px; flex-wrap: wrap; }
    .pd-image { flex: 1; min-width: 250px; height: 300px; object-fit: contain; border-radius: 15px; background: #fff; border: 1px solid #eee; }
    .pd-info { flex: 1; min-width: 250px; display: flex; flex-direction: column; }
    .pd-name { font-size: 1.5rem; font-weight: 800; color: var(--text-dark); margin-bottom: 5px; }
    .pd-vendor { color: #777; font-size: 0.9rem; margin-bottom: 15px; display: flex; align-items: center; gap: 5px; }
    .pd-desc { font-size: 0.95rem; color: #555; margin-bottom: 20px; line-height: 1.6; background: #f9f9f9; padding: 15px; border-radius: 10px; }
    .pd-price { font-size: 2rem; font-weight: 800; color: var(--dark-green); margin-bottom: 20px; }
    .pd-actions { margin-top: auto; }

    
     .logout-btn {
    text-decoration: none;
    color: var(--color-primary); /* Uses your Green */
    border: 2px solid var(--color-primary);
    padding: 8px 20px;
    border-radius: 50px;
    font-weight: 700;
    font-size: 0.9em;
    transition: all 0.3s ease;
    background-color: transparent;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.logout-btn:hover {
    background-color: var(--color-primary);
    color: var(--color-white);
    box-shadow: 0 4px 10px rgba(118, 148, 76, 0.4);
}
            
            /* Add this to your existing <style> block */

/* Header Avatar Image */
.header-avatar-img { 
    width: 40px; 
    height: 40px; 
    border-radius: 50%; 
    object-fit: cover; 
    border: 2px solid white; 
    display: none; /* Hidden by default until loaded */
}

/* Modal Profile Preview */
.profile-preview { 
    width: 100px; 
    height: 100px; 
    border-radius: 50%; 
    object-fit: cover; 
    border: 3px solid var(--primary-green); 
    display: block; 
    margin: 0 auto 10px; 
}

/* Hide input, style label */
.upload-label {
    cursor: pointer; 
    color: var(--dark-green); 
    font-weight: bold; 
    text-decoration: underline; 
    font-size: 0.9rem;
}
            /* Responsive & Hamburger Logic */
    @media (max-width: 768px) { 
        .top-header { padding: 0.8rem 1rem; } 
        .cart-sidebar { width: 100%; }
        .promo-grid { grid-template-columns: 1fr; }
        .products-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
        input, select, textarea { font-size: 16px; }

        /* Hamburger Logic */
        .hamburger-menu { display: block; margin-left: 10px; }
        .header-actions {
            display: none; /* Hidden by default */
            position: absolute;
            top: 100%;
            right: 0;
            background-color: var(--primary-yellow);
            width: 100%;
            flex-direction: column;
            align-items: flex-start;
            padding: 1rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            z-index: 999;
        }
        .header-actions.active { display: flex; }
        .action-item, .user-profile { 
            width: 100%; 
            padding: 10px; 
            border-bottom: 1px solid rgba(255,255,255,0.2); 
        }
        /* Make Logout button link-like for consistency in mobile menu */
        .header-actions button {
            color: white;
            font-size: 1rem;
            font-weight: 600;
            padding: 10px 0;
            width: 100%;
            text-align: left;
            margin: 0;
        }
        /* Ensure badges stay positioned correctly */
        .cart-badge { top: -2px; right: -5px; }
    }
    </style>
</head>
<body>

    <header class="top-header">
        <a href="#" class="logo"><img src="../pics/headerlogo.png" alt="Bili-Bili Batangas" class="logo-img"></a>
        
        <div class="search-container">
            <input type="text" class="search-bar" id="searchInput" placeholder="Search..." onkeyup="searchProducts()">
            <button class="search-icon-btn"><i class="fas fa-search"></i></button>
        </div>

        <i class="fas fa-bars hamburger-menu" onclick="toggleMobileMenu()"></i>

        <div class="header-actions" id="mobileMenu">
            <div class="action-item" onclick="document.getElementById('helpModal').classList.add('active'); toggleMobileMenu()">
                <i class="fas fa-question-circle"></i> Help
            </div>
            <div class="action-item" onclick="openOrdersList(); toggleMobileMenu()">
                <i class="fas fa-clipboard-list"></i> Orders
            </div>
            <div class="action-item" onclick="toggleCart(); toggleMobileMenu()">
                <i class="fas fa-shopping-cart"></i> Cart 
                <span class="cart-badge" id="cartCount">0</span>
            </div>
            <div class="user-profile" onclick="openProfileModal(); toggleMobileMenu()">
    <img src="" id="headerAvatarImg" class="header-avatar-img">
    
    <div class="avatar-circle" id="headerAvatarInitials">
        <?php echo substr($_SESSION['first_name'], 0, 1); ?>
    </div>
    
    <span><?php echo htmlspecialchars($customer_name); ?></span>
</div>
            <<button onclick="logout()" class="logout-btn" style="background:transparent; border:2px solid white; color:white; padding:8px 20px; border-radius:50px; font-weight:700; font-size:0.9em; display:inline-flex; align-items:center; gap:8px; cursor:pointer;">
    <i class="fas fa-sign-out-alt"></i> Logout
</button>
        </div>
    </header>

    <div class="category-wrapper">
        <div class="nav-arrow left" onclick="scrollNav(-1)"><i class="fas fa-chevron-left"></i></div>
        <nav class="sub-nav" id="sub-nav">
            <a class="nav-link active" onclick="filterByCategory('all')">All Items</a>
            <a class="nav-link" onclick="filterByCategory('Meat & Poultry')">Meat & Poultry</a>
            <a class="nav-link" onclick="filterByCategory('Fish & Seafood')">Fish & Seafood</a>
            <a class="nav-link" onclick="filterByCategory('Vegetables')">Vegetables</a>
            <a class="nav-link" onclick="filterByCategory('Fruits')">Fruits</a>
            <a class="nav-link" onclick="filterByCategory('Rice & Grains')">Rice & Grains</a>
            <a class="nav-link" onclick="filterByCategory('Eggs & Dairy')">Eggs & Dairy</a>
            <a class="nav-link" onclick="filterByCategory('Spices & Condiments')">Spices</a>
            <a class="nav-link" onclick="filterByCategory('Dried Goods')">Dried Goods</a>
            <a class="nav-link" onclick="filterByCategory('Snacks & Bakery')">Snacks & Kakanin</a>
            <a class="nav-link" onclick="filterByCategory('Home Essentials')">Home Essentials</a>
        </nav>
        <div class="nav-arrow right" onclick="scrollNav(1)"><i class="fas fa-chevron-right"></i></div>
    </div>

    <div class="main-container">
        <section class="promo-grid">
            <div class="promo-banner">
                <div class="promo-content">
                    <span class="promo-badge">SUPER SULIT</span>
                    <h1>FREE DELIVERY!<br><span style="font-size: 1.1rem; color: #333; font-weight: 500;">For all orders ₱500 & up within Batangas City.</span></h1>
                    <button class="add-btn" style="padding: 12px 25px; font-size: 1rem;">Order Now</button>
                </div>
                <div style="font-size: 10rem; color: var(--dark-green); opacity: 0.15; position: absolute; right: -20px; bottom: -40px;"><i class="fas fa-motorcycle"></i></div>
            </div>
            <div class="promo-side">
                <div class="side-card">
                    <div><h3>Shop. Save. Repeat.</h3><p style="font-size: 0.9rem; color: #666;">Fresh & Fast Delivery</p></div>
                </div>
                <div class="side-card" style="background: #FFF9C4;" onclick="openShopsModal()">
                    <div><h3>Support Local</h3><p style="font-size: 0.9rem; color: #666;">Discover unique Batangas products</p></div>
                    <i class="fas fa-store" style="font-size: 2.5rem; color: var(--primary-yellow);"></i>
                </div>
            </div>
        </section>

        <section class="products-section">
            <h2 class="section-header" id="productsTitle">Palengke Picks (Top Selling)</h2>
            <div id="productsContainer"><div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading...</div></div>
        </section>
    </div>

    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-header"><h2>Cart</h2><span class="close-cart" onclick="toggleCart()">×</span></div>
        <div class="cart-items" id="cartItemsContainer"><div class="empty-state">Empty</div></div>
        <div class="cart-footer">
            <div style="display:flex;justify-content:space-between;margin-bottom:1rem;font-weight:800;font-size:1.2rem;color:var(--dark-green);"><span>Total:</span><span id="cartTotal">₱0.00</span></div>
            <button class="checkout-btn" onclick="openCheckoutModal()">Proceed to Checkout</button>
        </div>
    </div>

    <div class="modal" id="checkoutModal">
        <div class="modal-content">
            <div class="modal-header-bar"><h2 class="modal-title-text">Checkout</h2><span class="modal-close-btn" onclick="closeCheckoutModal()">×</span></div>
            <form id="checkoutForm">
                <div class="form-group"><label>Full Name</label><input type="text" id="customerName" name="customerName" value="<?php echo htmlspecialchars($customer_name); ?>" required></div>
                <div class="form-group"><label>Phone Number</label><input type="tel" id="customerPhone" name="customerPhone" required></div>
                
                <div class="form-group">
                    <label>Fulfillment Type</label>
                    <select id="fulfillmentType" name="fulfillmentType" onchange="toggleDeliveryFields()">
                        <option value="delivery">Delivery</option>
                        <option value="pickup">Pickup</option>
                    </select>
                </div>

                <div id="deliverySection">
                    <div class="form-group">
                        <label>Pin Delivery Location (Click on Map)</label>
                        <div id="map"></div>
                        <input type="text" id="shippingAddress" name="shippingAddress" placeholder="Address will appear here..." readonly required style="background:#eee;">
                    </div>
                    
                    <input type="hidden" id="distance" name="distance" value="0">
                    <input type="hidden" id="shippingFeeInput" name="shippingFee" value="0">

                    <div class="fee-box">
                        <div class="fee-row"><span>Distance:</span> <span id="distDisplay">0 km</span></div>
                        <div class="fee-row"><span>Subtotal:</span> <span id="subTotalDisplay">₱0.00</span></div>
                        <div class="fee-row"><span>Delivery Fee:</span> <span id="feeDisplay">₱0.00</span></div>
                        <div id="discountMsg" class="discount-tag"></div>
                        <div class="fee-row fee-total"><span>Grand Total:</span> <span id="grandTotalDisplay">₱0.00</span></div>
                    </div>
                </div>

                <div class="form-group" style="margin-top:1rem;">
                    <label>Payment Method</label>
                    <select id="paymentMethod" name="paymentMethod">
                        <option value="Cash on Delivery">COD</option><option value="GCash">GCash</option>
                    </select>
                </div>
                
                <button type="submit" class="checkout-btn">Place Order</button>
            </form>
        </div>
    </div>

    <div class="modal" id="gcashPaymentModal" style="z-index: 5000;">
        <div class="modal-content" style="max-width: 400px; text-align: center;">
            <div class="modal-header-bar">
                <h2 class="modal-title-text" style="color: #007dfe;">GCash Payment</h2>
                <span class="modal-close-btn" onclick="document.getElementById('gcashPaymentModal').classList.remove('active')">×</span>
            </div>
            <div class="gcash-container">
                <span class="gcash-logo">GCash</span>
                <p style="margin-bottom:10px;">Scan to Pay or Redirect</p>
                
                <div class="qr-placeholder">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=GCASH-PAY-TEST" class="qr-img" alt="GCash QR">
                </div>
                
                <p style="margin-bottom: 20px; font-size: 0.9rem; color: #666;">Total Amount: <strong id="gcashTotalAmount">₱0.00</strong></p>

                <button class="pay-btn" onclick="window.open('https://www.gcash.com', '_blank')">Pay with GCash App</button>
                <button class="confirm-pay-btn" onclick="finalizeGCashOrder()">I have completed payment</button>
            </div>
        </div>
    </div>

    <div class="modal" id="shopsModal">
        <div class="modal-content shops-modal">
            <div class="modal-header-bar">
                <h2 class="modal-title-text">SHOPS</h2>
                <span class="modal-close-btn" onclick="document.getElementById('shopsModal').classList.remove('active')">×</span>
            </div>
            <div id="shopsContainer" class="shops-grid">
                <div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading shops...</div>
            </div>
        </div>
    </div>

    <div class="modal" id="profileModal">
        <div class="modal-content">
            <div class="modal-header-bar">
                <h2 class="modal-title-text">My Profile</h2>
                <span class="modal-close-btn" onclick="document.getElementById('profileModal').classList.remove('active')">×</span>
            </div>
            <form id="profileForm" enctype="multipart/form-data"> <div style="text-align:center; margin-bottom:15px;">
        <img src="../pics/default-avatar.png" id="modalProfilePreview" class="profile-preview">
        
        <input type="file" name="profile_image" id="profileImageInput" style="display: none;" accept="image/*">
        
        <label for="profileImageInput" class="upload-label">
            <i class="fas fa-camera"></i> Change Picture
        </label>
    </div>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group"><label>First Name</label><input type="text" id="profileFirstName" name="first_name" required></div>
                    <div class="form-group"><label>Last Name</label><input type="text" id="profileLastName" name="last_name" required></div>
                </div>
                <div class="form-group"><label>Email Address</label><input type="email" id="profileEmail" name="email" readonly style="background: #f0f0f0; cursor: not-allowed;"></div>
                <div class="form-group"><label>Phone Number</label><input type="tel" id="profilePhone" name="phone" required></div>
                <div class="form-group"><label>Address</label><textarea id="profileAddress" name="address" rows="2" required></textarea></div>
                <div class="form-group" style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eee;"><label>Change Password <small>(Optional)</small></label><input type="password" id="profileNewPassword" name="new_password"></div>
                <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
    
    <button type="button" 
            onclick="document.getElementById('profileModal').classList.remove('active')" 
            style="padding: 6px 20px; border-radius: 50px; border: none; background: #f0f0f0; color: #333; font-weight: 600; cursor: pointer; font-size: 0.9rem;">
        Close
    </button>

    <button type="submit" 
            style="padding: 6px 20px; border-radius: 50px; border: none; background: var(--dark-green); color: white; font-weight: 600; cursor: pointer; font-size: 0.9rem;">
        Save Changes
    </button>
    
</div>
            </form>
        </div>
    </div>

    <div class="modal" id="productDetailsModal">
        <div class="modal-content">
            <div class="modal-header-bar"><h2 class="modal-title-text">Product Details</h2><span class="modal-close-btn" onclick="closeModal('productDetailsModal')">×</span></div>
            <div id="productDetailsBody" class="pd-container"></div>
        </div>
    </div>

    <div class="modal" id="ratingModal">
        <div class="modal-content">
            <div class="modal-header-bar"><h2 class="modal-title-text">Rate Your Order</h2><span class="modal-close-btn" onclick="document.getElementById('ratingModal').classList.remove('active')">×</span></div>
            <form id="ratingForm">
                <input type="hidden" id="ratingOrderId" name="order_id">
                <div class="rating-section"><div class="rating-label">Rate the Rider</div><div class="star-rating" id="riderStars"><i class="fas fa-star" onclick="selectStar('rider', 1)"></i><i class="fas fa-star" onclick="selectStar('rider', 2)"></i><i class="fas fa-star" onclick="selectStar('rider', 3)"></i><i class="fas fa-star" onclick="selectStar('rider', 4)"></i><i class="fas fa-star" onclick="selectStar('rider', 5)"></i></div><input type="hidden" id="riderRating" name="rider_rating" value="0"></div>
                <div class="rating-section"><div class="rating-label">Rate the Shop</div><div class="star-rating" id="shopStars"><i class="fas fa-star" onclick="selectStar('shop', 1)"></i><i class="fas fa-star" onclick="selectStar('shop', 2)"></i><i class="fas fa-star" onclick="selectStar('shop', 3)"></i><i class="fas fa-star" onclick="selectStar('shop', 4)"></i><i class="fas fa-star" onclick="selectStar('shop', 5)"></i></div><input type="hidden" id="shopRating" name="shop_rating" value="0"></div>
                <div class="rating-section"><div class="rating-label">Rate the Products</div><div class="star-rating" id="productStars"><i class="fas fa-star" onclick="selectStar('product', 1)"></i><i class="fas fa-star" onclick="selectStar('product', 2)"></i><i class="fas fa-star" onclick="selectStar('product', 3)"></i><i class="fas fa-star" onclick="selectStar('product', 4)"></i><i class="fas fa-star" onclick="selectStar('product', 5)"></i></div><input type="hidden" id="productRating" name="product_rating" value="0"></div>
                <div class="form-group"><label>Comments (Optional)</label><textarea name="feedback" rows="3" placeholder="Tell us about your experience..."></textarea></div>
                <button type="submit" class="checkout-btn">Submit Feedback</button>
            </form>
        </div>
    </div>

    <div class="modal" id="helpModal">
        <div class="modal-content">
            <div class="modal-header-bar"><h2 class="modal-title-text"><i class="fas fa-question-circle"></i> Help & Support</h2><span class="modal-close-btn" onclick="document.getElementById('helpModal').classList.remove('active')">×</span></div>
            <div class="faq-section">
                <div class="faq-item"><div class="faq-question" onclick="this.parentElement.classList.toggle('active')">How do I place an order? <i class="fas fa-chevron-down"></i></div><div class="faq-answer">Browse products, click "Add to Cart", then proceed to checkout from the cart menu.</div></div>
                <div class="faq-item"><div class="faq-question" onclick="this.parentElement.classList.toggle('active')">What are the delivery fees? <i class="fas fa-chevron-down"></i></div><div class="faq-answer">Delivery fees start at ₱50.00 for locations within Batangas City proper.</div></div>
            </div>
            <div class="contact-info"><h3>Still need help?</h3><p>Email: support@bilibili-batangas.com</p><p>Hotline: (043) 123-4567</p></div>
        </div>
    </div>

    <div class="modal" id="ordersModal">
        <div class="modal-content orders-modal">
            <div class="orders-modal-header">
                <h2 style="color: #2E7D32; font-weight: 800; font-size: 1.3rem;">
                    <i id="backToHistoryBtn" class="fas fa-chevron-left" style="margin-right: 10px; cursor: pointer; color: #aaa; display:none;" onclick="openOrdersList()"></i>
                    <span id="ordersModalTitle">Order History</span>
                </h2>
                <span class="modal-close-btn" onclick="document.getElementById('ordersModal').classList.remove('active')">×</span>
            </div>
            <div id="ordersListContainer"><div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading...</div></div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let allProducts = [], cart = [], allOrders = [];
        let map, marker, marketMarker;
        const MARKET_LAT = 13.7567; 
        const MARKET_LNG = 121.0583; 

        // Toggle Mobile Menu Function
        function toggleMobileMenu() {
            document.getElementById('mobileMenu').classList.toggle('active');
        }

        document.addEventListener('DOMContentLoaded', function() { loadProducts(); loadCart(); });

        // ... (REST OF THE PREVIOUSLY PROVIDED JS FUNCTIONS: scrollNav, initMap, getAddress, calculateRoute, etc. - they remain unchanged) ...
        // Copying existing functions to ensure completeness
        
        function scrollNav(direction) {
            const nav = document.getElementById('sub-nav');
            const scrollAmount = 200;
            nav.scrollBy({ left: direction * scrollAmount, behavior: 'smooth' });
        }

        function initMap() {
            if (map) return; 
            map = L.map('map').setView([MARKET_LAT, MARKET_LNG], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
            const marketIcon = L.icon({ iconUrl: 'https://cdn-icons-png.flaticon.com/512/1261/1261163.png', iconSize: [30, 30] });
            marketMarker = L.marker([MARKET_LAT, MARKET_LNG], {icon: marketIcon}).addTo(map).bindPopup("Public Market").openPopup();
            map.on('click', function(e) {
                if (marker) map.removeLayer(marker);
                marker = L.marker(e.latlng).addTo(map);
                getAddress(e.latlng.lat, e.latlng.lng);
                calculateRoute(e.latlng.lat, e.latlng.lng);
            });
        }

        async function getAddress(lat, lng) {
            document.getElementById('shippingAddress').value = "Locating...";
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`);
                const data = await res.json();
                document.getElementById('shippingAddress').value = data.display_name;
            } catch(e) { document.getElementById('shippingAddress').value = `${lat}, ${lng}`; }
        }

        async function calculateRoute(lat, lng) {
            try {
                const res = await fetch(`https://router.project-osrm.org/route/v1/driving/${MARKET_LNG},${MARKET_LAT};${lng},${lat}?overview=false`);
                const data = await res.json();
                if (data.routes && data.routes.length > 0) {
                    const meters = data.routes[0].distance;
                    const km = (meters / 1000).toFixed(1);
                    document.getElementById('distance').value = km;
                    document.getElementById('distDisplay').innerText = `${km} km`;
                    calculateFee(km);
                }
            } catch(e) { console.error("Routing error", e); }
        }

        function calculateFee(km) {
            const subTotal = cart.reduce((sum, i) => sum + (i.price * i.quantity), 0);
            let fee = 0;
            let discount = "";
            if (km <= 1) fee = 50; else fee = 50 + (Math.ceil(km - 1) * 20);
            if (km <= 2 && subTotal >= 1000) { fee = 0; discount = "Free Shipping (< 2km, > ₱1k)"; }
            else if (km > 2 && km <= 5 && subTotal >= 3000) { fee = 0; discount = "Free Shipping (2-5km, > ₱3k)"; }
            else if (km > 5 && subTotal >= 5000) { fee = 0; discount = "Free Shipping (> 5km, > ₱5k)"; }
            document.getElementById('shippingFeeInput').value = fee;
            document.getElementById('feeDisplay').innerText = `₱${fee.toFixed(2)}`;
            document.getElementById('discountMsg').innerText = discount;
            document.getElementById('grandTotalDisplay').innerText = `₱${(subTotal + fee).toFixed(2)}`;
        }

        function toggleDeliveryFields() {
            const type = document.getElementById('fulfillmentType').value;
            const div = document.getElementById('deliverySection');
            if (type === 'pickup') {
                div.style.display = 'none';
                document.getElementById('shippingFeeInput').value = 0;
                const sub = cart.reduce((s,i)=>s+(i.price*i.quantity),0);
                document.getElementById('grandTotalDisplay').innerText = `₱${sub.toFixed(2)}`;
            } else {
                div.style.display = 'block';
                const d = document.getElementById('distance').value;
                if(d > 0) calculateFee(d);
                setTimeout(() => { if(map) map.invalidateSize(); }, 200);
            }
        }

        function openCheckoutModal() {
            if (cart.length === 0) return alert('Cart empty');
            document.getElementById('checkoutModal').classList.add('active');
            const sub = cart.reduce((s,i)=>s+(i.price*i.quantity),0);
            document.getElementById('subTotalDisplay').innerText = `₱${sub.toFixed(2)}`;
            setTimeout(() => { initMap(); map.invalidateSize(); }, 500);
        }
        function closeCheckoutModal() { document.getElementById('checkoutModal').classList.remove('active'); }

        async function openOrdersModal() {
            document.getElementById('ordersModal').classList.add('active');
            const container = document.getElementById('ordersListContainer');
            try {
                const response = await fetch('../php/get_customer_orders.php');
                const data = await response.json();
                if (data.success && data.orders.length > 0) { displayOrderTracking(data.orders[0]); } 
                else { container.innerHTML = '<div class="empty-state">No orders found.</div>'; }
            } catch (error) { container.innerHTML = '<div class="empty-state">Error loading status.</div>'; }
        }

        // ... (Remaining Order Tracking, Profile, Rating logic from original customer_dash.php) ...
        // Re-implementing essential ones:
        
        async function openOrdersList(){ document.getElementById('ordersModal').classList.add('active'); document.getElementById('backToHistoryBtn').style.display='none'; document.getElementById('ordersModalTitle').innerText='Order History'; const c=document.getElementById('ordersListContainer'); try{const r=await fetch('../php/get_customer_orders.php');const d=await r.json(); if(d.success) c.innerHTML=d.orders.length?d.orders.map(o=>`<div class="history-item" onclick="viewOrderTracking(${o.id})"><div><div class="history-id">Order #${o.id}</div><div class="history-date">${o.date}</div><div style="font-weight:bold;">₱${parseFloat(o.total).toFixed(2)}</div></div><div class="history-status ${o.delivery_status==='delivered'?'delivered':'pending'}">${o.delivery_status?o.delivery_status.toUpperCase():o.order_status.toUpperCase()}</div></div>`).join(''):'No orders';}catch(e){} }
        
        function viewOrderTracking(id) {
            // Use fetch to get latest data if allOrders is empty
             fetch('../php/get_customer_orders.php').then(r=>r.json()).then(data => {
                const order = data.orders.find(x=>x.id===id); 
                if(!order)return; 
                document.getElementById('backToHistoryBtn').style.display='inline'; 
                document.getElementById('ordersModalTitle').innerText=`Order #${id}`;
                displayOrderTracking(order);
             });
        }

        function displayOrderTracking(order) {
            const container = document.getElementById('ordersListContainer');
            const oStatus = order.order_status.toLowerCase();
            const dStatus = (order.delivery_status || '').toLowerCase();
            
            const s1 = true;
            const s2 = oStatus === 'ready' || dStatus !== '';
            const s3 = ['accepted', 'at_vendor', 'picked_up', 'delivered'].includes(dStatus);
            const s4 = ['picked_up', 'delivered'].includes(dStatus);
            const s5 = dStatus === 'delivered';

            let width = '0%';
            if (s5) width = '100%'; else if (s4) width = '75%'; else if (s3) width = '50%'; else if (s2) width = '25%';

            const itemsHtml = order.items && order.items.length > 0 
                ? order.items.map(i => `<div class="detail-item"><span>${i.quantity}x ${i.product_name}</span><span>₱${parseFloat(i.price).toFixed(2)}</span></div>`).join('') 
                : '<div style="text-align:center;color:#999;">No items details available</div>';

            container.innerHTML = `
                <div class="status-card-header">
                    <div class="timeline-container">
                        <div class="timeline-line-bg"></div><div class="timeline-line-active" style="width: ${width};"></div>
                        <div class="timeline-step ${s1?'completed':''}"><div class="timeline-icon"><i class="fas fa-file-invoice"></i></div><div class="timeline-label">Placed</div></div>
                        <div class="timeline-step ${s2?'completed':''}"><div class="timeline-icon"><i class="fas fa-box-open"></i></div><div class="timeline-label">Prep</div></div>
                        <div class="timeline-step ${s3?'completed':''}"><div class="timeline-icon"><i class="fas fa-motorcycle"></i></div><div class="timeline-label">Rider</div></div>
                        <div class="timeline-step ${s4?'completed':''}"><div class="timeline-icon"><i class="fas fa-shipping-fast"></i></div><div class="timeline-label">Way</div></div>
                        <div class="timeline-step ${s5?'completed':''}"><div class="timeline-label">Done</div></div>
                    </div>
                </div>
                <div class="rider-card">
                    <div class="rider-profile"><img src="https://ui-avatars.com/api/?name=${order.rider_name || 'Rider'}&background=random" class="rider-img"><div class="rider-details"><div>${order.rider_name || 'Finding Rider...'}</div><div>${order.rider_phone || 'Waiting...'}</div></div></div>
                </div>
                <div class="order-details-list" style="display:block">${itemsHtml}</div>
            `;
        }

        // --- RATING & PROFILE ---
        function openRatingModal(id) { document.getElementById('ratingOrderId').value=id; document.getElementById('ratingModal').classList.add('active'); selectStar('rider',0); selectStar('shop',0); selectStar('product',0); }
        function selectStar(type, count) { document.getElementById(type+'Rating').value=count; const stars=document.getElementById(type+'Stars').getElementsByTagName('i'); for(let i=0;i<stars.length;i++) stars[i].classList.toggle('active', i<count); }
        document.getElementById('ratingForm').addEventListener('submit', async function(e){ e.preventDefault(); try{ await fetch('../php/submit_rating.php',{method:'POST',body:new FormData(this)}); alert('Thanks!'); document.getElementById('ratingModal').classList.remove('active'); }catch(e){} });

        async function openProfileModal() { document.getElementById('profileModal').classList.add('active'); try{ const res=await fetch('../php/get_current_user.php'); const d=await res.json(); if(d.success){ document.getElementById('profileFirstName').value=d.user.first_name; document.getElementById('profileLastName').value=d.user.last_name; document.getElementById('profileEmail').value=d.user.email; document.getElementById('profilePhone').value=d.user.phone; document.getElementById('profileAddress').value=d.user.address; } }catch(e){} }
        document.getElementById('profileForm').addEventListener('submit', async function(e){ e.preventDefault(); try{ await fetch('../php/update_profile.php',{method:'POST',body:new FormData(this)}); alert('Saved!'); location.reload(); }catch(e){} });

        // --- SHOPS & PRODUCTS ---
        async function openShopsModal() { document.getElementById('shopsModal').classList.add('active'); try{ const res=await fetch('../php/get_shops.php'); const d=await res.json(); document.getElementById('shopsContainer').innerHTML=d.shops.map(s=>`<div class="shop-card" onclick="filterByVendor('${s.name.replace(/'/g,"\\'")}')"><div class="shop-image-placeholder"><i class="fas fa-store"></i></div><div class="shop-name">${s.name}</div><div class="shop-section">${s.section}</div><button class="view-stall-btn">View Stall</button></div>`).join(''); }catch(e){} }
        function filterByVendor(n) { document.getElementById('shopsModal').classList.remove('active'); document.querySelector('.products-section').scrollIntoView({behavior:'smooth'}); document.getElementById('productsTitle').innerText=`Products from: ${n}`; displayProducts(allProducts.filter(p=>p.vendor_name===n)); }
        
        async function loadProducts() { try{ const res=await fetch('../php/get_products.php'); const d=await res.json(); if(d.success){ allProducts=d.products; displayProducts(allProducts); } }catch(e){} }
        function displayProducts(p) { 
            document.getElementById('productsContainer').innerHTML=`<div class="products-grid">${p.map(x => {
                const inCart = cart.find(i => i.productId === x.product_id);
                return `
                <div class="product-card" id="prod-${x.product_id}">
                    <div onclick="viewProductDetails(${x.product_id})">
                        ${x.product_image?`<img src="../${x.product_image}" class="product-image">`:''}
                        <div class="product-details">
                            <div class="product-name">${x.product_name}</div>
                            <div class="price-row">
                                <div class="price">₱${x.price}</div>
                            </div>
                        </div>
                    </div>
                    <div style="padding:0 1.2rem 1.2rem;" id="btn-area-${x.product_id}">
                        ${inCart ? 
                        `<div class="qty-control" style="width:100%; justify-content:space-between;"><button class="qty-btn" onclick="updateQuantity(${x.product_id}, -1)">-</button><span class="qty-val">${inCart.quantity}</span><button class="qty-btn" onclick="updateQuantity(${x.product_id}, 1)">+</button></div>` 
                        : 
                        `<button class="add-btn" style="width:100%;" onclick='addToCart(${JSON.stringify(x).replace(/'/g,"&apos;")})'>Add</button>`}
                    </div>
                </div>`;
            }).join('')}</div>`;
        }

        function updateGridButtons() {
            allProducts.forEach(x => {
                const area = document.getElementById(`btn-area-${x.product_id}`);
                if(area) {
                    const inCart = cart.find(i => i.productId === x.product_id);
                    area.innerHTML = inCart ? 
                    `<div class="qty-control" style="width:100%; justify-content:space-between;"><button class="qty-btn" onclick="updateQuantity(${x.product_id}, -1)">-</button><span class="qty-val">${inCart.quantity}</span><button class="qty-btn" onclick="updateQuantity(${x.product_id}, 1)">+</button></div>` 
                    : 
                    `<button class="add-btn" style="width:100%;" onclick='addToCart(${JSON.stringify(x).replace(/'/g,"&apos;")})'>Add</button>`;
                }
            });
            
            const openModalId = document.getElementById('modalProductId')?.value;
            if(openModalId) {
                const inCart = cart.find(i => i.productId == openModalId);
                document.getElementById('modalBtnArea').innerHTML = inCart ? 
                    `<div class="qty-control" style="width:150px; justify-content:space-between;"><button class="qty-btn" onclick="updateQuantity(${openModalId}, -1)">-</button><span class="qty-val">${inCart.quantity}</span><button class="qty-btn" onclick="updateQuantity(${openModalId}, 1)">+</button></div>` 
                    : 
                    `<button class="add-btn" style="padding:12px 30px; font-size:1rem;" onclick='addToCartById(${openModalId})'>Add to Cart</button>`;
            }
        }

        // --- PRODUCT DETAILS MODAL ---
        function viewProductDetails(id) {
            const p = allProducts.find(x => x.product_id === id);
            if(!p) return;
            
            const inCart = cart.find(i => i.productId === id);
            const btnHtml = inCart ? 
                `<div class="qty-control" style="width:150px; justify-content:space-between;"><button class="qty-btn" onclick="updateQuantity(${p.product_id}, -1)">-</button><span class="qty-val">${inCart.quantity}</span><button class="qty-btn" onclick="updateQuantity(${p.product_id}, 1)">+</button></div>` 
                : 
                `<button class="add-btn" style="padding:12px 30px; font-size:1rem;" onclick='addToCart(${JSON.stringify(p).replace(/'/g,"&apos;")})'>Add to Cart</button>`;

            document.getElementById('productDetailsBody').innerHTML = `
                <input type="hidden" id="modalProductId" value="${p.product_id}">
                <img src="${p.product_image ? '../'+p.product_image : ''}" class="pd-image">
                <div class="pd-info">
                    <div class="pd-name">${p.product_name}</div>
                    <div class="pd-vendor"><i class="fas fa-store"></i> ${p.vendor_name}</div>
                    <div class="pd-price">₱${p.price}</div>
                    <div class="pd-desc">${p.description || 'No description available.'}</div>
                    <div class="pd-actions" id="modalBtnArea">${btnHtml}</div>
                </div>
            `;
            document.getElementById('productDetailsModal').classList.add('active');
        }

        function addToCartById(id) {
            const p = allProducts.find(x => x.product_id == id);
            if(p) addToCart(p);
        }

        function filterByCategory(cat) { 
            document.querySelectorAll('.nav-link').forEach(el => el.classList.remove('active'));
            const target = Array.from(document.querySelectorAll('.nav-link')).find(el => el.innerText.includes(cat === 'all' ? 'All' : cat));
            if(target) target.classList.add('active');
            const section = document.querySelector('.products-section');
            section.scrollIntoView({behavior:'smooth'});
            document.getElementById('productsTitle').innerText = cat === 'all' ? 'Palengke Picks (Top Selling)' : cat;
            if (cat === 'all') {
                displayProducts(allProducts.slice(0, 5));
            } else {
                displayProducts(allProducts.filter(p => p.category.includes(cat)));
            }
        }

        function searchProducts() { const t=document.getElementById('searchInput').value.toLowerCase(); displayProducts(allProducts.filter(p=>p.product_name.toLowerCase().includes(t))); }

        // --- CART ---
        function addToCart(p) { const x=cart.find(i=>i.productId===p.product_id); if(x) x.quantity++; else cart.push({productId:p.product_id, productName:p.product_name, price:parseFloat(p.price), quantity:1, productImage:p.product_image}); saveCart(); updateCartDisplay(); }
        
        function updateQuantity(id, change) {
            const item = cart.find(i => i.productId === id);
            if(item) {
                const newQ = item.quantity + change;
                if(newQ <= 0) removeFromCart(id);
                else if(newQ <= item.maxStock) { item.quantity = newQ; saveCart(); updateCartDisplay(); }
                else alert('Stock limit reached');
            }
        }

        function updateCartDisplay() { 
            document.getElementById('cartCount').innerText=cart.reduce((s,i)=>s+i.quantity,0); 
            const t=cart.reduce((s,i)=>s+(i.price*i.quantity),0); 
            document.getElementById('cartItemsContainer').innerHTML=cart.map(i=>`
                <div class="cart-item">
                    <div><span style="font-weight:700;display:block;margin-bottom:5px;">${i.productName}</span><span style="color:#666;">₱${i.price}</span></div>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="qty-control"><button class="qty-btn" onclick="updateQuantity(${i.productId}, -1)">-</button><span class="qty-val">${i.quantity}</span><button class="qty-btn" onclick="updateQuantity(${i.productId}, 1)">+</button></div>
                        <button onclick="removeFromCart(${i.productId})" style="color:var(--danger);border:none;background:none;font-size:1.2rem;cursor:pointer;">&times;</button>
                    </div>
                </div>`).join(''); 
            document.getElementById('cartTotal').innerText=`₱${t.toFixed(2)}`; 
            updateGridButtons();
        }

        function removeFromCart(id) { cart=cart.filter(i=>i.productId!==id); saveCart(); updateCartDisplay(); }
        function toggleCart() { document.getElementById('cartSidebar').classList.toggle('open'); }
        function saveCart() { localStorage.setItem('bilibili_cart',JSON.stringify(cart)); }
        function loadCart() { const s=localStorage.getItem('bilibili_cart'); if(s) { cart=JSON.parse(s); updateCartDisplay(); } }
        function logout() { if(confirm('Logout?')) window.location.href='../php/logout.php'; }
        function closeCheckoutModal() { document.getElementById('checkoutModal').classList.remove('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }

        // --- GCASH FLOW ---
        function openGCashModal() {
            const total = document.getElementById('grandTotalDisplay').innerText;
            document.getElementById('gcashTotalAmount').innerText = total;
            document.getElementById('checkoutModal').classList.remove('active');
            document.getElementById('gcashPaymentModal').classList.add('active');
        }

        async function finalizeGCashOrder() {
            const fd = new FormData(document.getElementById('checkoutForm')); 
            fd.append('cartItems', JSON.stringify(cart));
            // Add specific flag or note for GCash if needed
            // Since we passed paymentMethod from form, place_order handles it.
            
            try {
                const res = await fetch('../php/place_order.php', { method:'POST', body:fd });
                const d = await res.json();
                if(d.success) { 
                    alert('Payment Confirmed! Order Placed.'); 
                    cart=[]; saveCart(); 
                    document.getElementById('gcashPaymentModal').classList.remove('active');
                    location.reload(); 
                } else alert(d.message);
            } catch(e) { alert('Error'); }
        }

        document.getElementById('checkoutForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const method = document.getElementById('paymentMethod').value;
            const type = document.getElementById('fulfillmentType').value;
            const dist = document.getElementById('distance').value;

            if(type === 'delivery' && dist == 0) { alert("Please pin your location."); return; }

            if (method === 'GCash') {
                openGCashModal();
            } else {
                // Cash on Delivery Flow
                const fd = new FormData(this); fd.append('cartItems', JSON.stringify(cart));
                try {
                    const res = await fetch('../php/place_order.php', { method:'POST', body:fd });
                    const d = await res.json();
                    if(d.success) { alert('Order Placed!'); cart=[]; saveCart(); location.reload(); } else alert(d.message);
                } catch(e) { alert('Error'); }
            }
        });
            
            document.addEventListener('DOMContentLoaded', function() { 
    loadProducts(); 
    loadCart();
    initHeaderAvatar(); // NEW: Load avatar on startup
    
    // NEW: Listener for Image Preview
    document.getElementById('profileImageInput').addEventListener('change', function(e) {
        if(e.target.files[0]) {
            const reader = new FileReader();
            reader.onload = (e) => document.getElementById('modalProfilePreview').src = e.target.result;
            reader.readAsDataURL(e.target.files[0]);
        }
    });
});

// NEW: Function to load current user image into header
async function initHeaderAvatar() {
    try {
        const res = await fetch('../php/get_current_user.php');
        const d = await res.json();
        if(d.success && d.user.profile_image) {
            // Show Image
            document.getElementById('headerAvatarImg').src = '../' + d.user.profile_image;
            document.getElementById('headerAvatarImg').style.display = 'block';
            // Hide Initials
            document.getElementById('headerAvatarInitials').style.display = 'none';
        }
    } catch(e){}
}

// UPDATE: Update openProfileModal to load existing image into preview
async function openProfileModal() { 
    document.getElementById('profileModal').classList.add('active'); 
    try{ 
        const res=await fetch('../php/get_current_user.php'); 
        const d=await res.json(); 
        if(d.success){ 
            document.getElementById('profileFirstName').value=d.user.first_name; 
            document.getElementById('profileLastName').value=d.user.last_name; 
            document.getElementById('profileEmail').value=d.user.email; 
            document.getElementById('profilePhone').value=d.user.phone; 
            document.getElementById('profileAddress').value=d.user.address; 
            
            // NEW: Load image into modal preview
            if(d.user.profile_image) {
                document.getElementById('modalProfilePreview').src = '../' + d.user.profile_image;
            } else {
                document.getElementById('modalProfilePreview').src = `https://ui-avatars.com/api/?name=${d.user.first_name}+${d.user.last_name}`;
            }
        } 
    }catch(e){} 
}
        
    </script>
</body>
</html>