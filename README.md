# 🎧 Yogic Software Support Tracker — XAMPP Setup Guide

## ✅ Why XAMPP?
- Data stored in **MySQL database** — never lost even if PC restarts
- Runs automatically when Windows starts
- No Node.js needed — pure PHP + MySQL

---

## 📦 Step 1 — Install XAMPP

1. Download from: **https://www.apachefriends.org**
2. Run installer → click Next all the way
3. Install to default: `C:\xampp\`

---

## 🚀 Step 2 — Start XAMPP

1. Open **XAMPP Control Panel** (from Desktop or Start Menu)
2. Click **Start** next to **Apache**
3. Click **Start** next to **MySQL**
4. Both should show green ✅

---

## 📁 Step 3 — Copy App Files

Copy the entire `yogic-xampp` folder to:
```
C:\xampp\htdocs\yogic-xampp\
```

So the structure looks like:
```
C:\xampp\htdocs\yogic-xampp\
    ├── index.html
    ├── .htaccess
    ├── setup.sql
    └── api\
        ├── config.php
        ├── auth.php
        ├── employees.php
        ├── tasks.php
        ├── inactive.php
        ├── leaves.php
        ├── numbers.php
        ├── assignments.php
        ├── issueguide.php
        ├── frp.php
        ├── sessions.php
        └── stats.php
```

---

## 🗄️ Step 4 — Create Database

1. Open browser → go to: **http://localhost/phpmyadmin**
2. Click **SQL** tab at the top
3. Open the file `setup.sql` (in your yogic-xampp folder) with Notepad
4. Copy ALL the text and paste it into the SQL box
5. Click **Go** button

You will see: ✅ "13 queries executed successfully"

---

## 🌐 Step 5 — Open the App

Open your browser and go to:
```
http://localhost/yogic-xampp/
```

**Share with team (same WiFi):**
1. Press `Win + R` → type `cmd` → Enter
2. Type `ipconfig` → find your IPv4 Address (e.g. `192.168.0.114`)
3. Share this link with team:
```
http://192.168.0.114/yogic-xampp/
```

---

## 🔑 Default Login

```
Username:  admin
Password:  Admin@123   ← Capital A (Password is Case Sensitive)
```

---

## 🔄 Auto-Start XAMPP on Windows Boot

1. Open XAMPP Control Panel
2. Click **Config** (top right)
3. Tick ✅ **Autostart Apache** and **Autostart MySQL**
4. Click Save

Now XAMPP starts automatically every time Windows boots — your app is always available!

---

## 🔒 Change Admin Password

1. Go to **http://localhost/phpmyadmin**
2. Click on `yogic_support` database → `employees` table
3. Click **Edit** (pencil icon) on the Admin row
4. Change the `password` field to your new password
5. Click **Go**

> ⚠️ Password is **case sensitive** — `Admin@123` ≠ `admin@123`

---

## 💾 Data Backup

Your data is in MySQL. To backup:
1. Go to **http://localhost/phpmyadmin**
2. Click `yogic_support` database
3. Click **Export** → **Go**
4. This downloads a `.sql` file — keep it safe!

---

## ❓ Troubleshooting

| Problem | Solution |
|---------|---------|
| App not opening | Make sure Apache is running (green in XAMPP) |
| Database error | Make sure MySQL is running, and you ran setup.sql |
| Team can't connect | Check Windows Firewall — allow port 80 |
| Data not saving | Check MySQL is started in XAMPP |
