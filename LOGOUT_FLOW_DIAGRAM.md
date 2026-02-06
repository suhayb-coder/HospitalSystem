# Logout Security - Visual Flow

## Login Flow Diagram

```
┌─────────────┐
│  User Visit │
│ login.php   │
└──────┬──────┘
       │
       ▼
┌──────────────────┐
│ Enter username & │
│   password       │
│ Click Login      │
└──────┬───────────┘
       │
       ▼
┌──────────────────────┐
│ Session Created      │
│ $_SESSION['user_id'] │
│ $_SESSION['role']    │
└──────┬───────────────┘
       │
       ▼
┌──────────────────────┐
│ Redirect to          │
│ /admin/dashboard.php │
│  OR                  │
│ /doctor/dashboard.php│
└──────────────────────┘
```

## Logout + Back Button Flow

```
┌──────────────────┐
│ User Logged In   │
│ Dashboard View   │
└────────┬─────────┘
         │
         │ Click "Logout" Button
         │ URL: ?logout=1
         ▼
┌──────────────────────┐
│ Logout Handler Runs  │
│ session_destroy()    │
│ Session ERASED from  │
│ server               │
└────────┬─────────────┘
         │
         ▼
┌──────────────────────┐
│ Redirect to          │
│ login.php            │
│ User sees login page │
└────────┬─────────────┘
         │
         │ User tries: Click Browser Back Button
         ▼
┌──────────────────────────┐
│ isLoggedIn() Check       │
│ $_SESSION doesn't exist  │
│ Check FAILS              │
└────────┬─────────────────┘
         │
         ▼
┌──────────────────────────┐
│ Redirect to login.php    │
│ CANNOT go back!          │
│ Must Login Again         │
└──────────────────────────┘
```

## Direct URL Access After Logout

```
┌──────────────────────────────┐
│ User Logged Out              │
│ Session Destroyed            │
└────────┬─────────────────────┘
         │
         │ Types in address bar:
         │ /admin/dashboard.php
         ▼
┌──────────────────────────────┐
│ admin/dashboard.php loads    │
│ Checks: isLoggedIn()         │
│ NO SESSION EXISTS → Check    │
│ FAILS                        │
└────────┬─────────────────────┘
         │
         ▼
┌──────────────────────────────┐
│ Redirect to login.php        │
│ Must Login Again             │
│ No way to bypass!            │
└──────────────────────────────┘
```

## Session Security Flow

```
                    ┌─────────────────────────────┐
                    │ LOGIN PAGE                  │
                    │ login.php                   │
                    └──────────────┬──────────────┘
                                   │
              Check: $_GET['logout']│
                     ▼              │
         ┌─────────────────────┐   │
         │ Logout Request?     │   │
         │ if logout=1         │   │
         └────────┬────────────┘   │
                  │ YES            │ NO (normal login)
                  ▼                │
         ┌─────────────────────┐   │
         │session_destroy()    │   │
         │SESSION ERASED       │   │
         └────────┬────────────┘   │
                  │                │
                  ▼                │
         ┌─────────────────────┐   │
         │Redirect back to     │   │
         │login.php            │   │
         └─────────────────────┘   │
                                   │
                                   ▼
                    ┌─────────────────────────────┐
                    │ Check isLoggedIn()          │
                    │                             │
                    │ Session exists? Let in!     │
                    │ NO session? Deny access     │
                    └────────────┬────────────────┘
                                 │
                         ✅YES   │  ❌NO
                                 │
                    ┌────────────┘└──────────────┐
                    ▼                            ▼
        ┌───────────────────────┐    ┌─────────────────────┐
        │ Load Dashboard        │    │ Redirect to         │
        │ admin/dashboard.php   │    │ login.php           │
        │ OR                    │    │ MUST LOGIN AGAIN    │
        │ doctor/dashboard.php  │    │                     │
        └───────────────────────┘    └─────────────────────┘
```

## Code Implementation

### Step 1: Logout Handler (Added to all pages)
```php
<?php
session_start();

// FIRST: Check if logout requested
if (isset($_GET['logout'])) {
    session_destroy();           // Kill session completely
    header('Location: login.php'); // Send to login
    exit;                        // Stop execution
}

// THEN: Continue with includes
include '../classes/Database.php';
include '../classes/Auth.php';
// ... rest of code
```

### Step 2: Session Validation (Every protected page)
```php
$db = new Database();
$auth = new Auth($db);

// Check if user is logged in
// This check FAILS after logout because session was destroyed
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../login.php');
    exit;
}
```

### Step 3: Logout Button (In navbar)
```php
<a href="../login.php?logout=1">Logout</a>
```
When clicked → triggers logout handler → session destroyed

## Testing Scenarios

### ✅ Test 1: Normal Logout
1. Login successfully
2. See dashboard
3. Click Logout button
4. Browser shows: login.php
5. ✓ Success

### ✅ Test 2: Back Button After Logout
1. Login, then Logout
2. Try browser back button
3. Page loads but session check fails
4. Redirected to login.php
5. ✓ Cannot go back!

### ✅ Test 3: Direct URL Access
1. Login, then Logout
2. Type URL: /admin/dashboard.php
3. Page loads, checks session
4. Session doesn't exist
5. Redirected to login.php
6. ✓ Cannot bypass login!

### ✅ Test 4: Refresh After Logout
1. Login, Logout
2. Refresh page (F5)
3. Still on login.php
4. ✓ Session gone

### ✅ Test 5: New Tab After Logout
1. Login in Tab 1, Logout
2. Open Tab 2
3. Type: /admin/dashboard.php
4. Redirected to login.php
5. ✓ New tab needs new login

## Security Checklist

✅ Session is completely destroyed (not just logged out)
✅ Session file is removed from server
✅ Cannot access pages with back button
✅ Cannot access pages by typing URL
✅ Cannot access pages in new tab
✅ Admin & Doctor both protected
✅ Logout button on all pages
✅ Proper redirection to login

**Status: SECURE LOGOUT IMPLEMENTATION COMPLETE**
