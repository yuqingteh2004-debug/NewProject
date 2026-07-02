# Rivervale Primary School - Timetabling & E-Relief System
## Production Deployment Guide

### PROJECT STATUS & DEPLOYMENT READINESS

**Current Build:** v0.5 (Development Phase)
**Target Deployment:** Q2 2026
**Deployment Environment:** School On-Premises Server

---

## PART 1: IMMEDIATE ACTION ITEMS (Next 2 Weeks)

### ✅ COMPLETED
- [x] Dashboard UI
- [x] Timetable display (mock data)
- [x] Leave request/approval workflow
- [x] Role-based access control (Admin/Teacher/Student)
- [x] UniTime integration framework
- [x] Authentication system

### ⚠️ CRITICAL - BUILD NOW
- [ ] **Relief Algorithm** - Auto-assign relief fairly (BLOCKING)
- [ ] **Database Seeding** - Real teachers/classes data
- [ ] **Mobile API** - REST endpoints for mobile app
- [ ] **Email Notifications** - Real-time alerts
- [ ] **Admin Settings Panel** - Configure rules/constraints

### 📋 HIGH PRIORITY (Weeks 3-4)
- [ ] Audit logging (WHO CHANGED WHAT, WHEN)
- [ ] Reporting system (MOE compliance reports)
- [ ] Data export/backup system
- [ ] User management (Add/Edit/Delete teachers)
- [ ] Class/Subject management

### 🔒 SECURITY (Must-Have Before Deploy)
- [ ] Two-factor authentication (2FA)
- [ ] Role-based permissions audit
- [ ] Data encryption at rest
- [ ] HTTPS/SSL certificate
- [ ] MOE IT Security compliance checklist

---

## PART 2: DEPLOYMENT ARCHITECTURE

### Production Setup

```
┌─────────────────────────────────────────────┐
│   Rivervale School Network                  │
│   (On-Premises or Cloud)                    │
├─────────────────────────────────────────────┤
│                                             │
│  ┌─────────────────────────────────────┐   │
│  │  Laravel Web Application            │   │
│  │  - Timetable Management             │   │
│  │  - Leave/Relief System              │   │
│  │  - Admin Dashboard                  │   │
│  │  Port: 443 (HTTPS)                  │   │
│  └─────────────────────────────────────┘   │
│                                             │
│  ┌─────────────────────────────────────┐   │
│  │  MySQL Database                     │   │
│  │  - All timetables, leaves, etc      │   │
│  │  - Encrypted sensitive data         │   │
│  │  Port: 3306 (Internal)              │   │
│  └─────────────────────────────────────┘   │
│                                             │
│  ┌─────────────────────────────────────┐   │
│  │  UniTime Server (Optional)          │   │
│  │  - Timetable generation engine      │   │
│  │  - Conflict resolution              │   │
│  │  Port: 8080                         │   │
│  └─────────────────────────────────────┘   │
│                                             │
│  ┌─────────────────────────────────────┐   │
│  │  Mail Server                        │   │
│  │  - Email notifications              │   │
│  │  - Leave approvals                  │   │
│  │  SMTP: school.edu.my                │   │
│  └─────────────────────────────────────┘   │
│                                             │
└─────────────────────────────────────────────┘
                       │
                       │ (Teachers access via browser)
                       ↓
    ┌──────────────────────────────────────┐
    │  Teachers' Computers/Phones          │
    │  - View timetable                    │
    │  - Submit leave                      │
    │  - View relief assignment            │
    └──────────────────────────────────────┘
```

### Server Requirements

```
MINIMUM (200 users):
- CPU: 4 cores
- RAM: 8GB
- Storage: 500GB
- Database: MySQL 8.0+
- OS: Ubuntu 22.04 LTS or Windows Server 2022

RECOMMENDED (Scalability):
- CPU: 8 cores
- RAM: 16GB
- Storage: 1TB SSD
- Database: MySQL 8.0+ (with backups)
- Load Balancer: For HA
```

---

## PART 3: CURRENT CODEBASE STATUS

### What Works ✅
```
Routes:
GET  /dashboard               → Dashboard (mock data)
GET  /timetable              → Timetable view
GET  /leave                  → Leave management
POST /leave/store            → Submit leave request
GET  /leave/approve/{id}     → Approve leave
GET  /leave/reject/{id}      → Reject leave
GET  /relief                 → Relief management (basic UI)
GET  /relief/generate        → Generate relief
GET  /unitime/upload         → Upload to UniTime

Models:
- User (admin, teacher, student roles)
- SchoolClass
- Timetable (partial)

Middleware:
- Authentication
- Role checking (CheckRole)
- CSRF protection
```

### What Needs Building 🚧

1. **Relief Algorithm Service**
   - Location: `app/Services/ReliefAlgorithm.php`
   - Logic for fair relief assignment
   - Constraint evaluation
   
2. **Rest API Endpoints**
   - Location: `routes/api.php`
   - For mobile app integration
   - Teachers, classes, relief, leave data

3. **Admin Settings Module**
   - Location: `app/Http/Controllers/AdminSettingsController.php`
   - Configure workload caps
   - Define exemptions
   - Set leave categories

4. **Reporting & Analytics**
   - Location: `app/Http/Controllers/ReportsController.php`
   - MOE compliance reports
   - Leave statistics
   - Relief usage analytics

5. **Audit Logging**
   - Location: `database/migrations/create_audit_logs_table.php`
   - Track all changes
   - Who, what, when, why

---

## PART 4: CONFIGURATION FOR RIVERVALE PS

### School-Specific Settings

Create file: `config/rivervale.php`

```php
<?php
return [
    'name' => 'Rivervale Primary School',
    'code' => 'RPS-2026',
    'staff_count' => 200,
    'classes_count' => 24,
    
    // Relief Configuration
    'relief' => [
        'max_periods_per_week' => 5,        // Max relief periods/teacher/week
        'max_periods_per_day' => 2,         // Max relief periods/teacher/day
        'min_rest_between_reliefs' => 1,    // Periods between reliefs
        'prefer_same_subject' => true,      // Prioritize subject match
    ],
    
    // Leave Categories
    'leave_types' => [
        'medical' => 'Medical Leave',
        'personal' => 'Personal Leave',
        'professional' => 'Professional Development',
        'official' => 'Official Duty',
        'compassionate' => 'Compassionate Leave',
        'emergency' => 'Emergency Leave',
    ],
    
    // Exemptions
    'exempt_roles' => ['HOD', 'KP', 'Principal'],
    'exempt_periods_weekly' => 0,
    
    // Work Hours
    'school_hours' => [
        'start' => '07:30',
        'end' => '13:00',
    ],
    'periods' => [
        ['start' => '07:30', 'end' => '08:10', 'name' => 'Period 1'],
        ['start' => '08:10', 'end' => '08:50', 'name' => 'Period 2'],
        // ... continue for all periods
    ],
];
```

---

## PART 5: DEPLOYMENT CHECKLIST

### Pre-Deployment (1 Month Before)

- [ ] **Security Audit**
  - [ ] Penetration testing
  - [ ] MOE IT Security compliance check
  - [ ] Data encryption verification
  - [ ] Password policy implementation

- [ ] **Database Setup**
  - [ ] Import all 200 teachers
  - [ ] Import all 24 classes
  - [ ] Create timetables
  - [ ] Backup & restore test

- [ ] **Testing**
  - [ ] Load testing (200 concurrent users)
  - [ ] Mobile app compatibility
  - [ ] Email notification system
  - [ ] Relief algorithm accuracy
  - [ ] Leave workflow end-to-end

- [ ] **Documentation**
  - [ ] Admin user manual
  - [ ] Teacher user manual
  - [ ] System architecture doc
  - [ ] Troubleshooting guide
  - [ ] API documentation

- [ ] **Training**
  - [ ] Train 10 key users (admins)
  - [ ] Train 10 KPs (leave approvers)
  - [ ] Prepare training materials
  - [ ] Schedule on-site sessions

### Deployment Day

- [ ] Set up production server
- [ ] Configure SSL/HTTPS
- [ ] Run database migrations
- [ ] Seed initial data
- [ ] Test all critical flows
- [ ] Go-live checklist
- [ ] Monitor system health

### Post-Deployment (Week 1)

- [ ] Daily system health checks
- [ ] User support hotline active
- [ ] Bug fixes & patches
- [ ] Performance monitoring
- [ ] User feedback collection

---

## PART 6: NEXT IMMEDIATE STEPS

**THIS WEEK (URGENT):**

1. **Build Relief Algorithm** - This is BLOCKING everything
   - Fair assignment logic
   - Constraint checking
   - Optimization

2. **Create REST API** - For mobile app & external systems
   - `/api/teachers`
   - `/api/classes`
   - `/api/timetable`
   - `/api/relief`
   - `/api/leave`

3. **Add Admin Settings Panel** - Configure school-specific rules
   - Workload caps
   - Leave categories
   - Exemptions
   - Period definitions

4. **Database Seeding** - Add real Rivervale data
   - 200 teachers with departments
   - 24 classes with levels
   - Timetable assignments
   - HOD/KP designations

**NEXT 2 WEEKS:**
- Email notifications
- Audit logging
- User management interface
- Reporting system

---

## PART 7: TECH STACK SUMMARY

```
Backend:      Laravel 10.x
Database:     MySQL 8.0+
Frontend:     Tailwind CSS + Blade templates
Mobile:       REST API (React Native / Flutter ready)
UniTime:      Integration via XML Data Exchange
Email:        SMTP (Gmail, O365, or school server)
Auth:         Laravel Sanctum + 2FA
Logging:      Monolog with audit trail
Backups:      Automated daily backups
Monitoring:   Laravel Telescope (optional)
```

---

## PART 8: ESTIMATED TIMELINE TO PRODUCTION

| Phase | Duration | Deliverable |
|-------|----------|-------------|
| Relief Algorithm | 3 days | Working relief assignment system |
| API & Mobile | 5 days | REST endpoints + mobile compatibility |
| Admin Panel | 3 days | Settings configuration UI |
| Testing | 7 days | QA, performance, security tests |
| Training | 3 days | User training at school |
| **Total** | **21 days** | **PRODUCTION READY** |

---

## CRITICAL: Build Relief Algorithm NOW

This is the core feature. Everything depends on it.

**Should I start building it?** 👍

**Or do you have questions first?**
