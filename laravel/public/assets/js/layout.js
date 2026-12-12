// Renders the shared site header and footer into every page, keeps the cart
// badge in sync, and reflects the current authentication state in the nav.

import { getCartCount, onCartChange } from './cart.js';
import { getCurrentUser, logout } from './auth.js';
import { themeToggleMarkup, initThemeToggle } from './theme.js';
import { escapeHtml } from './format.js';

const NAV_LINKS = [
  { href: '/', page: 'index.html', label: 'Home' },
  { href: '/#shop', page: 'index.html', label: 'Shop' },
  { href: '/cart', page: 'cart.html', label: 'Cart' }
];

// A small candle illustration used on the mobile menu toggle.
const CANDLE_ICON = `
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path class="candle-flame" d="M12 2c1.6 1.9 2.6 3.2 2.6 4.7a2.6 2.6 0 0 1-5.2 0C9.4 5.2 10.4 3.9 12 2z" stroke="none" />
    <line x1="12" y1="7" x2="12" y2="9.5" />
    <rect x="8" y="9.5" width="8" height="12" rx="1.6" />
  </svg>
`;

function navLinkMarkup(currentPage, className) {
  return NAV_LINKS.map((link) => {
    const isActive = link.page === currentPage && currentPage !== '';
    return `<a href="${link.href}" class="${className} ${isActive ? 'active' : ''}">${link.label}</a>`;
  }).join('');
}

function buildHeader() {
  const currentPage = document.body.dataset.page || '';

  const links = navLinkMarkup(currentPage, '');
  const mobileLinks = navLinkMarkup(currentPage, 'mobile-nav-link');

  return `
    <div class="container navbar">
      <a href="/" class="brand" aria-label="Moza — home">
        <span class="brand-mark"><img src="/assets/moza.pfp3.png" alt="" /></span>
        <img src="/assets/logo.typo2.png" alt="Moza" class="brand-wordmark" />
      </a>
      <nav class="nav-links">
        ${links}
      </nav>
      <div class="nav-actions">
        ${themeToggleMarkup()}
        <div class="user-menu" id="user-menu"></div>
        <a href="/cart" class="cart-button" aria-label="View cart">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="9" cy="21" r="1"></circle>
            <circle cx="20" cy="21" r="1"></circle>
            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
          </svg>
          <span class="cart-badge hidden" id="cart-badge">0</span>
        </a>
      </div>
    </div>

    <div class="mobile-nav" id="mobile-nav">
      <button type="button" class="mobile-nav-toggle" id="mobile-nav-toggle" aria-label="Open navigation menu" aria-expanded="false" aria-controls="mobile-nav-menu">
        ${CANDLE_ICON}
      </button>
      <nav class="mobile-nav-menu" id="mobile-nav-menu">
        ${mobileLinks}
      </nav>
    </div>
  `;
}

function buildFooter() {
  const year = new Date().getFullYear();

  return `
    <div class="container footer-grid">
      <div class="footer-brand">
        <a href="/" class="brand footer-logo" aria-label="Moza — home">
          <span class="brand-mark"><img src="/assets/moza.pfp3.png" alt="" /></span>
          <img src="/assets/logo.typo2.png" alt="Moza" class="brand-wordmark" />
        </a>
        <p>Small-batch, hand-poured candles made with natural soy wax and thoughtfully chosen fragrance oils.</p>
      </div>
      <div>
        <h4>Shop</h4>
        <ul>
          <li><a href="/#shop">All Candles</a></li>
          <li><a href="/cart">Your Cart</a></li>
        </ul>
      </div>
      <div>
        <h4>Account</h4>
        <ul id="footer-account-links">
          <li><a href="/login">Log In</a></li>
          <li><a href="/register">Create Account</a></li>
        </ul>
      </div>
    </div>
    <div class="container footer-bottom">
      <span>&copy; ${year} Moza Candle Co. All rights reserved.</span>
      <span>Hand-poured with care.</span>
    </div>
  `;
}

function updateCartBadge() {
  const badge = document.getElementById('cart-badge');
  if (!badge) return;

  const count = getCartCount();
  badge.textContent = String(count);
  badge.classList.toggle('hidden', count === 0);
}

async function updateUserMenu() {
  const userMenu = document.getElementById('user-menu');
  const footerAccountLinks = document.getElementById('footer-account-links');
  const navLinks = document.querySelector('.nav-links');
  if (!userMenu) return;

  const user = await getCurrentUser();

  if (user && user.role === 'admin') {
    const currentPage = document.body.dataset.page || '';
    const isActive = currentPage.startsWith('admin.html');
    if (navLinks) {
      navLinks.insertAdjacentHTML('beforeend', `<a href="/admin" class="${isActive ? 'active' : ''}">Admin</a>`);
    }
    const mobileMenu = document.getElementById('mobile-nav-menu');
    if (mobileMenu) {
      mobileMenu.insertAdjacentHTML('beforeend', `<a href="/admin" class="mobile-nav-link ${isActive ? 'active' : ''}">Admin</a>`);
    }
  }

  if (user) {
    userMenu.innerHTML = `
      <a href="/account" style="color: inherit;" title="My account"><span>Hi, ${escapeHtml(user.name.split(' ')[0])}</span></a>
      <button class="btn btn-ghost btn-sm" id="logout-btn">Log Out</button>
    `;

    document.getElementById('logout-btn')?.addEventListener('click', async () => {
      await logout();
      window.location.href = '/';
    });

    if (footerAccountLinks) {
      footerAccountLinks.innerHTML = `<li>${escapeHtml(user.email)}</li><li><a href="/account">My Orders</a></li>`;
    }
  } else {
    userMenu.innerHTML = `
      <a href="/login" class="btn btn-ghost btn-sm">Log In</a>
      <a href="/register" class="btn btn-secondary btn-sm">Sign Up</a>
    `;
  }
}

// Treat "/" and "/index.html" as the same page so the home link doesn't
// trigger a full reload when the user is already on the home page.
function normalizePath(pathname) {
  return pathname.replace(/\/index\.html$/, '/') || '/';
}

// Intercept clicks on links that point to the page we're already on. Instead
// of letting the browser do a costly full reload, smooth-scroll in place.
function handleSamePageNav(event) {
  if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
    return;
  }

  const link = event.target.closest('a[href]');
  if (!link || link.target === '_blank') return;

  const url = new URL(link.href, window.location.href);
  if (url.origin !== window.location.origin) return;
  if (normalizePath(url.pathname) !== normalizePath(window.location.pathname)) return;

  event.preventDefault();

  if (url.hash && url.hash !== '#') {
    const target = document.querySelector(url.hash);
    if (target) {
      target.scrollIntoView({ behavior: 'smooth' });
      history.replaceState(null, '', url.pathname + url.search + url.hash);
      return;
    }
  }

  // No hash (Home / brand logo) → return to the top and drop any stale hash.
  window.scrollTo({ top: 0, behavior: 'smooth' });
  if (window.location.hash) {
    history.replaceState(null, '', window.location.pathname + window.location.search);
  }
}

// Slim, dismissible banner shown when the API client reports a connectivity or
// server problem. It overlays the top of the page so a failed request never
// freezes the UI or blows away the page content.
let bannerHideTimer = null;

function setupErrorBanner() {
  if (document.getElementById('global-banner')) return;

  const banner = document.createElement('div');
  banner.id = 'global-banner';
  banner.className = 'global-banner';
  banner.setAttribute('role', 'alert');
  banner.setAttribute('aria-live', 'assertive');
  document.body.appendChild(banner);

  window.addEventListener('moza:server-error', (event) => {
    showGlobalBanner(event.detail?.message);
  });
}

function showGlobalBanner(message) {
  const banner = document.getElementById('global-banner');
  if (!banner) return;

  banner.innerHTML = `
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
      <line x1="12" y1="9" x2="12" y2="13" />
      <line x1="12" y1="17" x2="12.01" y2="17" />
    </svg>
    <span class="global-banner-text">${message || 'Something went wrong. Please try again.'}</span>
    <button type="button" class="global-banner-close" aria-label="Dismiss">&times;</button>
  `;

  banner.querySelector('.global-banner-close')?.addEventListener('click', hideGlobalBanner);

  banner.classList.add('visible');

  // Auto-dismiss after a while so it stays non-intrusive.
  clearTimeout(bannerHideTimer);
  bannerHideTimer = setTimeout(hideGlobalBanner, 8000);
}

function hideGlobalBanner() {
  document.getElementById('global-banner')?.classList.remove('visible');
}

// Floating "back to top" button: appears once the page is scrolled down and
// smooth-scrolls to the top when tapped. Lives on every page via the layout.
function setupBackToTop() {
  if (document.getElementById('back-to-top')) return;

  const button = document.createElement('button');
  button.type = 'button';
  button.id = 'back-to-top';
  button.className = 'back-to-top';
  button.setAttribute('aria-label', 'Back to top');
  button.innerHTML = `
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <line x1="12" y1="19" x2="12" y2="5" />
      <polyline points="5 12 12 5 19 12" />
    </svg>
  `;
  document.body.appendChild(button);

  button.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  const toggleVisibility = () => {
    button.classList.toggle('visible', window.scrollY > 400);
  };

  window.addEventListener('scroll', toggleVisibility, { passive: true });
  toggleVisibility();
}

function closeMobileNav() {
  const mobileNav = document.getElementById('mobile-nav');
  const toggle = document.getElementById('mobile-nav-toggle');
  if (!mobileNav) return;
  mobileNav.classList.remove('open');
  if (toggle) {
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', 'Open navigation menu');
  }
}

// Toggle the candle menu; close it on outside clicks, link taps, and Escape.
function handleMobileNav(event) {
  const toggle = event.target.closest('#mobile-nav-toggle');
  const mobileNav = document.getElementById('mobile-nav');
  if (!mobileNav) return;

  if (toggle) {
    const willOpen = !mobileNav.classList.contains('open');
    mobileNav.classList.toggle('open', willOpen);
    toggle.setAttribute('aria-expanded', String(willOpen));
    toggle.setAttribute('aria-label', willOpen ? 'Close navigation menu' : 'Open navigation menu');
    return;
  }

  if (event.target.closest('.mobile-nav-link') || !event.target.closest('#mobile-nav')) {
    closeMobileNav();
  }
}

let samePageNavBound = false;

export function renderLayout() {
  const header = document.getElementById('site-header');
  const footer = document.getElementById('site-footer');

  if (header) header.innerHTML = buildHeader();
  if (footer) footer.innerHTML = buildFooter();

  updateCartBadge();
  updateUserMenu();
  initThemeToggle();
  setupBackToTop();
  setupErrorBanner();

  onCartChange(updateCartBadge);

  if (!samePageNavBound) {
    document.addEventListener('click', handleSamePageNav);
    document.addEventListener('click', handleMobileNav);
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') closeMobileNav();
    });
    samePageNavBound = true;
  }
}

// cart.js loads the cart before this module runs, which can finish after
// DOMContentLoaded has already fired.
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', renderLayout);
} else {
  renderLayout();
}
