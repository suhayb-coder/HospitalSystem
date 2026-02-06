# Logout Security Implementation

## How It Works

### 1. Login Required
- Admin must login with: `admin` / `admin123`
- Doctor must login with their registered credentials
- Session is created after successful login

### 2. Logout Process
When user clicks **Logout** button:
1. URL changes to: `?logout=1`
2. Session is destroyed: `session_destroy()`
3. User is redirected to login page
4. Session data is completely erased from server

### 3. Back Button Protection
After logging out, if user tries to go back:
1. Browser cache is ignored
2. Session check fails (no session exists)
3. Page redirects to login page automatically
4. User **MUST login again** to access the dashboard

## Code Implementation

### Login Handler (login.php)
```php
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}
```

### Protected Pages (admin/dashboard.php, doctor/dashboard.php, etc)
```php
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../login.php');
    exit;
}

// Check session
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../login.php');
    exit;
}
```

## Testing Steps

### Test 1: Admin Logout
1. Login as admin (admin/admin123)
2. Click red "Logout" button
3. Verify redirected to login page
4. Click browser back button
5. **Expected**: Redirected to login page again (cannot access dashboard)
6. Try typing URL directly: `/admin/dashboard.php`
7. **Expected**: Redirected to login page (session check fails)

### Test 2: Doctor Logout
1. Login as doctor with credentials
2. Click "Logout" button in navbar
3. Verify redirected to login page
4. Click browser back button
5. **Expected**: Redirected to login page (session destroyed)
6. **Cannot access** `/doctor/dashboard.php` without logging in

### Test 3: Direct URL Access After Logout
1. Login to admin dashboard
2. Click Logout
3. In address bar, type: `http://localhost/HospitalSystem/admin/dashboard.php`
4. **Expected**: Redirected to login page immediately
5. Session check prevents unauthorized access

## Security Features

✅ **Session Destruction**: `session_destroy()` removes all session data from server
✅ **Logout Redirect**: Sends user to login page after logout
✅ **Session Validation**: Every protected page checks if session is valid
✅ **Back Button Protection**: Browser back button cannot bypass login
✅ **Direct URL Protection**: Cannot access pages by typing URL without session

## Files Modified

- **login.php** - Added logout handler at top
- **admin/dashboard.php** - Added logout handler before includes
- **admin/doctors.php** - Added logout handler before includes
- **admin/appointments.php** - Added logout handler before includes
- **admin/reports.php** - Added logout handler before includes
- **doctor/dashboard.php** - Added logout handler before includes

## Logout Button Locations

All protected pages have logout button in navbar:
- Admin Dashboard: Red "Logout" link in navbar
- Doctor Dashboard: Red "Logout" link in navbar
- Doctor/Appointments pages: Red "Logout" link in navbar

Button format: `<a href="../login.php?logout=1">Logout</a>`
