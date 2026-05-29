# Mago TVTC - Backend API Setup Guide

## Overview

This is a Laravel 13 API backend for the Mago TVTC Student Management System with complete role-based access control (RBAC), satisfaction surveys, career guidance, counselling, and job placement tracking.

## Database Setup

### Switching to PostgreSQL

The system is configured for **PostgreSQL** (production-ready, better performance).

**Prerequisites:**

- PostgreSQL 12+ installed locally
- psql command available

**Setup:**

```bash
# 1. Create PostgreSQL database
createdb mago_sms

# 2. Create user (optional but recommended)
psql -d postgres -c "CREATE USER mago WITH PASSWORD 'postgres';"
psql -d postgres -c "GRANT ALL PRIVILEGES ON DATABASE mago_sms TO mago;"

# 3. Update .env with PostgreSQL credentials
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=mago_sms
DB_USERNAME=postgres
DB_PASSWORD=postgres

# 4. Run migrations
php artisan migrate

# 5. Seed test data
php artisan db:seed --class=MagoSeeder
```

## API Endpoints

### Authentication

- **POST** `/api/login` - Login with email/password
- **POST** `/api/logout` - Logout (requires auth token)
- **GET** `/api/me` - Get authenticated user info

### Students

- **GET** `/api/students` - List students (filtered by role)
- **POST** `/api/students` - Create student
- **GET** `/api/students/{id}` - Get student details
- **PUT** `/api/students/{id}` - Update student
- **DELETE** `/api/students/{id}` - Delete student

### Departments

- **GET** `/api/departments` - List departments
- **POST** `/api/departments` - Create department (admin/principal only)
- **GET** `/api/departments/{id}` - Get department
- **PUT** `/api/departments/{id}` - Update department
- **DELETE** `/api/departments/{id}` - Delete department

### Courses

- **GET** `/api/courses` - List courses
- **POST** `/api/courses` - Create course
- **GET** `/api/courses/{id}` - Get course
- **PUT** `/api/courses/{id}` - Update course
- **DELETE** `/api/courses/{id}` - Delete course

### Course Units

- **GET** `/api/course-units` - List units
- **POST** `/api/course-units` - Create unit
- **GET** `/api/course-units/{id}` - Get unit
- **PUT** `/api/course-units/{id}` - Update unit
- **DELETE** `/api/course-units/{id}` - Delete unit

### Staff

- **GET** `/api/staff` - List staff
- **POST** `/api/staff` - Create staff member
- **GET** `/api/staff/{id}` - Get staff details
- **PUT** `/api/staff/{id}` - Update staff
- **DELETE** `/api/staff/{id}` - Delete staff

### Satisfaction Surveys (Core Feature)

- **GET** `/api/surveys` - List surveys (requires auth)
- **POST** `/api/satisfaction-surveys` - Submit survey (public for kiosks!)
- **GET** `/api/surveys/{id}` - Get survey
- **PUT** `/api/surveys/{id}` - Update survey
- **DELETE** `/api/surveys/{id}` - Delete survey

### Interventions

- **GET** `/api/interventions` - List interventions
- **POST** `/api/interventions` - Create intervention (auto-triggered for "Unhappy" students)
- **GET** `/api/interventions/{id}` - Get intervention
- **PUT** `/api/interventions/{id}` - Update intervention
- **DELETE** `/api/interventions/{id}` - Delete intervention

### Counselling Sessions

- **GET** `/api/counselling` - List sessions
- **POST** `/api/counselling` - Create session
- **GET** `/api/counselling/{id}` - Get session
- **PUT** `/api/counselling/{id}` - Update session
- **DELETE** `/api/counselling/{id}` - Delete session

### Clubs & Societies

- **GET** `/api/clubs` - List clubs
- **POST** `/api/clubs` - Create club
- **GET** `/api/clubs/{id}` - Get club
- **PUT** `/api/clubs/{id}` - Update club
- **DELETE** `/api/clubs/{id}` - Delete club

### Job Placements

- **GET** `/api/job-placements` - List placements
- **POST** `/api/job-placements` - Create placement
- **GET** `/api/job-placements/{id}` - Get placement
- **PUT** `/api/job-placements/{id}` - Update placement
- **DELETE** `/api/job-placements/{id}` - Delete placement

### Analytics (Dashboard)

- **GET** `/api/analytics/career-insights` - Get dashboard metrics
    - Employment rate, satisfaction stats, departmental breakdowns, etc.

## Roles & Permissions

| Role               | Permissions                                          |
| ------------------ | ---------------------------------------------------- |
| **admin**          | Full system access                                   |
| **principal**      | Full access except user permissions management       |
| **hod**            | Only own department students/staff/courses           |
| **teacher**        | View only own department students/courses            |
| **career_officer** | All students, surveys, interventions, job placements |
| **counsellor**     | Only their own counselling sessions                  |

## Response Format

All endpoints return consistent JSON:

**Success Response:**

```json
{
  "success": true,
  "data": {...},
  "message": "Operation successful"
}
```

**Error Response:**

```json
{
    "success": false,
    "message": "Error message",
    "errors": {
        "field_name": ["Error details"]
    }
}
```

## Development

**Start dev server:**

```bash
composer dev
```

This runs:

- PHP artisan serve (port 8000)
- Queue listener
- Logs viewer
- Vite (frontend hot reload)

**Run migrations only:**

```bash
php artisan migrate
```

**Rollback migrations:**

```bash
php artisan migrate:rollback
```

**Fresh database:**

```bash
php artisan migrate:fresh --seed
```

## Key Controllers

All controllers are in `app/Http/Controllers/Api/`:

- `StudentController` - Student CRUD with role-based filtering
- `DepartmentController` - Department management
- `CourseController` - Course management
- `StaffController` - Staff/teacher management
- `SatisfactionSurveyController` - Kiosk-friendly public endpoint
- `InterventionController` - Auto-triggered interventions
- `CounsellingController` - Session tracking
- `JobPlacementController` - Employment tracking
- `ClubController` - Clubs & societies
- `AnalyticsController` - Dashboard data
- `AuthController` - Authentication (Sanctum)

## Database Features

- **Soft Deletes** - Records can be restored
- **Audit Columns** - Track who created/updated each record
- **Indexes** - Optimized for common queries
- **Relationships** - Fully defined Eloquent relationships

## Next Steps

1. ✅ Database migrations enhanced
2. ✅ All models with soft deletes
3. ✅ API controllers implemented
4. ⏳ Connect React frontend
5. ⏳ Setup role-based middleware
6. ⏳ Write comprehensive tests
7. ⏳ Deploy to staging/production

See `../mago-frontend/` for React integration.
