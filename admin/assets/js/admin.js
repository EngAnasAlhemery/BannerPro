
"use strict";

// =========================================
// 1. Initialize admin interface
// =========================================

document.addEventListener("DOMContentLoaded", () => {

    initializePasswordToggle();
    initializeLoginForm();
    initializeSidebar();

});

// =========================================
// 2. Password visibility toggle
// =========================================

function initializePasswordToggle() {

    const passwordInput = document.getElementById("password");
    const toggleButton = document.getElementById("togglePassword");

    // Skip initialization on pages without a password field.
    if (!passwordInput || !toggleButton) {
        return;
    }

    toggleButton.addEventListener("click", () => {

        const isHidden = passwordInput.type === "password";

        // Toggle password visibility.
        passwordInput.type = isHidden ? "text" : "password";

        // Update the button label.
        toggleButton.textContent = isHidden ? "Hide" : "Show";

        // Update accessibility attributes.
        toggleButton.setAttribute(
            "aria-label",
            isHidden ? "Hide password" : "Show password"
        );

        toggleButton.setAttribute(
            "aria-pressed",
            String(isHidden)
        );

    });

}

// =========================================
// 3. Login form submission
// =========================================

function initializeLoginForm() {

    const loginForm = document.querySelector(".login-card form");
    const submitButton = document.querySelector(".login-submit");

    // Skip initialization outside the login page.
    if (!loginForm || !submitButton) {
        return;
    }

    let isSubmitting = false;

    const originalLabel = submitButton.textContent;

    loginForm.addEventListener("submit", (event) => {

        // Prevent duplicate form submissions.
        if (isSubmitting) {
            event.preventDefault();
            return;
        }

        isSubmitting = true;

        // Disable the button while processing the login.
        submitButton.disabled = true;

        submitButton.textContent = "Signing in...";

        submitButton.setAttribute("aria-busy", "true");

    });

    // Restore the form when navigating back to the page.
    window.addEventListener("pageshow", () => {

        isSubmitting = false;

        submitButton.disabled = false;

        submitButton.textContent = originalLabel;

        submitButton.removeAttribute("aria-busy");

    });

}

// =========================================
// 4. Responsive sidebar navigation
// =========================================

function initializeSidebar() {

    const sidebar = document.getElementById("adminSidebar");
    const toggle = document.getElementById("sidebarToggle");
    const overlay = document.getElementById("sidebarOverlay");

    // Skip initialization on pages without a sidebar.
    if (!sidebar || !toggle || !overlay) {
        return;
    }

    // Match the responsive breakpoint defined in CSS.
    const mobileScreen = window.matchMedia(
        "(max-width: 1024px)"
    );

    // Open the mobile sidebar.
    function openSidebar() {

        if (!mobileScreen.matches) {
            return;
        }

        sidebar.classList.add("is-open");
        overlay.classList.add("is-visible");

        document.body.classList.add("sidebar-open");

        sidebar.inert = false;

        toggle.setAttribute("aria-expanded", "true");

        toggle.setAttribute(
            "aria-label",
            "Close navigation menu"
        );

        // Move focus into the navigation.
        sidebar.querySelector("a")?.focus();

    }

    // Close the mobile sidebar.
    function closeSidebar(restoreFocus = true) {

        const wasOpen = sidebar.classList.contains("is-open");

        sidebar.classList.remove("is-open");
        overlay.classList.remove("is-visible");

        document.body.classList.remove("sidebar-open");

        toggle.setAttribute("aria-expanded", "false");

        toggle.setAttribute(
            "aria-label",
            "Open navigation menu"
        );

        // Restore keyboard focus when closing the sidebar.
        if (wasOpen && restoreFocus && mobileScreen.matches) {
            toggle.focus();
        }

        // Prevent interaction with the hidden mobile sidebar.
        sidebar.inert = mobileScreen.matches;

    }

    // Toggle the sidebar when the menu button is clicked.
    toggle.addEventListener("click", () => {

        if (sidebar.classList.contains("is-open")) {
            closeSidebar();
        } else {
            openSidebar();
        }

    });

    // Close the sidebar when clicking outside it.
    overlay.addEventListener("click", () => {

        closeSidebar();

    });

    // Close the sidebar using the Escape key.
    document.addEventListener("keydown", (event) => {

        if (
            event.key === "Escape"
            && sidebar.classList.contains("is-open")
        ) {
            closeSidebar();
        }

    });

    // Close the sidebar when a navigation link is selected.
    sidebar.querySelectorAll(".sidebar-link").forEach(link => {

        link.addEventListener("click", () => {

            if (mobileScreen.matches) {
                closeSidebar();
            }

        });

    });

    // Reset sidebar state when the screen size changes.
    mobileScreen.addEventListener("change", () => {

        closeSidebar(false);

    });

    // Initialize the sidebar state for the current screen size.
    closeSidebar(false);

}
