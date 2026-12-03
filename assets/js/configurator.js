
"use strict";

// =========================================
// 01. Application state
// =========================================

const state = {
    catalog: null,
    materialId: null,
    unit: "cm",
    artwork: null,
    artworkUrl: null,
    pricing: null,
    pricingTimer: null,
    requestController: null,
    requestVersion: 0,

// Prevent duplicate order submissions.
isSubmitting: false
};

// Convert supported measurement units to centimeters.
const unitFactors = {
    cm: 1,
    m: 100,
    ft: 30.48,
    in: 2.54
};

// =========================================
// 02. DOM references
// =========================================

const $ = (id) => document.getElementById(id);

const elements = {
    form: $("bannerForm"),
    width: $("width"),
    height: $("height"),
    unit: $("measurementUnit"),
    quantity: $("quantity"),
    materials: $("materialOptions"),
    finishings: $("finishingOptions"),
    sizeLimits: $("sizeLimits"),
    banner: $("bannerPreview"),
    bannerContent: $("bannerContent"),
    previewWidth: $("previewWidth"),
    previewHeight: $("previewHeight"),
    previewArea: $("previewArea"),
    artworkFile: $("artworkFile"),
    artworkPreview: $("artworkPreview"),
    uploadZone: $("uploadZone"),
    uploadRules: $("uploadRules"),
    fileInfo: $("fileInfo"),
    fileName: $("fileName"),
    message: $("formMessage"),
    submit: $("submitOrder")
};

// =========================================
// 03. Utility functions
// =========================================

// Format prices using the configured currency.
function formatMoney(value) {
    return new Intl.NumberFormat("en-US", {
        style: "currency",
        currency: state.catalog?.settings.currency || "USD"
    }).format(Number(value));
}

// Format dimensions without unnecessary decimals.
function formatNumber(value) {
    return Number(Number(value).toFixed(4)).toString();
}

// Display user feedback.
function showMessage(message, type = "error") {
    elements.message.textContent = message;
    elements.message.className = `form-message ${type}`;
    elements.message.hidden = false;
}

// Hide previous feedback.
function clearMessage() {
    elements.message.hidden = true;
    elements.message.textContent = "";
}

// Safely create DOM elements using text content.
function createElement(tag, className, text = "") {
    const element = document.createElement(tag);

    if (className) {
        element.className = className;
    }

    element.textContent = text;

    return element;
}

// Return the currently selected material.
function getSelectedMaterial() {
    return state.catalog?.materials.find(
        material => material.id === state.materialId
    );
}

// Convert entered dimensions to centimeters.
function getDimensions() {
    const factor = unitFactors[state.unit];

    return {
        width: Math.round(
            Number(elements.width.value) * factor * 100
        ) / 100,

        height: Math.round(
            Number(elements.height.value) * factor * 100
        ) / 100
    };
}

// Return selected finishing IDs.
function getSelectedFinishings() {
    return Array.from(
        elements.finishings.querySelectorAll(
            'input[type="checkbox"]:checked'
        )
    ).map(input => Number(input.value));
}

// =========================================
// 04. Load product catalog
// =========================================

async function loadCatalog() {
    try {
        const response = await fetch("api/catalog.php", {
            cache: "no-store"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "Unable to load catalog."
            );
        }

        state.catalog = result.data;

        if (!state.catalog.materials.length) {
            throw new Error(
                "No banner materials are currently available."
            );
        }

        state.materialId = state.catalog.materials[0].id;

        renderMaterials();
        renderFinishings();
        configureSettings();
        updateSizeLimits();
        updatePreview();
        schedulePricing();

    } catch (error) {
        elements.materials.textContent =
            "Unable to load materials.";

        elements.finishings.textContent =
            "Unable to load finishing options.";

        showMessage(error.message);
    }
}

// =========================================
// 05. Render material options
// =========================================

function renderMaterials() {
    elements.materials.replaceChildren();

    state.catalog.materials.forEach(material => {
        const label = createElement(
            "label",
            "material-option"
        );

        const input = document.createElement("input");

        input.type = "radio";
        input.name = "material_id";
        input.value = material.id;
        input.checked = material.id === state.materialId;

        const content = createElement(
            "div",
            "option-content"
        );

        content.append(
            createElement(
                "span",
                "option-name",
                material.name
            ),
            createElement(
                "span",
                "option-description",
                material.description || ""
            )
        );

        const price = createElement(
            "span",
            "option-price",
            `${formatMoney(material.price_per_sqm)} / m²`
        );

        input.addEventListener("change", () => {
            state.materialId = Number(input.value);

            updateSizeLimits();
            schedulePricing();
        });

        label.append(input, content, price);

        elements.materials.append(label);
    });
}

// =========================================
// 06. Render finishing options
// =========================================

function renderFinishings() {
    elements.finishings.replaceChildren();

    if (!state.catalog.finishings.length) {
        elements.finishings.textContent =
            "No additional finishing options available.";

        return;
    }

    state.catalog.finishings.forEach(finishing => {
        const label = createElement(
            "label",
            "finishing-option"
        );

        const input = document.createElement("input");

        input.type = "checkbox";
        input.name = "finishing_ids[]";
        input.value = finishing.id;

        const content = createElement(
            "div",
            "option-content"
        );

        content.append(
            createElement(
                "span",
                "option-name",
                finishing.name
            ),
            createElement(
                "span",
                "option-description",
                finishing.description || ""
            )
        );

        let suffix = "";

        if (finishing.pricing_type === "per_sqm") {
            suffix = " / m²";
        }

        if (finishing.pricing_type === "per_linear_meter") {
            suffix = " / m perimeter";
        }

        const price = createElement(
            "span",
            "option-price",
            `+${formatMoney(finishing.price)}${suffix}`
        );

        input.addEventListener("change", schedulePricing);

        label.append(input, content, price);

        elements.finishings.append(label);
    });
}

// =========================================
// 07. Configure application settings
// =========================================

function configureSettings() {
    const settings = state.catalog.settings;

    elements.quantity.max = settings.max_quantity;

    elements.artworkFile.accept =
        settings.allowed_extensions
            .map(extension => `.${extension}`)
            .join(",");

    elements.uploadRules.textContent =
        `${settings.allowed_extensions.join(", ").toUpperCase()}`
        + ` — Maximum ${settings.max_upload_size_mb} MB`;
}

// =========================================
// 08. Measurement and size limits
// =========================================

function updateSizeLimits() {
    const material = getSelectedMaterial();

    if (!material) {
        return;
    }

    const factor = unitFactors[state.unit];

    elements.width.min = material.min_width_cm / factor;
    elements.width.max = material.max_width_cm / factor;

    elements.height.min = material.min_height_cm / factor;
    elements.height.max = material.max_height_cm / factor;

    elements.sizeLimits.textContent =
        `Allowed width: `
        + `${formatNumber(material.min_width_cm / factor)}–`
        + `${formatNumber(material.max_width_cm / factor)} ${state.unit}`
        + ` | Height: `
        + `${formatNumber(material.min_height_cm / factor)}–`
        + `${formatNumber(material.max_height_cm / factor)} ${state.unit}`;
}

// Preserve physical dimensions when changing units.
function changeMeasurementUnit() {
    const previousFactor = unitFactors[state.unit];
    const newUnit = elements.unit.value;
    const newFactor = unitFactors[newUnit];

    if (elements.width.value !== "") {
        elements.width.value = formatNumber(
            Number(elements.width.value)
            * previousFactor / newFactor
        );
    }

    if (elements.height.value !== "") {
        elements.height.value = formatNumber(
            Number(elements.height.value)
            * previousFactor / newFactor
        );
    }

    state.unit = newUnit;

    updateSizeLimits();
    updatePreview();
    schedulePricing();
}

// =========================================
// 09. Interactive banner preview
// =========================================

function updatePreview() {
    const dimensions = getDimensions();

    const width = dimensions.width;
    const height = dimensions.height;

    elements.previewWidth.textContent =
        `${elements.width.value || "0"} ${state.unit}`;

    elements.previewHeight.textContent =
        `${elements.height.value || "0"} ${state.unit}`;

    if (
        !Number.isFinite(width) ||
        !Number.isFinite(height) ||
        width <= 0 ||
        height <= 0
    ) {
        elements.previewArea.textContent = "—";
        return;
    }

    const area = width * height / 10000;

    elements.previewArea.textContent =
        `${area.toFixed(2)} m²`;

    const stage = elements.banner.parentElement;

    const styles = getComputedStyle(stage);

    const availableWidth =
        stage.clientWidth
        - parseFloat(styles.paddingLeft)
        - parseFloat(styles.paddingRight);

    const maxWidth = Math.max(
        1,
        Math.min(460, availableWidth)
    );

    const maxHeight = 250;

    const scale = Math.min(
        maxWidth / width,
        maxHeight / height
    );

    elements.banner.style.width =
        `${width * scale}px`;

    elements.banner.style.height =
        `${height * scale}px`;
}

// =========================================
// 10. Validate configuration
// =========================================

function validateConfiguration() {
    const material = getSelectedMaterial();

    if (!material) {
        throw new Error("Please select a material.");
    }

    const { width, height } = getDimensions();

    const quantity = Number(elements.quantity.value);

    if (
        !Number.isFinite(width) ||
        !Number.isFinite(height) ||
        width <= 0 ||
        height <= 0
    ) {
        throw new Error("Enter valid banner dimensions.");
    }

    if (
        width < material.min_width_cm ||
        width > material.max_width_cm
    ) {
        throw new Error(
            "Width is outside the allowed range."
        );
    }

    if (
        height < material.min_height_cm ||
        height > material.max_height_cm
    ) {
        throw new Error(
            "Height is outside the allowed range."
        );
    }

    if (
        !Number.isInteger(quantity) ||
        quantity < 1 ||
        quantity > state.catalog.settings.max_quantity
    ) {
        throw new Error("Please enter a valid quantity.");
    }

    return {
        material_id: state.materialId,
        width,
        height,
        quantity,
        finishing_ids: getSelectedFinishings()
    };
}

// =========================================
// 11. Real-time pricing engine
// =========================================

// Clear stale prices when configuration changes.
function resetPricing() {
    state.pricing = null;

    [
    "summaryArea",
    "summaryRate",
    "summaryMaterial",
    "summaryFinishing",
    "summaryUnitPrice",
    "summaryQuantity",
    "totalPrice",
    "liveTotalPrice",
    "liveUnitPrice",
    "liveQuantity"
].forEach(id => {
        $(id).textContent = "—";
    });

    elements.submit.disabled = true;
}

// Debounce requests and cancel outdated calculations.
function schedulePricing() {
    clearTimeout(state.pricingTimer);

    state.requestController?.abort();
    state.requestVersion++;

    resetPricing();

    if (!state.catalog) {
        return;
    }

    const version = state.requestVersion;

    state.pricingTimer = setTimeout(
        () => calculatePrice(version),
        180
    );
}

// Request the authoritative price from the PHP backend.
async function calculatePrice(version) {
    if (version !== state.requestVersion) {
        return;
    }

    clearMessage();

    try {
        const payload = validateConfiguration();

        const controller = new AbortController();

        state.requestController = controller;

        $("totalPrice").textContent = "Calculating...";
// Display the calculation status in the live quote panel.
$("liveTotalPrice").textContent = "Calculating...";
        const response = await fetch("api/pricing.php", {
            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify(payload),

            signal: controller.signal
        });

        const result = await response.json();

        if (version !== state.requestVersion) {
            return;
        }

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "Unable to calculate price."
            );
        }

        state.pricing = result.data;

        renderPricing(result.data);

    } catch (error) {
        if (
            error.name === "AbortError" ||
            version !== state.requestVersion
        ) {
            return;
        }

        resetPricing();

        showMessage(error.message);
    }
}

// Display the verified pricing breakdown.
function renderPricing(pricing) {
    $("summaryArea").textContent =
        `${Number(pricing.area_sqm).toFixed(2)} m²`;

    $("summaryRate").textContent =
        `${formatMoney(pricing.material_rate)} / m²`;

    $("summaryMaterial").textContent =
        formatMoney(pricing.material_cost);

    $("summaryFinishing").textContent =
        formatMoney(pricing.finishing_cost);

    $("summaryUnitPrice").textContent =
        formatMoney(pricing.unit_price);

    $("summaryQuantity").textContent =
        pricing.quantity;

    $("totalPrice").textContent =
        formatMoney(pricing.total_price);
// Synchronize the compact live quote with the verified price.
$("liveTotalPrice").textContent =
    formatMoney(pricing.total_price);

$("liveUnitPrice").textContent =
    formatMoney(pricing.unit_price);

$("liveQuantity").textContent =
    pricing.quantity;
// Enable order submission after successful price calculation.
elements.submit.disabled = state.isSubmitting;

// Restore the checkout label for a new configuration.
if (!state.isSubmitting) {
    elements.submit.textContent = "Submit Order →";
}
}

// =========================================
// 12. Artwork file validation and preview
// =========================================

function clearArtwork() {
    state.artwork = null;

    elements.artworkFile.value = "";

    if (state.artworkUrl) {
        URL.revokeObjectURL(state.artworkUrl);

        state.artworkUrl = null;
    }

    elements.artworkPreview.removeAttribute("src");
    elements.artworkPreview.hidden = true;

    elements.bannerContent.hidden = false;

    elements.fileInfo.hidden = true;
    elements.fileName.textContent = "";
}

// Validate file size and extension before preview.
function handleArtwork(file) {
    clearArtwork();

    if (!file || !state.catalog) {
        return;
    }

    const settings = state.catalog.settings;

    const extension =
        file.name.split(".").pop().toLowerCase();

    if (!settings.allowed_extensions.includes(extension)) {
        showMessage(
            "Unsupported artwork file format."
        );

        return;
    }

    const maxBytes =
        settings.max_upload_size_mb * 1024 * 1024;

    if (file.size > maxBytes || file.size === 0) {
        showMessage(
            `Artwork must be between 1 byte and `
            + `${settings.max_upload_size_mb} MB.`
        );

        return;
    }

    state.artwork = file;

    elements.fileName.textContent =
        `${file.name} — `
        + `${(file.size / 1024 / 1024).toFixed(2)} MB`;

    elements.fileInfo.hidden = false;

    // Preview supported raster images locally.
    if (["jpg", "jpeg", "png"].includes(extension)) {
        state.artworkUrl = URL.createObjectURL(file);

        elements.artworkPreview.src = state.artworkUrl;

        elements.artworkPreview.hidden = false;
        elements.bannerContent.hidden = true;
    }

    showMessage(
        "Artwork selected successfully. "
        + "It has not been uploaded to the server yet.",
        "success"
    );
}

// =========================================
// 13. Quantity controls
// =========================================

function changeQuantity(amount) {
    if (!state.catalog) {
        return;
    }

    const current = Number(elements.quantity.value) || 1;

    const max = state.catalog.settings.max_quantity;

    elements.quantity.value = Math.min(
        max,
        Math.max(1, current + amount)
    );

    schedulePricing();
}

// =========================================
// Order submission
// =========================================

async function submitBannerOrder(event) {
    event.preventDefault();

    // Prevent duplicate submissions.
    if (state.isSubmitting) {
        return;
    }

    clearMessage();

    let controls = [];
    let orderCreated = false;

    try {
        // Require a successfully calculated price.
        if (!state.pricing) {
            throw new Error(
                "Please calculate your banner price first."
            );
        }

        // Validate the current banner configuration.
        const configuration = validateConfiguration();

        // Validate required customer fields.
        if (!elements.form.reportValidity()) {
            return;
        }

        const jobName = $("jobName").value.trim();
        const customerName = $("customerName").value.trim();
        const customerEmail = $("customerEmail").value.trim();
        const artworkNotes = $("artworkNotes").value.trim();

        if (!jobName || !customerName || !customerEmail) {
            throw new Error(
                "Please complete all required order details."
            );
        }

        // Require artwork or written design instructions.
        if (!state.artwork && !artworkNotes) {
            throw new Error(
                "Please upload artwork or provide design instructions."
            );
        }

        // Build multipart form data for the PHP order API.
        const formData = new FormData();

        formData.append("job_name", jobName);
        formData.append("customer_name", customerName);
        formData.append("customer_email", customerEmail);

        formData.append(
            "material_id",
            String(configuration.material_id)
        );

        // Always submit dimensions in centimeters.
        formData.append(
            "width",
            String(configuration.width)
        );

        formData.append(
            "height",
            String(configuration.height)
        );

        formData.append(
            "quantity",
            String(configuration.quantity)
        );

        formData.append("artwork_notes", artworkNotes);

        // Append all selected finishing options.
        configuration.finishing_ids.forEach(id => {
            formData.append(
                "finishing_ids[]",
                String(id)
            );
        });

        // Append the selected artwork file when available.
        if (state.artwork) {
            formData.append(
                "artwork",
                state.artwork,
                state.artwork.name
            );
        }

        // Lock the form while the request is being processed.
        state.isSubmitting = true;

        controls = Array.from(
            elements.form.querySelectorAll(
                "input, select, textarea, button"
            )
        ).map(control => ({
            element: control,
            disabled: control.disabled
        }));

        controls.forEach(control => {
            control.element.disabled = true;
        });

        elements.submit.textContent = "Submitting order...";

        showMessage(
            "Please wait while your order is being processed.",
            "info"
        );

        // Send the order and artwork to the backend.
        const response = await fetch("api/orders.php", {
            method: "POST",
            body: formData
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "Unable to submit your order."
            );
        }

        orderCreated = true;

        const order = result.data;

        // Format the final server-calculated order total.
        const finalTotal = new Intl.NumberFormat("en-US", {
            style: "currency",
            currency: order.currency
        }).format(Number(order.total_price));

        // Display the authoritative final order total.
        $("totalPrice").textContent = finalTotal;
// Synchronize the live quote with the final order price.
$("liveTotalPrice").textContent = finalTotal;

$("liveUnitPrice").textContent =
    new Intl.NumberFormat("en-US", {
        style: "currency",
        currency: order.currency
    }).format(Number(order.unit_price));

$("liveQuantity").textContent = order.quantity;
        // Display the order confirmation and reference number.
        showMessage(
            `Order submitted successfully! `
            + `Order number: ${order.order_number}. `
            + `Total: ${finalTotal}. `
            + `Status: ${order.status}.`,
            "success"
        );

        // Clear customer details after successful submission.
        $("jobName").value = "";
        $("customerName").value = "";
        $("customerEmail").value = "";
        $("artworkNotes").value = "";

        clearArtwork();

        // Prevent accidental resubmission of the completed order.
        state.pricing = null;

    } catch (error) {
        showMessage(
            error.message || "An unexpected error occurred.",
            "error"
        );

    } finally {
        // Restore the previous form control states.
        controls.forEach(control => {
            control.element.disabled = control.disabled;
        });

        state.isSubmitting = false;

        elements.submit.textContent = orderCreated
            ? "Order Submitted"
            : "Submit Order →";

        elements.submit.disabled =
            orderCreated || !state.pricing;
    }
}

// =========================================
// 14. Event listeners
// =========================================

function bindEvents() {
    [elements.width, elements.height].forEach(input => {
        input.addEventListener("input", () => {
            updatePreview();
            schedulePricing();
        });
    });

    elements.unit.addEventListener(
        "change",
        changeMeasurementUnit
    );

    elements.quantity.addEventListener(
        "input",
        schedulePricing
    );

    $("decreaseQuantity").addEventListener(
        "click",
        () => changeQuantity(-1)
    );

    $("increaseQuantity").addEventListener(
        "click",
        () => changeQuantity(1)
    );

    elements.artworkFile.addEventListener(
        "change",
        event => handleArtwork(event.target.files[0])
    );

    $("removeFile").addEventListener("click", () => {
        clearArtwork();
        clearMessage();
    });

    elements.uploadZone.addEventListener(
        "dragover",
        event => {
            event.preventDefault();

            elements.uploadZone.classList.add("dragover");
        }
    );

    elements.uploadZone.addEventListener(
        "dragleave",
        () => {
            elements.uploadZone.classList.remove("dragover");
        }
    );

    elements.uploadZone.addEventListener(
        "drop",
        event => {
            event.preventDefault();

            elements.uploadZone.classList.remove("dragover");

            handleArtwork(event.dataTransfer.files[0]);
        }
    );

// Submit the configured banner order to the backend.
elements.form.addEventListener(
    "submit",
    submitBannerOrder
);

    window.addEventListener("resize", updatePreview);

    elements.artworkPreview.addEventListener("error", () => {
        elements.artworkPreview.hidden = true;
        elements.bannerContent.hidden = false;
    });
}

// =========================================
// 15. Initialize application
// =========================================

function initialize() {
    bindEvents();
    loadCatalog();
}

document.addEventListener(
    "DOMContentLoaded",
    initialize
);
