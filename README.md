Practical 14 - Admin Dashboard (PHP + MySQL)

Setup (XAMPP / Windows):

1. Ensure XAMPP is installed and Apache + MySQL are running.
2. Copy the `Practical 14` folder into `c:/xampp/htdocs/` (already placed if using this workspace).
3. Open phpMyAdmin (http://localhost/phpmyadmin) or use MySQL CLI.
4. Run the SQL in `index.php` comments to create the database, table and seed users. Example using mysql CLI:

```powershell
mysql -u root -p < create_practical14.sql
```

Or paste the SQL block into phpMyAdmin -> SQL tab.

Default configuration in `index.php`: host=127.0.0.1, user=root, password=(empty). Update the variables at the top if needed.

How to use:
1. Open http://localhost/Practical%2014/index.html in your browser.
2. Login using username 'admin' to get admin rights. Other seeded users: alice, bob, carol.
3. After login, you'll see the Users table. Use Edit/Delete/Toggle to modify users.

Verification checklist:
- Login as 'admin' — you should see full list and actions.
- Login as a non-admin (e.g., 'alice') — API calls requiring admin should return 403.
- Toggle status should flip active/inactive in the DB.
- Delete should remove user.

Notes:
- This demo uses username-only login for simplicity. For production, add password hashing and proper authentication.
- All API endpoints are in `index.php?action=...`.
