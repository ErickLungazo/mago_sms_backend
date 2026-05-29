# Mago TVTC Student Management System - API Controllers Setup

## Overview
This document outlines the comprehensive API controller implementation for the Mago TVTC Student Management System with role-based access control (RBAC), input validation, and standardized response formatting.

## Setup Instructions

### 1. Create Form Request Files
Run the setup script to create all Form Request files:

```bash
cd mago-backend
php setup_all_requests.php
```

This will create the following Form Request classes in `app/Http/Requests/`:
- StudentRequest
- DepartmentRequest
- CourseRequest
- CourseUnitRequest
- StaffRequest
- SurveyRequest
- InterventionRequest
- CounsellingRequest
- JobPlacementRequest
- ClubRequest

### 2. Controllers Created/Updated

#### Core Controllers (11 total)

1. **StudentController** (`app/Http/Controllers/Api/StudentController.php`)
   - Filtering by: course_id, status, satisfaction, intake_year, search
   - RBAC: HOD sees only their department students
   - Methods: index, store, show, update, destroy

2. **DepartmentController** (`app/Http/Controllers/Api/DepartmentController.php`)
   - RBAC: Only admin/principal can create/update/delete
   - Methods: index (with counts), store, show, update, destroy

3. **CourseController** (`app/Http/Controllers/Api/CourseController.php`)
   - Includes unit count and student count in responses
   - RBAC: HOD/teacher can only see their department courses
   - Methods: index (with counts), store, show, update, destroy

4. **CourseUnitController** (`app/Http/Controllers/Api/CourseUnitController.php`)
   - NEW: Complete CRUD for course units
   - RBAC: HOD can manage their department's units
   - Methods: index, store, show, update, destroy

5. **StaffController** (`app/Http/Controllers/Api/StaffController.php`)
   - Email uniqueness validation
   - RBAC: HOD can manage only their department's staff
   - Methods: index (with counts), store, show, update, destroy

6. **SatisfactionSurveyController** (`app/Http/Controllers/Api/SatisfactionSurveyController.php`)
   - Public POST endpoint for kiosk submissions (no auth required)
   - Auto-updates student satisfaction field
   - Auto-creates interventions for "Unhappy" or "No retention" responses
   - RBAC: Career officers see all, teachers see none
   - Methods: index (filtered), store (public), show, update, destroy

7. **InterventionController** (`app/Http/Controllers/Api/InterventionController.php`)
   - RBAC: Only career officers and above can create/update
   - Default: shows pending/ongoing interventions
   - Methods: index (filtered by status), store, show, update, destroy

8. **CounsellingController** (`app/Http/Controllers/Api/CounsellingController.php`)
   - Counsellors see only their own sessions
   - RBAC: Teachers cannot access
   - Methods: index (counsellor-filtered), store, show, update, destroy

9. **JobPlacementController** (`app/Http/Controllers/Api/JobPlacementController.php`)
   - Returns employment rate, self-employed percentage, average salary
   - RBAC: Only career officers and above
   - Methods: index (with stats), store, show, update, destroy

10. **ClubController** (`app/Http/Controllers/Api/ClubController.php`)
    - RBAC: Admins/principals manage all, HODs manage their scope
    - Methods: index, store, show, update, destroy

11. **AnalyticsController** (`app/Http/Controllers/Api/AnalyticsController.php`)
    - NEW: Comprehensive dashboard data (READ-ONLY)
    - Returns: employment rate, satisfaction breakdown, influencer distribution, high-risk trends, departmental stats, intervention stats, counselling stats
    - RBAC: Admin/principal/career_officer only
    - Endpoint: GET `/analytics/career-insights`

## Response Format

All endpoints return standardized JSON responses:

### Success Response
```json
{
  "success": true,
  "data": {...},
  "message": "Operation successful"
}
```

### Error Response (Validation Failure)
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "field_name": ["error message"]
  }
}
```

### Pagination Response
```json
{
  "success": true,
  "data": {
    "data": [...],
    "current_page": 1,
    "per_page": 15,
    "total": 100,
    "last_page": 7
  },
  "message": "Items retrieved successfully"
}
```

## Role-Based Access Control (RBAC)

### Authorization Matrix

| Resource | Admin | Principal | HOD | Teacher | Career Officer | Counsellor |
|----------|-------|-----------|-----|---------|----------------|-----------|
| Students | CRUD* | CRUD* | R + Own | R | R | R |
| Departments | CRUD* | CRUD* | - | R | R | - |
| Courses | CRUD* | CRUD* | R + Own | R | R | - |
| Course Units | CRUD* | CRUD* | R + Own | R | - | - |
| Staff | CRUD* | CRUD* | R + Own | - | - | - |
| Satisfaction Surveys | CRUD* | CRUD* | - | - | R All | R Own |
| Interventions | CRUD* | CRUD* | - | - | CRUD* | - |
| Counselling Sessions | CRUD* | CRUD* | - | - | R | R + Own |
| Job Placements | CRUD* | CRUD* | - | - | CRUD* | - |
| Clubs | CRUD* | CRUD* | R + Own | R | - | - |
| Analytics | R | R | - | - | R | - |

Legend: CRUD* = Full access, R = Read-only, R + Own = Can only access own department's data, R All = Can see all, R + Own = Can only see own

## Key Features

### 1. Input Validation
All Form Requests include:
- Required field validation
- Type and format validation
- Foreign key existence checks
- Unique constraint enforcement
- Custom error messages

### 2. Error Handling
- Returns 401 for unauthorized access
- Returns 403 for forbidden actions
- Returns 422 for validation failures
- Returns 404 for not found resources
- Returns 204 for successful deletion (no content)

### 3. Authorization Checks
- Controller-level authorization using `authorize()` method
- Role-based authorization using `authorizeRoles()` helper
- Model policies can be added for fine-grained control

### 4. Relationships & Eager Loading
All controllers implement proper eager loading to prevent N+1 queries:
- Students load courses, departments, surveys, counselling sessions, interventions, placements
- Staff load departments, interventions, counselling sessions, clubs
- Courses load departments, units, students counts

### 5. Filtering & Search
Available filters by resource:
- **Students**: course_id, status, satisfaction, intake_year, search (name, id, id number)
- **Departments**: search (name, code)
- **Courses**: department_id, search (name)
- **Staff**: department_id, role_title, search (name, email)
- **Satisfaction Surveys**: student_id, satisfaction_rating, from_date, to_date
- **Interventions**: student_id, type, from_date, status
- **Counselling**: student_id, counsellor_staff_id, status, from_date, to_date
- **Job Placements**: student_id, placement_type, from_date
- **Clubs**: department_scope, search (name)

### 6. Pagination
All index endpoints support pagination with:
- Default 15 items per page
- Customizable via `per_page` query parameter
- Includes total count, current page, and last page

### 7. Automation
- **Survey → Intervention**: Automatically creates intervention when survey satisfaction is "Unhappy" or retention_intent is "No"
- **Survey → Student Update**: Updates student's satisfaction field when survey is created/updated

## API Endpoints

### Public Endpoints
- `POST /api/login` - User authentication
- `POST /api/satisfaction-surveys` - Submit survey (no auth required)

### Authenticated Endpoints
All protected routes require `Bearer <token>` in Authorization header:

```
# Departments
GET    /api/departments
POST   /api/departments
GET    /api/departments/{id}
PUT    /api/departments/{id}
DELETE /api/departments/{id}

# Courses
GET    /api/courses
POST   /api/courses
GET    /api/courses/{id}
PUT    /api/courses/{id}
DELETE /api/courses/{id}

# Course Units (NEW)
GET    /api/course-units
POST   /api/course-units
GET    /api/course-units/{id}
PUT    /api/course-units/{id}
DELETE /api/course-units/{id}

# Students
GET    /api/students?course_id=X&status=Y&satisfaction=Z&intake_year=A&search=B
POST   /api/students
GET    /api/students/{id}
PUT    /api/students/{id}
DELETE /api/students/{id}

# Staff
GET    /api/staff?department_id=X&role_title=Y&search=Z
POST   /api/staff
GET    /api/staff/{id}
PUT    /api/staff/{id}
DELETE /api/staff/{id}

# Clubs
GET    /api/clubs?department_scope=X&search=Y
POST   /api/clubs
GET    /api/clubs/{id}
PUT    /api/clubs/{id}
DELETE /api/clubs/{id}

# Counselling Sessions
GET    /api/counselling?student_id=X&status=Y&from_date=A&to_date=B
POST   /api/counselling
GET    /api/counselling/{id}
PUT    /api/counselling/{id}
DELETE /api/counselling/{id}

# Interventions
GET    /api/interventions?student_id=X&type=Y&status=Z&from_date=A
POST   /api/interventions
GET    /api/interventions/{id}
PUT    /api/interventions/{id}
DELETE /api/interventions/{id}

# Satisfaction Surveys
GET    /api/surveys?student_id=X&satisfaction_rating=Y&from_date=A&to_date=B
GET    /api/surveys/{id}
PUT    /api/surveys/{id}
DELETE /api/surveys/{id}

# Job Placements
GET    /api/job-placements?student_id=X&placement_type=Y&from_date=Z
POST   /api/job-placements
GET    /api/job-placements/{id}
PUT    /api/job-placements/{id}
DELETE /api/job-placements/{id}

# Analytics
GET    /api/analytics/career-insights
```

## Usage Examples

### Create a Student
```bash
curl -X POST http://localhost:8000/api/students \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{
    "id": "STU001",
    "name": "John Doe",
    "national_id_or_birth_cert": "12345678",
    "phone": "+254712345678",
    "county": "Nairobi",
    "gender": "Male",
    "intake_year": 2023,
    "course_id": 1,
    "special_needs_notes": null
  }'
```

### Filter Students
```bash
# Get active students in a course
curl "http://localhost:8000/api/students?course_id=1&status=Active&per_page=20" \
  -H "Authorization: Bearer <token>"

# Search students
curl "http://localhost:8000/api/students?search=John&per_page=10" \
  -H "Authorization: Bearer <token>"
```

### Submit Satisfaction Survey (Public)
```bash
curl -X POST http://localhost:8000/api/satisfaction-surveys \
  -H "Content-Type: application/json" \
  -d '{
    "student_id": "STU001",
    "satisfaction_rating": "Happy",
    "influencer": "Family",
    "retention_intent": "Yes",
    "primary_challenge": "Transport costs",
    "reason_text": "Generally satisfied with course content",
    "alternative_course_id": null
  }'
```

### Get Career Insights
```bash
curl "http://localhost:8000/api/analytics/career-insights" \
  -H "Authorization: Bearer <token>"
```

## Controller Base Class

All controllers extend `App\Http\Controllers\Controller` which provides:

### Helper Methods
```php
// Return success response
$this->successResponse($data, $message, $statusCode = 200)

// Return error response
$this->errorResponse($message, $errors = [], $statusCode = 400)

// Check if user has roles
$this->hasRole($roles)
$this->hasAllRoles($roles)

// Authorize access by roles
$this->authorizeRoles($roles)  // Throws 403 if not authorized
```

## Testing the API

### Using Postman
1. Import the API routes from `routes/api.php`
2. Set up variables for `token` and `base_url`
3. Create requests with proper headers:
   ```
   Authorization: Bearer {{token}}
   Accept: application/json
   ```

### Using curl
```bash
# Login
TOKEN=$(curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@example.com",
    "password": "password"
  }' | jq -r '.access_token')

# Use token in requests
curl "http://localhost:8000/api/students" \
  -H "Authorization: Bearer $TOKEN"
```

## Database Migrations

Ensure all models have the following fields in their migrations:
- `created_by` (nullable, foreign key to users)
- `updated_by` (nullable, foreign key to users)
- `deleted_at` (nullable, for soft deletes)

These fields are automatically set by the controllers.

## Common Issues & Solutions

### 1. Unauthorized (401)
- Ensure token is included in Authorization header
- Check token is valid and not expired

### 2. Forbidden (403)
- User does not have required role
- Check RBAC matrix above

### 3. Validation Failed (422)
- Check error response for specific field errors
- Ensure all required fields are provided
- Verify foreign keys exist

### 4. Not Found (404)
- Resource ID doesn't exist
- Check ID is correct

## Next Steps

1. Run database migrations if not already done
2. Seed test data using factories/seeders
3. Test each endpoint with Postman or curl
4. Set up API documentation (OpenAPI/Swagger)
5. Implement request rate limiting
6. Add logging and monitoring

## Files Modified/Created

**Modified:**
- `app/Http/Controllers/Controller.php` - Added base response methods
- `routes/api.php` - Added CourseUnitController route
- 7 existing controllers updated with RBAC and filtering

**Created:**
- `app/Http/Controllers/Api/CourseUnitController.php` (NEW)
- 10 Form Request classes (requires running setup script)

**Setup Scripts:**
- `setup_all_requests.php` - Creates all Form Request files
- `setup_requests.php` - Alternative setup script
- `setup.bat` - Windows batch script helper

---

**Version**: 1.0  
**Last Updated**: 2024  
**Status**: Ready for testing
