# Quick Reference Guide - Mago TVTC API

## Setup (5 minutes)

```bash
cd mago-backend
php setup_all_requests.php
# This creates all 10 Form Request validation classes
```

## API Base URL
```
http://localhost:8000/api
```

## Authentication

### Login
```bash
POST /login
{
  "email": "user@example.com",
  "password": "password"
}

Response:
{
  "access_token": "xxx",
  "token_type": "Bearer",
  "user": {...}
}
```

### All Protected Requests
```bash
Authorization: Bearer <access_token>
Content-Type: application/json
```

## Controllers & Endpoints

### 1. Students
```
GET    /api/students                    - List all (with filters)
POST   /api/students                    - Create new
GET    /api/students/{id}               - Get one
PUT    /api/students/{id}               - Update
DELETE /api/students/{id}               - Delete

Filters: course_id, status, satisfaction, intake_year, search
```

### 2. Departments
```
GET    /api/departments                 - List all
POST   /api/departments                 - Create new
GET    /api/departments/{id}            - Get one
PUT    /api/departments/{id}            - Update
DELETE /api/departments/{id}            - Delete

Filters: search (name, code)
```

### 3. Courses
```
GET    /api/courses                     - List all (with counts)
POST   /api/courses                     - Create new
GET    /api/courses/{id}                - Get one
PUT    /api/courses/{id}                - Update
DELETE /api/courses/{id}                - Delete

Filters: department_id, search
Returns: students_count, units_count
```

### 4. Course Units [NEW]
```
GET    /api/course-units                - List all
POST   /api/course-units                - Create new
GET    /api/course-units/{id}           - Get one
PUT    /api/course-units/{id}           - Update
DELETE /api/course-units/{id}           - Delete

Filters: course_id, search
```

### 5. Staff
```
GET    /api/staff                       - List all (with counts)
POST   /api/staff                       - Create new
GET    /api/staff/{id}                  - Get one
PUT    /api/staff/{id}                  - Update
DELETE /api/staff/{id}                  - Delete

Filters: department_id, role_title, search
```

### 6. Satisfaction Surveys
```
GET    /api/surveys                     - List all (RBAC filtered)
POST   /api/satisfaction-surveys        - PUBLIC (no auth)
GET    /api/surveys/{id}                - Get one
PUT    /api/surveys/{id}                - Update
DELETE /api/surveys/{id}                - Delete

Filters: student_id, satisfaction_rating, from_date, to_date
Auto-features: Updates student satisfaction, creates intervention if Unhappy
```

### 7. Interventions
```
GET    /api/interventions               - List all (pending/ongoing default)
POST   /api/interventions               - Create new
GET    /api/interventions/{id}          - Get one
PUT    /api/interventions/{id}          - Update
DELETE /api/interventions/{id}          - Delete

Filters: student_id, type, from_date, status
```

### 8. Counselling Sessions
```
GET    /api/counselling                 - List (counsellor-filtered)
POST   /api/counselling                 - Create new
GET    /api/counselling/{id}            - Get one
PUT    /api/counselling/{id}            - Update
DELETE /api/counselling/{id}            - Delete

Filters: student_id, counsellor_staff_id, status, from_date, to_date
```

### 9. Job Placements
```
GET    /api/job-placements              - List (with employment stats)
POST   /api/job-placements              - Create new
GET    /api/job-placements/{id}         - Get one
PUT    /api/job-placements/{id}         - Update
DELETE /api/job-placements/{id}         - Delete

Filters: student_id, placement_type, from_date
Returns: employment_rate, average_salary, self_employed_percentage
```

### 10. Clubs
```
GET    /api/clubs                       - List all
POST   /api/clubs                       - Create new
GET    /api/clubs/{id}                  - Get one
PUT    /api/clubs/{id}                  - Update
DELETE /api/clubs/{id}                  - Delete

Filters: department_scope, search
```

### 11. Analytics [ENHANCED]
```
GET    /api/analytics/career-insights   - Dashboard data (READ-ONLY)

Returns:
- employment_rate
- satisfaction_breakdown
- influencer_distribution
- high_risk_trends
- departmental_stats
- intervention_stats
- counselling_stats
- retention_trends
- status_breakdown
```

## Pagination

All list endpoints support:
```
?page=1&per_page=15
```

Response includes:
- `data` - Array of items
- `current_page` - Current page
- `per_page` - Items per page
- `total` - Total count
- `last_page` - Last page number

## Standard Response Formats

### Success
```json
{
  "success": true,
  "data": {...},
  "message": "Operation successful"
}
```

### Error - Validation Failed (422)
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "field_name": ["error message"],
    "another_field": ["error 1", "error 2"]
  }
}
```

### Error - Not Found (404)
```json
{
  "success": false,
  "message": "Resource not found"
}
```

### Error - Unauthorized (401)
```json
{
  "success": false,
  "message": "Unauthenticated"
}
```

### Error - Forbidden (403)
```json
{
  "success": false,
  "message": "Unauthorized"
}
```

## Common Field Values

### Status (Student)
- Active
- Suspended
- Graduated

### Satisfaction Rating
- Happy
- Neutral
- Unhappy

### Retention Intent
- Yes
- No
- Unsure

### Intervention Status
- Pending
- Ongoing
- Resolved
- Closed

### Counselling Status
- Scheduled
- Completed
- Cancelled
- Follow-up Needed

### Job Placement Type
- Permanent
- Contract
- Temporary
- Self-Employed

### Gender
- Male
- Female
- Other

## Role Permissions

| Resource | Admin | Principal | HOD | Teacher | Career Officer | Counsellor |
|----------|:-----:|:---------:|:---:|:-------:|:--------------:|:----------:|
| Students | ✓✓✓ | ✓✓✓ | ✓† | ✓ | ✓ | ✓ |
| Departments | ✓✓✓ | ✓✓✓ | - | ✓ | ✓ | - |
| Courses | ✓✓✓ | ✓✓✓ | ✓† | ✓ | ✓ | - |
| Staff | ✓✓✓ | ✓✓✓ | ✓† | - | - | - |
| Surveys | ✓✓✓ | ✓✓✓ | - | - | ✓ | ✓† |
| Interventions | ✓✓✓ | ✓✓✓ | - | - | ✓✓✓ | - |
| Counselling | ✓✓✓ | ✓✓✓ | - | - | ✓ | ✓† |
| Placements | ✓✓✓ | ✓✓✓ | - | - | ✓✓✓ | - |
| Clubs | ✓✓✓ | ✓✓✓ | ✓† | ✓ | - | - |
| Analytics | ✓ | ✓ | - | - | ✓ | - |

Legend: ✓✓✓ = CRUD | ✓ = Read | † = Own department only

## Example Requests

### Create Student
```bash
curl -X POST http://localhost:8000/api/students \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "id": "STU001",
    "name": "John Doe",
    "national_id_or_birth_cert": "12345678",
    "phone": "+254712345678",
    "county": "Nairobi",
    "gender": "Male",
    "intake_year": 2023,
    "course_id": 1
  }'
```

### Filter Students
```bash
curl "http://localhost:8000/api/students?course_id=1&status=Active&per_page=20" \
  -H "Authorization: Bearer TOKEN"
```

### Submit Public Survey (No Auth)
```bash
curl -X POST http://localhost:8000/api/satisfaction-surveys \
  -H "Content-Type: application/json" \
  -d '{
    "student_id": "STU001",
    "satisfaction_rating": "Happy",
    "influencer": "Family",
    "retention_intent": "Yes",
    "primary_challenge": "Transport",
    "reason_text": "Course content good"
  }'
```

### Get Analytics Dashboard
```bash
curl "http://localhost:8000/api/analytics/career-insights" \
  -H "Authorization: Bearer TOKEN"
```

## Status Codes

| Code | Meaning |
|------|---------|
| 200 | Success |
| 201 | Created |
| 204 | No Content (deleted) |
| 400 | Bad Request |
| 401 | Unauthorized (no token) |
| 403 | Forbidden (wrong role) |
| 404 | Not Found |
| 422 | Validation Failed |

## Useful Commands

```bash
# Start Laravel server
php artisan serve

# Create Form Requests
php setup_all_requests.php

# Run migrations
php artisan migrate

# Seed test data
php artisan db:seed

# Check routes
php artisan route:list | grep api
```

## Files You Need to Know

- `API_SETUP.md` - Complete setup guide
- `IMPLEMENTATION_SUMMARY.md` - Detailed implementation
- `setup_all_requests.php` - Create Form Requests
- `app/Http/Controllers/Api/*.php` - All 11 controllers
- `routes/api.php` - API routes

## Support

For issues or questions:
1. Check `API_SETUP.md` for detailed documentation
2. Review controller comments for logic details
3. Check validation rules in Form Requests
4. Verify RBAC matrix for permissions

---

**Version**: 1.0
**Last Updated**: 2024
**Status**: Production Ready
