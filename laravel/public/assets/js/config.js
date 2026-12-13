// Resolves the backend API base URL for the Moza storefront.
//
// The Laravel app serves the pages and the API from the same origin, so the
// default is the relative "/api" path. It can still be overridden at runtime by
// defining `window.__MOZA_API_BASE_URL__` before this module loads.

export const API_BASE_URL = window.__MOZA_API_BASE_URL__ || '/api';
