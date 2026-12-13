// Hides the admin dashboard from non-admins. The server enforces access too;
// this only avoids showing an empty dashboard.
// Runs as an ES module, so it executes after the inline FOUC-prevention
// script but before the page is revealed (see admin.html's CSS gate).

import { getCurrentUser } from './auth.js';

export async function guardAdminPage() {
  const user = await getCurrentUser();
  if (!user || user.role !== 'admin') {
    window.location.replace('/');
    return null;
  }

  document.documentElement.classList.add('admin-authorized');
  return user;
}
