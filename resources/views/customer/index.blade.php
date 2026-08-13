<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HIGH STREAK</title>
  @include('partials.favicon')
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/customer.css') }}">

</head>

<body>

<div class="toast-container" id="toastContainer"></div>

<!-- PAGE: LANDING -->
<section id="page-landing" class="page active">
  <div class="landing-wrapper">
    <nav class="landing-nav">
      <a class="brand-logo brand-logo-light" href="#"><span class="accent">HIGH</span>&nbsp;STREAK</a>
      <button class="btn btn-ghost btn-sm landing-nav-cta" onclick="goToPage('page-order-type')">
        Start Order <i class="fas fa-arrow-right"></i>
      </button>
    </nav>
    <div class="landing-content landing-showcase">
      <div class="landing-text">
        <div class="landing-tagline landing-tagline-modern"><i class="fas fa-fire-flame-curved"></i> Fast, fresh, made for your queue</div>
        <h1 class="landing-title">Order bold comfort food without the counter wait.</h1>
        <p class="landing-desc landing-desc-modern">
          HIGH STREAK brings burgers, rice meals, chicken favorites, drinks, and desserts into a cleaner self-ordering flow. Choose dine in or take out, review your cart, and get your queue number in seconds.
        </p>
        <div class="landing-actions">
          <button class="btn btn-yellow btn-getstarted" onclick="goToPage('page-order-type')">
            Start Your Order <i class="fas fa-arrow-right"></i>
          </button>
          <a class="landing-secondary-link" href="#landing-favorites">
            View Favorites <i class="fas fa-chevron-down"></i>
          </a>
        </div>
        <div class="landing-trust-row" aria-label="HIGH STREAK service highlights">
          <div>
            <strong>Queue-ready</strong>
            <span>Clear order confirmation</span>
          </div>
          <div>
            <strong>Dine in or take out</strong>
            <span>Built around your visit</span>
          </div>
          <div>
            <strong>Fresh picks</strong>
            <span>Best sellers up front</span>
          </div>
        </div>
      </div>
      <div class="landing-hero">
        <div class="order-preview-panel">
          <div class="preview-panel-head">
            <div>
              <span>Customer Flow</span>
              <strong>Simple ordering, clear queue</strong>
            </div>
            <div class="preview-status">Live Menu</div>
          </div>

          <div class="preview-ticket-card">
            <div class="preview-ticket-number">#{{ $nextQueueNumber ?? '001' }}</div>
            <div>
              <span>Next queue number if you order now</span>
              <strong>Confirm your order, then use your assigned number for pickup or dine-in service.</strong>
            </div>
          </div>

          <div class="preview-flow-list" aria-label="HIGH STREAK ordering steps">
            <div class="preview-flow-item active">
              <i class="fas fa-utensils"></i>
              <div><strong>Choose service type</strong><span>Dine in or take out</span></div>
            </div>
            <div class="preview-flow-item">
              <i class="fas fa-magnifying-glass"></i>
              <div><strong>Browse with confidence</strong><span>Categories, search, and best sellers</span></div>
            </div>
            <div class="preview-flow-item">
              <i class="fas fa-basket-shopping"></i>
              <div><strong>Review the cart</strong><span>Quantities, payment method, and total</span></div>
            </div>
            <div class="preview-flow-item">
              <i class="fas fa-clock"></i>
              <div><strong>Follow your order</strong><span>Confirmation and queue details</span></div>
            </div>
          </div>

          <div class="preview-fact-grid">
            <div><strong>No account needed</strong><span>Start ordering immediately</span></div>
            <div><strong>Stock-aware menu</strong><span>Unavailable items are blocked</span></div>
            <div><strong>Clear checkout</strong><span>Review before confirming</span></div>
            <div><strong>Fast handoff</strong><span>Designed for counter operations</span></div>
          </div>
        </div>
      </div>
    </div>
    <div class="landing-features" aria-label="Why customers choose HIGH STREAK">
      <div class="feature-pill"><i class="fas fa-fire"></i> Freshly prepared favorites</div>
      <div class="feature-pill"><i class="fas fa-search"></i> Searchable menu</div>
      <div class="feature-pill"><i class="fas fa-utensils"></i> Dine in and take out</div>
      <div class="feature-pill"><i class="fas fa-boxes-stacked"></i> Stock-aware ordering</div>
    </div>

    <div class="landing-inner" id="landing-favorites">
      @include('customer.partials.customer-favorites-carousel', [
        'products' => $products,
        'categories' => $categories,
      ])

      <section class="landing-process" aria-labelledby="landingProcessTitle">
        <div class="landing-process-copy">
          <span class="landing-section-kicker">How It Works</span>
          <h2 id="landingProcessTitle">Designed for smooth food ordering from first tap to pickup.</h2>
          <p>HIGH STREAK keeps the customer journey direct: select your service type, build your meal, confirm payment details, and follow your queue number after checkout.</p>
        </div>
        <div class="landing-process-grid">
          <div class="process-step">
            <span>01</span>
            <i class="fas fa-chair"></i>
            <h3>Choose service</h3>
            <p>Start with dine in or take out so the order is handled correctly.</p>
          </div>
          <div class="process-step">
            <span>02</span>
            <i class="fas fa-burger"></i>
            <h3>Build your meal</h3>
            <p>Browse categories, search items, and review everything in your cart.</p>
          </div>
          <div class="process-step">
            <span>03</span>
            <i class="fas fa-ticket"></i>
            <h3>Get queued</h3>
            <p>Confirm the order and receive your queue number for preparation.</p>
          </div>
        </div>
      </section>

      <section class="landing-final-cta" aria-label="Start your HIGH STREAK order">
        <div>
          <span class="landing-section-kicker">Ready To Order</span>
          <h2>Cravings move faster when the menu is this clear.</h2>
        </div>
        <button class="btn btn-yellow" onclick="goToPage('page-order-type')">
          Start Ordering <i class="fas fa-arrow-right"></i>
        </button>
      </section>
    </div>
  </div>
</section>

<!-- PAGE: ORDER TYPE -->
<section id="page-order-type" class="page">
  <div class="ot-wrapper">
    <nav class="page-nav">
      <a class="brand-logo" href="#" onclick="goToPage('page-landing');return false;"><span class="accent">HIGH</span>&nbsp;STREAK</a>
      <button class="btn btn-outline btn-sm" onclick="goToPage('page-landing')"><i class="fas fa-arrow-left"></i> Back</button>
    </nav>
    <div class="ot-content">
      <div class="ot-header">
        <h2>How would you like<br>your order?</h2>
        <p>Choose your preferred dining experience</p>
      </div>
      <div class="ot-cards">
        <button class="ot-card" onclick="selectOrderType('Dine In')">
          <div class="ot-icon"><i class="fas fa-utensils"></i></div>
          <h3>Dine In</h3>
          <p>Enjoy your meal at our restaurant</p>
          <div class="ot-arrow"><i class="fas fa-arrow-right"></i></div>
        </button>
        <button class="ot-card" onclick="selectOrderType('Take Out')">
          <div class="ot-icon ot-icon-alt"><i class="fas fa-bag-shopping"></i></div>
          <h3>Take Out</h3>
          <p>Pack it up and take it with you</p>
          <div class="ot-arrow"><i class="fas fa-arrow-right"></i></div>
        </button>
      </div>
    </div>
  </div>
</section>

<!-- PAGE: MENU -->
<section id="page-menu" class="page">
  <div class="menu-layout">
    <aside class="menu-sidebar">
      <div class="sidebar-brand">
        <a class="brand-logo" href="#" style="font-size:1.2rem;" onclick="goToPage('page-landing');return false;"><span class="accent">HIGH</span>&nbsp;STREAK</a>
      </div>
      <div class="sidebar-type" id="sidebarType"><i class="fas fa-utensils"></i> <span>Dine In</span></div>
      <nav class="sidebar-cats" id="sidebarCats"></nav>
      <div class="sidebar-bottom">
        <button class="btn btn-outline btn-sm" style="width:100%" onclick="goToPage('page-order-type')"><i class="fas fa-arrow-left"></i> Change Order</button>
      </div>
    </aside>
    <main class="menu-main">
      <header class="menu-topbar">
        <div class="topbar-left"><h2 id="catTitle">All Items</h2></div>
        <div class="topbar-right">
          <div class="search-box"><i class="fas fa-search"></i><input type="text" placeholder="Search menu..." id="menuSearch" oninput="filterMenu()"></div>
        </div>
      </header>
      <div id="bestsellerSection" class="menu-section">
        <div class="sec-title"><i class="fas fa-star"></i><h3>Best Sellers</h3></div>
        <div class="menu-grid" id="bestsellerGrid"></div>
      </div>
      <div class="menu-section">
        <div class="sec-title" id="allItemsLabel"><i class="fas fa-utensils"></i><h3>All Items</h3></div>
        <div class="menu-grid" id="menuGrid"></div>
        <div class="hidden" id="menuEmpty" style="text-align:center;padding:40px;color:#bbb"><i class="fas fa-search" style="font-size:2rem;margin-bottom:10px;display:block"></i><p>No items found</p></div>
      </div>
    </main>
    <aside class="cart-panel">
      <div class="cart-head">
        <h3><i class="fas fa-shopping-cart"></i> Your Order</h3>
      </div>
      <div class="cart-body" id="cartBody">
        <div class="cart-empty"><i class="fas fa-basket-shopping"></i><p>Your cart is empty</p><span>Start adding delicious items!</span></div>
      </div>
      <div class="cart-foot">
        <div class="cart-totals">
          <div class="cart-row"><span>Subtotal</span><span id="cartSubtotal">₱0</span></div>
          <div class="cart-row total-row"><span>Total</span><span id="cartTotal">₱0</span></div>
        </div>
        <button class="btn btn-primary btn-block btn-lg" id="checkoutBtn" onclick="goToPage('page-checkout');populateCheckout()" disabled><i class="fas fa-receipt"></i> Checkout</button>
      </div>
    </aside>
  </div>
</section>

<!-- PAGE: CHECKOUT -->
<section id="page-checkout" class="page">
  <div class="checkout-wrap">
    <nav class="page-nav">
      <a class="brand-logo" href="#" onclick="goToPage('page-landing');return false;"><span class="accent">HIGH</span>&nbsp;STREAK</a>
      <button class="btn btn-outline btn-sm" onclick="goToPage('page-menu')"><i class="fas fa-arrow-left"></i> Back to Menu</button>
    </nav>
    <div class="checkout-inner">
      <div class="steps-bar">
        <div class="stp active"><span>1</span> Menu</div><div class="stp-line active"></div>
        <div class="stp active"><span>2</span> Payment</div><div class="stp-line"></div>
        <div class="stp"><span>3</span> Confirm</div>
      </div>
      <div class="checkout-grid">
        <div class="checkout-left">
          <h2><i class="fas fa-credit-card"></i> Payment Method</h2>
          <p class="text-muted" style="margin-top:4px">Choose how you'd like to pay</p>
          <div class="pay-options">
            <label class="pay-card">
              <input type="radio" name="payment" value="Cash" checked onchange="selectPayment('Cash')">
              <div class="pay-inner">
                <div class="pay-icon cash"><i class="fas fa-money-bill-wave"></i></div>
                <div class="pay-info"><h4>Cash</h4><p>Pay at the counter when your order is ready</p></div>
                <div class="pay-check"><i class="fas fa-check-circle"></i></div>
              </div>
            </label>
            <label class="pay-card">
              <input type="radio" name="payment" value="Cashless" onchange="selectPayment('Cashless')">
              <div class="pay-inner">
                <div class="pay-icon digital"><i class="fas fa-qrcode"></i></div>
                <div class="pay-info"><h4>Cashless</h4><p>Scan QR code or use digital wallet</p></div>
                <div class="pay-check"><i class="fas fa-check-circle"></i></div>
              </div>
            </label>
          </div>
          <div class="qr-section hidden" id="qrSection">
            <div class="qr-box-wrap"><i class="fas fa-qrcode"></i><p>Scan this QR code to pay</p><div class="qr-visual"><div class="qr-pattern"></div></div><span style="font-size:.8rem;color:#999">GCash • Maya • PayPal</span></div>
            <div class="form-group mt-3">
              <label style="display:block;font-weight:600;font-size:.82rem;margin-bottom:5px;color:#444">Payment Reference Number</label>
              <input type="text" style="width:100%;padding:10px 14px;border:2px solid #e5e7eb;border-radius:8px;font-family:'Inter',sans-serif;font-size:.9rem;outline:none;" id="paymentReference" placeholder="Enter wallet/reference number after payment">
            </div>
          </div>
          <div class="form-group mt-3">
            <label style="display:block;font-weight:600;font-size:.82rem;margin-bottom:5px;color:#444">Customer Name (Optional)</label>
            <input type="text" style="width:100%;padding:10px 14px;border:2px solid #e5e7eb;border-radius:8px;font-family:'Inter',sans-serif;font-size:.9rem;outline:none;" id="customerName" placeholder="Enter your name">
          </div>
        </div>
        <div class="checkout-right">
          <div class="summary-card">
            <h3><i class="fas fa-receipt"></i> Order Summary</h3>
            <div class="summary-type" id="summaryType"><i class="fas fa-utensils"></i> Dine In</div>
            <div class="summary-list" id="summaryItems"></div>
            <div class="summary-sep"></div>
            <div class="summary-total-row"><span>Total</span><span id="summaryTotal">₱0</span></div>
            <button class="btn btn-primary btn-block btn-lg mt-3" onclick="goToPage('page-review');populateReview()">Review Order <i class="fas fa-arrow-right"></i></button>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- PAGE: REVIEW -->
<section id="page-review" class="page">
  <div class="review-wrap">
    <nav class="page-nav">
      <a class="brand-logo" href="#" onclick="goToPage('page-landing');return false;"><span class="accent">HIGH</span>&nbsp;STREAK</a>
      <button class="btn btn-outline btn-sm" onclick="goToPage('page-checkout')"><i class="fas fa-arrow-left"></i> Back</button>
    </nav>
    <div class="review-inner">
      <div class="steps-bar">
        <div class="stp active"><span>1</span> Menu</div><div class="stp-line active"></div>
        <div class="stp active"><span>2</span> Payment</div><div class="stp-line active"></div>
        <div class="stp active"><span>3</span> Confirm</div>
      </div>
      <div class="review-card">
        <div class="review-head">
          <i class="fas fa-clipboard-list"></i>
          <h2>Review Your Order</h2>
          <p>Please confirm everything looks correct</p>
        </div>
        <div class="review-meta">
          <div class="rmeta"><i class="fas fa-utensils"></i><div><small>Order Type</small><strong id="revType">Dine In</strong></div></div>
          <div class="rmeta"><i class="fas fa-wallet"></i><div><small>Payment</small><strong id="revPay">Cash</strong></div></div>
          <div class="rmeta"><i class="fas fa-user"></i><div><small>Customer</small><strong id="revName">Guest</strong></div></div>
        </div>
        <div class="review-items" id="reviewItems"></div>
        <div class="review-total-bar"><span>Total Payment</span><span class="review-amount" id="revTotal">₱0</span></div>
        <div class="review-actions">
          <button class="btn btn-outline btn-lg" onclick="goToPage('page-checkout')"><i class="fas fa-arrow-left"></i> Back</button>
          <button class="btn btn-primary btn-lg" onclick="confirmOrder()"><i class="fas fa-check"></i> Confirm Order</button>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- PAGE: SUCCESS -->
<section id="page-success" class="page">
  <div class="success-wrap">
    <div class="success-box">
      <div class="success-circle"><i class="fas fa-check"></i></div>
      <h1>Order Confirmed</h1>
      <p class="success-sub">Thank you for choosing HIGH STREAK</p>
      <div class="queue-box">
        <small>YOUR QUEUE NUMBER</small>
        <div class="queue-num" id="queueNumber">#001</div>
      </div>
      <div class="success-info">
        <div class="sinfo"><i class="fas fa-clock"></i><small>Estimated Wait</small><strong id="estWait">5-10 min</strong></div>
        <div class="sinfo"><i class="fas fa-wallet"></i><small>Payment</small><strong id="successPay">Cash</strong></div>
        <div class="sinfo"><i class="fas fa-peso-sign"></i><small>Total</small><strong id="successTotal">₱0</strong></div>
      </div>
      <div class="success-msg"><i class="fas fa-bell"></i><p>We'll notify you when your order is ready! Track it live on your device.</p></div>
      <a class="btn btn-primary btn-lg btn-block" style="margin-bottom:12px" id="trackOrderLink" href="#" aria-disabled="true"><i class="fas fa-satellite-dish"></i> Track My Order</a>
      <button class="btn btn-yellow btn-lg btn-block" onclick="newOrder()"><i class="fas fa-plus"></i> New Order</button>
    </div>
  </div>
</section>


    <script>
        const DB_PRODUCTS = @json($products);
        const DB_CATEGORIES = @json($categories);
    </script>
    <script src="{{ asset('js/customer.js') }}"></script>

</body>
</html>
