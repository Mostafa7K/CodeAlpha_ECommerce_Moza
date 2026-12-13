// Checkout page — requires authentication, reviews the cart, collects the
// delivery details, submits the order (cash on delivery) and renders a
// confirmation summary on success. Totals come from the server.

import { api, ApiError } from './api.js';
import { formatCurrency, escapeHtml } from './format.js';
import { getCart, getCartSummary, refreshCart } from './cart.js';
import { getCurrentUser } from './auth.js';

const checkoutContentEl = document.getElementById('checkout-content');

function renderLoggedOut() {
  checkoutContentEl.innerHTML = `
    <div class="card">
      <div class="card-content">
        <div class="alert alert-info mb-2">
          <span>Please log in to your Moza account to complete checkout.</span>
        </div>
        <a href="/login?redirect=/checkout" class="btn btn-primary">Log In to Continue</a>
      </div>
    </div>
  `;
}

function renderEmptyCart() {
  checkoutContentEl.innerHTML = `
    <div class="empty-state card">
      <div class="empty-state-icon">🛒</div>
      <h3>Your cart is empty</h3>
      <p>Add a few candles to your cart before checking out.</p>
      <a href="/#shop" class="btn btn-primary">Browse Candles</a>
    </div>
  `;
}

function renderReview(cart, user) {
  const { subtotal, shipping, total } = getCartSummary();

  checkoutContentEl.innerHTML = `
    <div class="checkout-layout">
      <div class="card card-content">
        <h3 class="card-title mb-2">Items in your order</h3>
        <div class="cart-items">
          ${cart.map((item) => `
            <div class="cart-item" style="grid-template-columns: 70px 1fr auto; padding: 0.75rem 0; border-bottom: 1px solid hsl(var(--border));">
              <div class="cart-item-media" style="width:70px; height:70px;">
                <img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" />
              </div>
              <div class="cart-item-info">
                <span class="cart-item-title">${escapeHtml(item.name)}</span>
                <span class="cart-item-price">${formatCurrency(item.price)} &times; ${item.quantity}</span>
              </div>
              <span class="cart-item-line-total">${formatCurrency(item.price * item.quantity)}</span>
            </div>
          `).join('')}
        </div>

        <h3 class="card-title mt-3 mb-1">Shipping To</h3>
        <p class="form-hint">${escapeHtml(user.name)} &mdash; ${escapeHtml(user.email)}</p>

        <form id="shipping-form" class="form mt-2" novalidate>
          <div class="form-field">
            <label for="ship-address">Address</label>
            <input type="text" id="ship-address" name="address" placeholder="Street, building, floor" autocomplete="street-address" required />
          </div>
          <div class="form-row">
            <div class="form-field">
              <label for="ship-city">City</label>
              <input type="text" id="ship-city" name="city" placeholder="Beirut" autocomplete="address-level2" required />
            </div>
            <div class="form-field">
              <label for="ship-phone">Phone</label>
              <input type="tel" id="ship-phone" name="phone" placeholder="+961 70 123 456" autocomplete="tel" required />
            </div>
          </div>
          <div class="form-field">
            <label for="ship-notes">Delivery notes (optional)</label>
            <textarea id="ship-notes" name="notes" rows="2" style="font-family: inherit;" placeholder="Anything the courier should know"></textarea>
          </div>
          <span class="form-hint">Payment: cash on delivery.</span>
        </form>
      </div>

      <div class="cart-summary card card-content">
        <h3 class="card-title">Order Summary</h3>
        <div class="summary-row">
          <span>Subtotal</span>
          <span>${formatCurrency(subtotal)}</span>
        </div>
        <div class="summary-row">
          <span>Shipping</span>
          <span>${shipping === 0 ? 'Free' : formatCurrency(shipping)}</span>
        </div>
        <div class="summary-row total">
          <span>Total</span>
          <span>${formatCurrency(total)}</span>
        </div>

        <div id="order-error"></div>

        <button class="btn btn-primary btn-lg btn-block mt-2" id="place-order-btn">
          Place Order
        </button>
      </div>
    </div>
  `;

  document.getElementById('place-order-btn').addEventListener('click', async () => {
    await placeOrder();
  });
}

function renderConfirmation(order) {
  checkoutContentEl.innerHTML = `
    <div class="card order-confirmation">
      <div class="check-icon">&#10003;</div>
      <h2>Order Placed!</h2>
      <p>Thank you for shopping with Moza. Your order #${escapeHtml(order.order_number || String(order.id))} has been received and is now <strong>${escapeHtml(order.status)}</strong>.</p>

      <div class="card confirmation-summary card-content">
        ${order.items.map((item) => `
          <div class="confirmation-line">
            <span>${escapeHtml(item.name)} &times; ${item.quantity}</span>
            <span>${formatCurrency(item.price * item.quantity)}</span>
          </div>
        `).join('')}
        <div class="confirmation-line">
          <span>Shipping</span>
          <span>${order.shipping > 0 ? formatCurrency(order.shipping) : 'Free'}</span>
        </div>
        <div class="confirmation-line" style="border-bottom:none; font-weight:700;">
          <span>Total</span>
          <span>${formatCurrency(order.totalAmount)}</span>
        </div>
      </div>

      <div class="hero-actions" style="justify-content:center;">
        <a href="/#shop" class="btn btn-primary btn-lg">Continue Shopping</a>
        <a href="/account/orders/${encodeURIComponent(order.order_number)}" class="btn btn-outline btn-lg">View Order</a>
      </div>
    </div>
  `;
}

async function placeOrder() {
  const errorEl = document.getElementById('order-error');
  const placeOrderBtn = document.getElementById('place-order-btn');

  errorEl.innerHTML = '';
  placeOrderBtn.disabled = true;
  placeOrderBtn.textContent = 'Placing Order...';

  try {
    const form = document.getElementById('shipping-form');
    const details = {
      address: form.address.value.trim(),
      city: form.city.value.trim(),
      phone: form.phone.value.trim(),
      notes: form.notes.value.trim() || null
    };
    const data = await api.post('/orders', details);

    await refreshCart();
    renderConfirmation(data.order);
  } catch (err) {
    const message = err instanceof ApiError ? err.message : 'Something went wrong while placing your order.';
    errorEl.innerHTML = `<div class="alert alert-error mb-2"><span>${escapeHtml(message)}</span></div>`;
    placeOrderBtn.disabled = false;
    placeOrderBtn.textContent = 'Place Order';
  }
}

async function init() {
  const user = await getCurrentUser();

  if (!user) {
    renderLoggedOut();
    return;
  }

  const cart = getCart();

  if (cart.length === 0) {
    renderEmptyCart();
    return;
  }

  renderReview(cart, user);
}

init();
