// Shopping cart, stored on the server (per session for guests, per account
// once logged in). This module keeps a local copy so pages can read the cart
// synchronously, and refreshes it from every server response.
// Items look like { id, name, price, image_url, url, quantity, stock_quantity }.

import { api } from './api.js';

// Carts saved by the old localStorage version are moved to the server once.
const LEGACY_STORAGE_KEY = 'moza_cart';

const subscribers = new Set();

let state = {
  items: [],
  count: 0,
  subtotal: 0,
  shipping: 0,
  total: 0,
  free_shipping_remaining: 0
};

function notifySubscribers() {
  subscribers.forEach((callback) => callback(state.items));
}

function applyResponse(data) {
  if (data && data.cart) {
    state = data.cart;
  }
  notifySubscribers();
  return state.items;
}

async function send(promise) {
  try {
    return applyResponse(await promise);
  } catch (err) {
    // On any error (e.g. out of stock), resync with the server's view.
    await refreshCart();
    return state.items;
  }
}

export async function refreshCart() {
  try {
    applyResponse(await api.get('/cart'));
  } catch (err) {
    notifySubscribers();
  }
}

async function migrateLegacyCart() {
  let legacy = [];
  try {
    legacy = JSON.parse(localStorage.getItem(LEGACY_STORAGE_KEY) || '[]');
  } catch (err) {
    legacy = [];
  }
  localStorage.removeItem(LEGACY_STORAGE_KEY);

  for (const item of Array.isArray(legacy) ? legacy : []) {
    if (Number.isInteger(item?.id) && Number.isInteger(item?.quantity) && item.quantity > 0) {
      try {
        await api.post('/cart/items', { productId: item.id, quantity: item.quantity });
      } catch (err) {
        // Product gone or out of stock: skip it.
      }
    }
  }
}

// Subscribe to cart changes. Returns an unsubscribe function.
export function onCartChange(callback) {
  subscribers.add(callback);
  return () => subscribers.delete(callback);
}

export function getCart() {
  return state.items;
}

// Server-computed totals: { subtotal, shipping, total, free_shipping_remaining, count }.
export function getCartSummary() {
  return state;
}

export function addToCart(product, quantity = 1) {
  return send(api.post('/cart/items', { productId: product.id, quantity }));
}

export function updateQuantity(productId, quantity) {
  return send(api.put(`/cart/items/${productId}`, { quantity }));
}

export function removeFromCart(productId) {
  return send(api.delete(`/cart/items/${productId}`));
}

export function clearCart() {
  return send(api.delete('/cart'));
}

export function getCartCount() {
  return state.count;
}

export function getCartSubtotal() {
  return state.subtotal;
}

// Load the cart before any page script reads it.
if (localStorage.getItem(LEGACY_STORAGE_KEY)) {
  await migrateLegacyCart();
}
await refreshCart();
