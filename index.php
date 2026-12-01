<?php
require_once 'includes/auth-check.php';

// ---- Featured Mobiles (latest 4 available) ----
$featured = mysqli_query($conn, "SELECT m.*, b.brand_name FROM mobiles m
                                  JOIN brands b ON m.brand_id = b.id
                                  WHERE m.status = 'Approved'
                                  ORDER BY m.created_at DESC LIMIT 4");

// ---- Latest Mobiles (next 8) ----
$latest = mysqli_query($conn, "SELECT m.*, b.brand_name FROM mobiles m
                                JOIN brands b ON m.brand_id = b.id
                                WHERE m.status = 'Approved'
                                ORDER BY m.created_at DESC LIMIT 8");

// ---- Brands & Categories for browsing ----
$brands = mysqli_query($conn, "SELECT * FROM brands ORDER BY brand_name");
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name");

// ---- Simple counts for the homepage statistics strip (read-only, display only) ----
$statListings = mysqli_query($conn, "SELECT COUNT(*) AS c FROM mobiles WHERE status = 'Approved'");
$statListings = $statListings ? mysqli_fetch_assoc($statListings)['c'] : 0;

$statSold = mysqli_query($conn, "SELECT COUNT(*) AS c FROM mobiles WHERE status = 'Sold'");
$statSold = $statSold ? mysqli_fetch_assoc($statSold)['c'] : 0;

$statBrands = mysqli_query($conn, "SELECT COUNT(*) AS c FROM brands");
$statBrands = $statBrands ? mysqli_fetch_assoc($statBrands)['c'] : 0;

$statUsers = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users");
$statUsers = $statUsers ? mysqli_fetch_assoc($statUsers)['c'] : 0;

$pageTitle = "Home";
include 'includes/header.php';
include 'includes/navbar.php';
showFlash();
?>

<!-- Hero Section -->
<section class="hero-section text-center">
    <div class="container">
        <span class="section-eyebrow"><i class="bi bi-shield-check"></i> Nepal's Trusted Mobile Marketplace</span>
        <h1 class="display-5 mb-3">Buy &amp; Sell Second-Hand Mobiles Easily</h1>
        <p class="lead mb-4 mx-auto" style="max-width:640px;">Verified sellers, fair prices, and a smooth way to find your next pre-owned smartphone — or give your old one a second life.</p>
        <form action="search.php" method="GET" class="row justify-content-center g-2">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control form-control-lg" placeholder="Search by brand, model...">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-light btn-lg w-100"><i class="bi bi-search"></i> Search</button>
            </div>
        </form>
        <?php if (!isLoggedIn()): ?>
            <a href="register.php" class="btn btn-outline-light mt-4"><i class="bi bi-plus-circle"></i> Start Selling Today</a>
        <?php else: ?>
            <a href="add-mobile.php" class="btn btn-outline-light mt-4"><i class="bi bi-plus-circle"></i> Post Your Mobile</a>
        <?php endif; ?>
    </div>
</section>

<!-- Statistics -->
<section class="container mt-5 mb-4">
    <div class="stats-section row g-4 reveal-stagger">
        <div class="col-6 col-md-3 stat-box">
            <div class="stat-number"><?php echo (int)$statListings; ?>+</div>
            <div class="stat-label">Active Listings</div>
        </div>
        <div class="col-6 col-md-3 stat-box">
            <div class="stat-number"><?php echo (int)$statSold; ?>+</div>
            <div class="stat-label">Phones Sold</div>
        </div>
        <div class="col-6 col-md-3 stat-box">
            <div class="stat-number"><?php echo (int)$statBrands; ?>+</div>
            <div class="stat-label">Brands Available</div>
        </div>
        <div class="col-6 col-md-3 stat-box">
            <div class="stat-number"><?php echo (int)$statUsers; ?>+</div>
            <div class="stat-label">Registered Users</div>
        </div>
    </div>
</section>

<!-- Categories -->
<section class="container my-5 text-center">
    <span class="section-eyebrow">Explore</span>
    <h3 class="mb-4">Browse by Category</h3>
    <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
        <a href="search.php?category=<?php echo $cat['id']; ?>" class="category-pill">
            <i class="bi bi-grid"></i> <?php echo htmlspecialchars($cat['category_name']); ?>
        </a>
    <?php endwhile; ?>
</section>

<!-- Featured Mobiles -->
<section class="container my-5">
    <span class="section-eyebrow">Handpicked</span>
    <h3 class="mb-4">Featured Mobiles</h3>
    <div class="row g-4">
        <?php if (mysqli_num_rows($featured) === 0): ?>
            <p class="text-muted">No mobiles listed yet. Be the first to sell!</p>
        <?php endif; ?>
        <?php while ($mobile = mysqli_fetch_assoc($featured)): ?>
            <div class="col-md-3 col-sm-6">
                <div class="card mobile-card">
                    <div class="card-badge-row">
                        <span class="badge badge-featured"><i class="bi bi-star-fill"></i> Featured</span>
                        <span class="badge <?php echo statusBadgeClass($mobile['status']); ?>"><?php echo htmlspecialchars($mobile['status']); ?></span>
                    </div>
                    <img src="uploads/<?php echo htmlspecialchars($mobile['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($mobile['title']); ?>" onerror="this.src='assets/images/default.jpg'">
                    <div class="card-body">
                        <h6 class="card-title"><?php echo htmlspecialchars($mobile['title']); ?></h6>
                        <p class="text-muted small mb-1"><?php echo htmlspecialchars($mobile['brand_name']); ?> | <?php echo htmlspecialchars($mobile['condition']); ?></p>
                        <p class="price-tag"><?php echo formatPrice($mobile['price']); ?></p>
                        <a href="mobile-details.php?id=<?php echo $mobile['id']; ?>" class="btn btn-sm btn-primary w-100">View Details</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<!-- Why Choose Remobile -->
<section class="container my-5">
    <div class="text-center mb-4">
        <span class="section-eyebrow">Why Remobile</span>
        <h3>Built for Trust and Simplicity</h3>
    </div>
    <div class="row g-4 reveal-stagger">
        <div class="col-md-3 col-sm-6">
            <div class="feature-item">
                <div class="feature-icon"><i class="bi bi-patch-check"></i></div>
                <h5>Admin-Verified Listings</h5>
                <p class="text-muted mb-0 small">Every listing is reviewed before it goes live, so buyers browse with confidence.</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="feature-item">
                <div class="feature-icon"><i class="bi bi-tags"></i></div>
                <h5>Fair Market Pricing</h5>
                <p class="text-muted mb-0 small">Compare models and conditions side by side to find honest, competitive prices.</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="feature-item">
                <div class="feature-icon"><i class="bi bi-chat-dots"></i></div>
                <h5>Direct Messaging</h5>
                <p class="text-muted mb-0 small">Chat directly with buyers or sellers to ask questions and arrange a safe handover.</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="feature-item">
                <div class="feature-icon"><i class="bi bi-lightning-charge"></i></div>
                <h5>Fast &amp; Simple</h5>
                <p class="text-muted mb-0 small">List a phone in minutes or find your next one with quick search and filters.</p>
            </div>
        </div>
    </div>
</section>

<!-- Popular Brands -->
<section class="container my-5 text-center">
    <h3 class="mb-4">Popular Brands</h3>
    <?php while ($brand = mysqli_fetch_assoc($brands)): ?>
        <a href="search.php?brand=<?php echo $brand['id']; ?>" class="category-pill">
            <i class="bi bi-phone"></i> <?php echo htmlspecialchars($brand['brand_name']); ?>
        </a>
    <?php endwhile; ?>
</section>

<!-- Latest Mobiles -->
<section class="container my-5">
    <span class="section-eyebrow">Just In</span>
    <h3 class="mb-4">Latest Listings</h3>
    <div class="row g-4">
        <?php if (mysqli_num_rows($latest) === 0): ?>
            <p class="text-muted">No listings yet.</p>
        <?php endif; ?>
        <?php while ($mobile = mysqli_fetch_assoc($latest)): ?>
            <div class="col-md-3 col-sm-6">
                <div class="card mobile-card">
                    <div class="card-badge-row">
                        <span></span>
                        <span class="badge <?php echo statusBadgeClass($mobile['status']); ?>"><?php echo htmlspecialchars($mobile['status']); ?></span>
                    </div>
                    <img src="uploads/<?php echo htmlspecialchars($mobile['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($mobile['title']); ?>" onerror="this.src='assets/images/default.jpg'">
                    <div class="card-body">
                        <h6 class="card-title"><?php echo htmlspecialchars($mobile['title']); ?></h6>
                        <p class="text-muted small mb-1"><?php echo htmlspecialchars($mobile['brand_name']); ?> | <?php echo htmlspecialchars($mobile['condition']); ?></p>
                        <p class="price-tag"><?php echo formatPrice($mobile['price']); ?></p>
                        <a href="mobile-details.php?id=<?php echo $mobile['id']; ?>" class="btn btn-sm btn-primary w-100">View Details</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<!-- Testimonials -->
<section class="container my-5">
    <div class="text-center mb-4">
        <span class="section-eyebrow">Testimonials</span>
        <h3>What Our Users Say</h3>
    </div>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card p-4 h-100">
                <p class="mb-3"><i class="bi bi-quote text-primary fs-4"></i><br>Sold my old phone within two days. Super simple process!</p>
                <strong>&mdash; Sita R.</strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 h-100">
                <p class="mb-3"><i class="bi bi-quote text-primary fs-4"></i><br>Found a great deal on an iPhone. Highly recommend ReMobile.</p>
                <strong>&mdash; Bikash T.</strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 h-100">
                <p class="mb-3"><i class="bi bi-quote text-primary fs-4"></i><br>Easy to use, and I could message the seller directly.</p>
                <strong>&mdash; Anita G.</strong>
            </div>
        </div>
    </div>
</section>

<!-- Call To Action -->
<section class="container my-5">
    <div class="cta-section">
        <h3 class="mb-2">Ready to Upgrade Your Phone?</h3>
        <p class="mb-4" style="opacity:0.9;">Sell your current phone in minutes and browse trusted listings for your next one.</p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="search.php" class="btn btn-light btn-lg"><i class="bi bi-search"></i> Browse Mobiles</a>
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-cta btn-lg"><i class="bi bi-plus-circle"></i> Start Selling</a>
            <?php else: ?>
                <a href="add-mobile.php" class="btn btn-cta btn-lg"><i class="bi bi-plus-circle"></i> Post Your Mobile</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>