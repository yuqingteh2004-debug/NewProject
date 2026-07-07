# 🌐 HOW TO TEST IN WEB BROWSER - Complete Guide

## Prerequisites Check (2 minutes)

### 1. Laravel running?
```
Open browser: http://localhost:8000
Should see your app homepage
```

### 2. Database migrated?
```
Run in PowerShell:
php artisan migrate
```
(If already done, skip this)

### 3. Test data created?
```
Run in PowerShell:
php artisan tinker
```

Then inside Tinker:
```php
include 'setup_test_data.php'
```

Wait for output showing:
- ✅ Created Mr Ahmad (teacher)
- ✅ Created relief candidates
- ✅ Created timetables
- ✅ Created KP admin account
- ✅ Created test leave request

Type: `exit` to leave Tinker

---

## Step 1: Login to Admin Dashboard (1 minute)

### Go to Login Page
```
URL: http://localhost:8000/login
```

### Login Credentials
```
Email:    kp@school.com
Password: password
```

### After Login
You should see dashboard. If you see error, check:
- ✅ Database connection working
- ✅ Test data was created (ran setup_test_data.php)
- ✅ Migrations ran successfully

---

## Step 2: Go to UniTime Integration Dashboard (30 seconds)

### Click on Admin Menu
Look for: **Admin** or **Settings** or **Dashboard**

### Or go directly:
```
URL: http://localhost:8000/unitime-integration/dashboard
```

### You should see:
- UniTime Configuration section
- Settings form (URL, username, password, term, year, campus)
- Buttons: Test Connection, Export, Import, Publish
- Version History section (empty on first time)

---

## Step 3: Configure UniTime Settings (2 minutes)

### In the dashboard, fill in the form:

| Field | Example Value |
|-------|----------------|
| **UniTime Base URL** | `http://localhost:8080/UniTime` |
| **Username** | `admin` |
| **Password** | `admin` |
| **Term** | `2024Fall` or `Fall2024` |
| **Year** | `2024` |
| **Campus** | `Main` |

### Where to get these values:
- **URL**: Where UniTime is running (port 8080 usually)
- **Username/Password**: Your UniTime admin account
- **Term**: Ask your school or check UniTime UI
- **Year**: Current school year
- **Campus**: Your school campus name

### Click "Save Settings"
```
✅ Should see: "Settings saved successfully"
```

---

## Step 4: Test Connection to UniTime (1 minute)

### Click "Test Connection" Button
```
This connects to UniTime server to verify credentials
```

### What happens:
- 🟢 **Success**: "✅ Connection successful! UniTime is reachable."
  - Proceed to Step 5

- 🔴 **Error**: "❌ Connection failed: ..."
  - **Fix**: 
    - Is UniTime running? `http://localhost:8080/UniTime` should load
    - Is URL correct?
    - Is username/password correct?
    - Are they in the same network?

---

## Step 5: Export Your School Data to UniTime (1 minute)

### Click "Export to UniTime" Button
```
This sends your teachers, rooms, classes to UniTime
```

### What happens:
```
Loading... [Processing your school data]
↓
Building XML of:
  - All teachers
  - All rooms/classrooms
  - All classes/courses
↓
Sending to UniTime
↓
Waiting for UniTime response
↓
✅ Export successful
```

### You should see:
```
✅ "Export successful!"

Or check System Notifications (top right bell icon)
```

### If it fails:
Check logs:
```bash
tail -f storage/logs/laravel.log
```

---

## Step 6: Generate Schedule in UniTime (3-10 minutes)

### This is EXTERNAL - you do it in UniTime, not in your app

### Go to UniTime UI:
```
Open browser: http://localhost:8080/UniTime
Login with your UniTime credentials
```

### Generate Schedule:
1. Go to **Solver** or **Scheduling** or **Generate** (depends on UniTime version)
2. Select the term you configured
3. Click **Run Solver** or **Generate Schedule**
4. Wait for it to complete (3-10 minutes)
5. UniTime will show: "✅ Schedule generated successfully"

### Or use demo data:
If you don't have real school data, UniTime has demo data you can use.

---

## Step 7: Import Generated Timetable (2 minutes)

### Go back to your Laravel app:
```
URL: http://localhost:8000/unitime-integration/dashboard
```

### Click "Import Generated Timetable" Button
```
This gets the schedule UniTime just generated
```

### What happens:
```
Loading... [Fetching from UniTime]
↓
Parsing schedule XML
↓
Creating timetable version
↓
Storing timetable entries (teachers, rooms, periods)
↓
✅ Import successful
```

### You should see:
```
✅ "Import successful! Version #1 created"
Version preview shows:
  - Generated: [date/time]
  - Status: Draft
  - Entries: [number] timetable records
```

### If it fails:
- Did UniTime generate a schedule? (check UniTime)
- Check logs: `tail -f storage/logs/laravel.log`

---

## Step 8: Publish Timetable to Live System (1 minute)

### In Version History section:
You should see: **Draft Version #1**

### Click "Publish" Button
```
This makes the timetable LIVE
```

### What happens:
```
✅ "Version #1 published successfully"
Status changes: Draft → Live
```

### Now your relief system will use this timetable!

---

## Step 9: Test Relief System - Create a Leave (2 minutes)

### Go to Leave Management:
```
URL: http://localhost:8000/leaves
```

### Or click menu: **Leave Management** → **Manage Leaves** → **Create New**

### Fill the form:
| Field | Value |
|-------|-------|
| **Teacher** | Mr Ahmad |
| **Start Date** | Tomorrow or next Monday |
| **End Date** | 3 days later |
| **Reason** | Testing |
| **Type** | Leave |

### Click "Create Leave"
```
✅ Leave created with status: Pending
```

---

## Step 10: Approve Leave - Relief Should Auto-Assign (2 minutes)

### Go to Leave Approvals:
```
URL: http://localhost:8000/leaves/approvals
```

### Or click menu: **Leave Management** → **Approve Leaves**

### You should see:
```
Mr Ahmad's leave request
Status: Pending
Dates: [your dates]
```

### Click "Approve" Button
```
This triggers relief system
```

### What happens:
```
✅ Leave status: Pending → Approved

Relief system runs:
  1. Finds Mr Ahmad's classes
  2. Checks timetable (from UniTime)
  3. Finds available relief teachers
  4. Checks their timetables (no conflicts)
  5. Assigns best relief
  6. Creates notifications
```

---

## Step 11: Verify Relief Assignment (1 minute)

### Go to Relief Dashboard:
```
URL: http://localhost:8000/relief
```

### Or click menu: **Relief Management** → **Dashboard**

### You should see:
```
Relief Assignment for Mr Ahmad's Leave:

Date: [leave date]
Original Teacher: Mr Ahmad
Assigned Relief: [Relief teacher name]
Status: Assigned ✅

With ZERO conflicts (checked against live UniTime timetable)
```

---

## Complete Test Flow - Summary

```
Browser Test Flow (15 minutes total):

1. ✅ Login as kp@school.com
2. ✅ Configure UniTime settings
3. ✅ Test Connection
4. ✅ Export to UniTime
5. ✅ Generate in UniTime (external)
6. ✅ Import Generated Timetable
7. ✅ Publish to Live
8. ✅ Create Leave
9. ✅ Approve Leave (triggers relief)
10. ✅ Verify Relief Assigned
11. ✅ Check for ZERO conflicts
```

---

## What You Should See

### Dashboard:
```
UniTime Integration
├── Settings: URL, credentials configured ✅
├── Test Connection: Success ✅
├── Export: Data sent to UniTime ✅
├── Version History:
│   └── Version #1 (LIVE)
│       ├── Generated: 2024-07-15 10:30
│       ├── Timetable Entries: 450 records
│       └── Status: Published ✅
```

### Leave Approvals:
```
Mr Ahmad's Leave
├── Dates: Jul 7-9
├── Status: Approved ✅
├── Relief: Automatically assigned ✅
```

### Relief Dashboard:
```
Active Reliefs
├── Date: Jul 7
│   ├── Mr Ahmad (absent)
│   ├── Relief Teacher: [Name]
│   ├── Class: Form 5A
│   ├── Period: 9:00-10:00
│   └── Conflict Check: ✅ CLEAR
├── Date: Jul 8
│   ├── Mr Ahmad (absent)
│   ├── Relief Teacher: [Name]
│   ├── Class: Form 5B
│   ├── Period: 10:00-11:00
│   └── Conflict Check: ✅ CLEAR
```

---

## Troubleshooting

### Problem: Can't login
**Solution:**
```bash
php artisan tinker
User::where('email','kp@school.com')->first()
```
If null: run `include 'setup_test_data.php'` again

### Problem: Dashboard shows error
**Solution:**
```bash
php artisan migrate
php artisan cache:clear
php artisan config:clear
```

### Problem: Test Connection fails
**Solution:**
- Check UniTime is running: http://localhost:8080/UniTime
- Check URL in settings is correct
- Check username/password
- Check firewall/network

### Problem: Export fails
**Solution:**
```bash
tail -f storage/logs/laravel.log
```
Check error message and fix

### Problem: Import shows "No data from UniTime"
**Solution:**
- Did you run UniTime solver and generate schedule?
- Check UniTime has data for your term
- Try exporting again, then generate in UniTime again

### Problem: Relief not assigned
**Solution:**
```bash
php artisan tinker
```
Then run:
```php
include 'diagnostic.php'
```
This will show:
- Mr Ahmad exists ✅
- Timetable entries exist ✅
- Relief candidates exist ✅
- Why relief not assigned

---

## Expected Timeline

| Step | Time | Status |
|------|------|--------|
| 1. Login | 30 sec | ✅ Quick |
| 2. Configure | 2 min | ✅ Fill form |
| 3. Test Connection | 1 min | ✅ One click |
| 4. Export | 1 min | ✅ One click |
| 5. UniTime Generate | 5 min | ⏳ Wait for solver |
| 6. Import | 2 min | ✅ One click |
| 7. Publish | 1 min | ✅ One click |
| 8. Create Leave | 2 min | ✅ Fill form |
| 9. Approve Leave | 1 min | ✅ One click |
| 10. Verify Relief | 1 min | ✅ Check dashboard |
| **TOTAL** | **~16 min** | ✅ **DONE** |

---

## Success Indicators

### ✅ Everything Working When You See:

1. **Dashboard shows:**
   - Settings saved ✅
   - Connection successful ✅
   - Version #1 (LIVE) ✅

2. **Relief shows:**
   - Relief assigned automatically ✅
   - Zero conflicts ✅
   - Correct teacher assigned ✅

3. **Logs show:**
   - No errors ✅
   - Successful export/import ✅
   - Relief assignment completed ✅

---

## Next Steps After Testing

### If everything works:
```
1. Add real school data
2. Schedule auto-sync: php artisan unitime:sync daily
3. Configure email notifications
4. Train staff to use Leave Management
5. Go live!
```

### If something fails:
```
1. Check logs: tail -f storage/logs/laravel.log
2. Run diagnostic: php artisan tinker → include 'diagnostic.php'
3. Check UniTime: http://localhost:8080/UniTime
4. Verify DB: php artisan tinker → check tables
5. If stuck, share error message
```

---

## Key Buttons Location

### Dashboard Buttons:
```
http://localhost:8000/unitime-integration/dashboard

[Save Settings] [Test Connection]
[Export to UniTime] [Import Generated Timetable] [Publish] [Preview] [Delete]
```

### Leave Management:
```
http://localhost:8000/leaves

[Create Leave] [My Leaves] [Pending Approvals] [Approved Leaves]
```

### Relief Dashboard:
```
http://localhost:8000/relief

[Active Reliefs] [History] [Reports] [Settings]
```

---

## Done! 🎉

You now have a complete end-to-end test flow in your browser.

**Next:** Click "Login" and start testing!
