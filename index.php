
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Configure your custom printed banner with instant pricing.">

    <title>Custom Banner Configurator | BannerPro</title>

    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
    <script src="assets/js/configurator.js?v=2.0" defer></script>
</head>

<body>

    <!-- Main website header -->
    <header class="site-header">
        <div class="header-container">

            <a href="./" class="brand">
                <span class="brand-icon">B</span>
                <span>Banner<span class="brand-accent">Pro</span></span>
            </a>

            <nav class="main-nav">
                <a href="#configurator" class="active">Custom Banners</a>
                <a href="#materials">Materials</a>
                <a href="#artwork">Artwork</a>
            </nav>

            <a href="admin/" class="admin-link">Admin Panel</a>

        </div>
    </header>

    <!-- Main product configurator -->
    <main class="page-container" id="configurator">

        <div class="breadcrumb">
            Products / Large Format Printing / Custom Banners
        </div>

        <section class="page-heading">
            <span class="eyebrow">CUSTOM PRINTING SOLUTIONS</span>

            <h1>Design your perfect banner.</h1>

            <p>
                Your dimensions. Your material. Your design.
                Configure your banner and get an instant price.
            </p>
        </section>

        <form id="bannerForm" enctype="multipart/form-data">

            <div class="configurator-grid">

                <!-- Left column: product preview -->
                <section class="preview-column">

                    <div class="panel preview-panel">

                        <div class="panel-heading">
                            <h2>Banner Preview</h2>
                            <span class="live-badge">Live Preview</span>
                        </div>

                        <div class="preview-stage">

                            <div class="banner-dimension-width"
                                 id="previewWidth">
                                200 cm
                            </div>

                            <div class="banner-dimension-height"
                                 id="previewHeight">
                                100 cm
                            </div>

                            <div class="banner-preview"
                                 id="bannerPreview">

                                <div class="banner-content"
                                     id="bannerContent">

                                    <span class="preview-small-text">
                                        MADE TO MAKE AN IMPACT
                                    </span>

                                    <strong>YOUR DESIGN</strong>

                                    <span class="preview-subtitle">
                                        PRINTED TO PERFECTION
                                    </span>

                                </div>

                                <img id="artworkPreview"
                                     alt="Uploaded artwork preview"
                                     hidden>

                            </div>

                        </div>

                        <div class="preview-details">
                            <span>Print area</span>
                            <strong id="previewArea">2.00 m²</strong>
                        </div>

                        <p class="helper-text">
                            Preview is illustrative and not a production proof.
                        </p>

                    </div>
<!-- Compact live pricing summary -->
<div class="panel live-price-panel">

    <div class="live-price-heading">

        <div>
            <span class="live-price-label">
                YOUR INSTANT QUOTE
            </span>

            <h2>Estimated total</h2>
        </div>

        <span class="live-badge">Live Pricing</span>

    </div>

    <div class="live-price-amount"
         id="liveTotalPrice"
         aria-live="polite">
        &mdash;
    </div>

    <div class="live-price-breakdown">

        <div>
            <span>Unit price</span>
            <strong id="liveUnitPrice">&mdash;</strong>
        </div>

        <div>
            <span>Quantity</span>
            <strong id="liveQuantity">1</strong>
        </div>

    </div>

    <p class="live-price-note">
        Your quote updates automatically as you customize your banner.
    </p>

    <a href="#orderSummary" class="review-order-link">
        Review order summary &rarr;
    </a>

</div>
                    <!-- Product benefits -->
                    <div class="benefits-grid">

                        <div class="benefit-card">
                            <span class="benefit-icon">01</span>
                            <h3>Premium Quality</h3>
                            <p>Professional large-format printing.</p>
                        </div>

                        <div class="benefit-card">
                            <span class="benefit-icon">02</span>
                            <h3>Custom Sizes</h3>
                            <p>Made to your exact dimensions.</p>
                        </div>

                        <div class="benefit-card">
                            <span class="benefit-icon">03</span>
                            <h3>Instant Pricing</h3>
                            <p>Transparent and accurate pricing.</p>
                        </div>

                    </div>

                
                </section>

                <!-- Right column: configuration options -->
                <section class="options-column">

                    <!-- Dimensions -->
                    <div class="panel">

                        <div class="section-heading">
                            <span class="step-number">01</span>
                            <div>
                                <h2>Choose your dimensions</h2>
                                <p>Enter your required banner size.</p>
                            </div>
                        </div>

                        <div class="field">
                            <label for="measurementUnit">
                                Measurement unit
                            </label>

                            <select id="measurementUnit">
                                <option value="cm">Centimeters (cm)</option>
                                <option value="m">Meters (m)</option>
                                <option value="ft">Feet (ft)</option>
                                <option value="in">Inches (in)</option>
                            </select>
                        </div>

                        <div class="dimensions-grid">

                            <div class="field">
                                <label for="width">Width</label>

                                <input type="number"
                                       id="width"
                                       name="width"
                                       value="200"
                                       step="any"
                                       min="0.01"
                                       required>
                            </div>

                            <div class="field">
                                <label for="height">Height</label>

                                <input type="number"
                                       id="height"
                                       name="height"
                                       value="100"
                                       step="any"
                                       min="0.01"
                                       required>
                            </div>

                        </div>

                        <div class="size-info" id="sizeLimits">
                            Loading available dimensions...
                        </div>

                    </div>

                    <!-- Dynamic material selection -->
                    <div class="panel" id="materials">

                        <div class="section-heading">
                            <span class="step-number">02</span>
                            <div>
                                <h2>Select your material</h2>
                                <p>Choose the best material for your banner.</p>
                            </div>
                        </div>

                        <div id="materialOptions"
                             class="material-options">
                            Loading materials...
                        </div>

                    </div>

                    <!-- Dynamic finishing selection -->
                    <div class="panel">

                        <div class="section-heading">
                            <span class="step-number">03</span>
                            <div>
                                <h2>Finishing options</h2>
                                <p>Customize how your banner is finished.</p>
                            </div>
                        </div>

                        <div id="finishingOptions"
                             class="finishing-options">
                            Loading finishing options...
                        </div>

                    </div>
<!-- Artwork upload -->
                    <div class="panel" id="artwork">

                        <div class="section-heading">
                            <span class="step-number">04</span>
                            <div>
                                <h2>Upload your artwork</h2>
                                <p>Add your design or provide instructions.</p>
                            </div>
                        </div>

                        <label class="upload-zone" id="uploadZone">

                            <input type="file"
                                   id="artworkFile"
                                   name="artwork"
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   hidden>

                            <span class="upload-icon">↑</span>

                            <strong>Drag and drop your artwork</strong>

                            <span>or click to browse files</span>

                            <small id="uploadRules">
                                PDF, JPG, PNG — Maximum 20 MB
                            </small>

                        </label>

                        <div id="fileInfo" class="file-info" hidden>
                            <span id="fileName"></span>
                            <button type="button" id="removeFile">
                                Remove
                            </button>
                        </div>

                        <div class="field">
                            <label for="artworkNotes">
                                Artwork guidelines
                            </label>

                            <textarea id="artworkNotes"
                                      name="artwork_notes"
                                      rows="4"
                                      placeholder="Tell us about your design requirements..."></textarea>
                        </div>

                    </div>
                    <!-- Customer and order details -->
                    <div class="panel">

                        <div class="section-heading">
                            <span class="step-number">05</span>
                            <div>
                                <h2>Order details</h2>
                                <p>Complete your order information.</p>
                            </div>
                        </div>

                        <div class="field">
                            <label for="jobName">Job name</label>

                            <input type="text"
                                   id="jobName"
                                   name="job_name"
                                   maxlength="255"
                                   placeholder="e.g. Grand Opening Banner"
                                   required>
                        </div>

                        <div class="field">
                            <label for="customerName">Full name</label>

                            <input type="text"
                                   id="customerName"
                                   name="customer_name"
                                   maxlength="150"
                                   autocomplete="name"
                                   required>
                        </div>

                        <div class="field">
                            <label for="customerEmail">Email address</label>

                            <input type="email"
                                   id="customerEmail"
                                   name="customer_email"
                                   maxlength="255"
                                   autocomplete="email"
                                   required>
                        </div>

                        <div class="field">
                            <label for="quantity">Quantity</label>

                            <div class="quantity-control">

                                <button type="button"
                                        id="decreaseQuantity"
                                        aria-label="Decrease quantity">
                                    −
                                </button>

                                <input type="number"
                                       id="quantity"
                                       name="quantity"
                                       value="1"
                                       min="1"
                                       max="100"
                                       step="1"
                                       required>

                                <button type="button"
                                        id="increaseQuantity"
                                        aria-label="Increase quantity">
                                    +
                                </button>

                            </div>
                        </div>

                    </div>

                    <!-- Live pricing summary -->
                    <div class="panel pricing-panel" id="orderSummary">

                        <div class="panel-heading">
                            <h2>Order Summary</h2>
                            <span class="live-badge">Instant Quote</span>
                        </div>

                        <div class="price-row">
                            <span>Print area per banner</span>
                            <strong id="summaryArea">—</strong>
                        </div>

                        <div class="price-row">
                            <span>Material rate</span>
                            <strong id="summaryRate">—</strong>
                        </div>

                        <div class="price-row">
                            <span>Material cost per banner</span>
                            <strong id="summaryMaterial">—</strong>
                        </div>

                        <div class="price-row">
                            <span>Finishing per banner</span>
                            <strong id="summaryFinishing">—</strong>
                        </div>

                        <div class="price-row">
                            <span>Unit price</span>
                            <strong id="summaryUnitPrice">—</strong>
                        </div>

                        <div class="price-row">
                            <span>Quantity</span>
                            <strong id="summaryQuantity">1</strong>
                        </div>

                        <div class="total-row">
                            <div>
                                <span>Estimated total</span>
                                <small>Excludes shipping and taxes</small>
                            </div>

                            <strong id="totalPrice">—</strong>
                        </div>

                        <div id="formMessage"
                             class="form-message"
                             role="status"
                             aria-live="polite"
                             hidden>
                        </div>

                        <button type="submit"
                                id="submitOrder"
                                class="primary-button"
                                disabled>
                            Submit Order &rarr;
                        </button>

                        <p class="secure-note">
                            Your artwork and order details are kept private.
                        </p>

                    </div>

                </section>

            </div>

        </form>

    </main>

    <!-- Website footer -->
    <footer class="site-footer">
        <div class="footer-container">
            <strong>BannerPro</strong>
            <span>Professional Custom Printing Solutions</span>
            <span>© 2026 BannerPro</span>
        </div>
    </footer>

</body>
</html>
