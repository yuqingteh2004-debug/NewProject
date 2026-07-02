# PHASE 1: UniTime Integration - Deployment Instructions

## ⚡ QUICK START (5 Minutes)

### Step 1: Run Migrations & Seeding

```bash
# Create all tables
php artisan migrate --path=database/migrations/2026_01_15_000001_create_rivervale_schema.php

# Seed 200 teachers, 24 classes, 30 rooms
php artisan db:seed --class=RivervaleSchoolSeeder

# Verify data
php artisan tinker
> Teacher::count()  // Should show 200
> SchoolClass::count()  // Should show 24
> Room::count()  // Should show 30
```

### Step 2: Upload to UniTime

Visit: `http://localhost:8000/unitime-integration/step1-upload`

- Uploads 200 teachers to UniTime
- Uploads 24 classes to UniTime
- Uploads 30 rooms to UniTime

**Response:** Shows success/failure for each upload

---

## 📋 STEP-BY-STEP INTEGRATION PROCESS

### Phase 1A: Database Setup ✅

1. **Create all database tables:**
```bash
php artisan migrate
```

2. **Seed Rivervale data:**
```bash
php artisan db:seed --class=RivervaleSchoolSeeder
```

**Result:**
- 200 Teachers (with departments, subjects, roles)
- 24 School Classes (4A-4H, 5A-5H, 6A-6H)
- 30 Rooms (classrooms + special rooms)
- Ready for UniTime

---

### Phase 1B: Upload to UniTime 🔄

**URL:** `/unitime-integration/step1-upload`

This step:
1. Reads all teachers from database
2. Reads all rooms from database
3. Reads all classes from database
4. Converts to XML format
5. Uploads to UniTime Server (http://localhost:8888)

**Expected Output:**
```
Teachers/Staff: ✓ Uploaded
Rooms/Buildings: ✓ Uploaded
Classes/Offerings: ✓ Uploaded
```

---

### Phase 1C: Generate Timetable in UniTime ⚙️

**This is MANUAL:**

1. Go to: `http://localhost:8888/UniTime/login.action`
   - Username: `admin`
   - Password: `admin`

2. Navigate to: **Solver** → **Generate Timetable**

3. Configure:
   - Academic Session: 2024 Spring
   - Select all departments
   - Constraints: Check "Avoid conflicts"

4. Click: **Run Solver**
   - Wait 5-30 minutes for generation

5. When done, **Export to XML**:
   - Solver → Export Schedule → Choose XML format
   - Download file (e.g., `timetable-export.xml`)

---

### Phase 1D: Import Timetable into Laravel 📥

**URL:** `/unitime-integration/step3-import` (POST)

**How to:**
1. In admin panel, go to UniTime Integration
2. Upload the XML file from Step 1C
3. System imports timetable into Laravel database

**Result:**
- All classes assigned to teachers
- All periods scheduled
- All rooms assigned
- Ready for relief system

---

### Phase 1E: Validate Timetable ✔️

**URL:** `/unitime-integration/step4-validate`

Checks for:
- ✅ No teacher conflicts (same teacher 2 places at once)
- ✅ No room conflicts (same room 2 classes at once)
- ✅ All classes assigned to teacher
- ✅ All classes assigned to room
- ✅ All periods covered

---

## 📊 VERIFICATION

After Phase 1 complete:

```bash
php artisan tinker

# Check data
> Timetable::count()  // Should show ~1500+ (24 classes × 5 days × several periods)
> Teacher::count()    // Should show 200
> SchoolClass::count() // Should show 24
> Room::count()       // Should show 30

# Sample a timetable
> $t = Timetable::with(['teacher', 'schoolClass', 'room'])->first()
> $t->teacher->name
> $t->schoolClass->class_code
> $t->room->room_number
```

---

## 🐛 TROUBLESHOOTING

### Error: "Cannot connect to UniTime"

```bash
# Check if UniTime is running
curl http://localhost:8888/UniTime/login.action

# If not running, start Docker containers
docker-compose up -d

# Wait 30 seconds, then check again
```

### Error: "XML Upload Failed"

- Check `.env` file has correct UNITIME credentials
- Verify UNITIME_USERNAME and UNITIME_PASSWORD
- Ensure UniTime Data Exchange API is enabled

### Error: "No timetable entries imported"

- Verify XML file format is correct
- Check teacher IDs match between systems
- Ensure class codes match exactly

---

## ✅ COMPLETION CHECKLIST

- [ ] Database migrations ran successfully
- [ ] RivervaleSchoolSeeder ran successfully (200 teachers)
- [ ] Verified data in database (php artisan tinker)
- [ ] Uploaded data to UniTime
- [ ] Generated timetable in UniTime (30 mins)
- [ ] Exported XML from UniTime
- [ ] Imported timetable into Laravel
- [ ] Validated timetable (no conflicts)
- [ ] Verified timetable in database
- [ ] Phase 1 COMPLETE! ✅

---

## NEXT STEPS AFTER PHASE 1

Once Phase 1 is complete:

1. **Phase 2:** Build Timetable Admin UI (edit, modify)
2. **Phase 3:** Build Relief Algorithm (auto-assign relief)
3. **Phase 4:** Build Leave & Relief UI
4. **Phase 5:** Add Notifications & Email

---

## 📚 FILE REFERENCE

| File | Purpose |
|------|---------|
| `database/migrations/2026_01_15_000001_create_rivervale_schema.php` | Database schema |
| `database/seeders/RivervaleSchoolSeeder.php` | Seed 200 teachers + data |
| `app/Models/Teacher.php` | Teacher model |
| `app/Models/Timetable.php` | Timetable model |
| `app/Models/SchoolClass.php` | Class model |
| `app/Models/Room.php` | Room model |
| `app/Http/Controllers/UniTimeIntegrationController.php` | Phase 1 UI |
| `app/Services/UniTimeService.php` | UniTime API client |
| `app/Services/UniTimeXmlService.php` | XML generation |
