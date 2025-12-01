# logbook/api.md

# Logbook Mobile API Documentation

**Version:** 1.0.0  
**Last Updated:** November 2025

## Base URL

**Development:**
```
http://localhost:8000/api/v1
```
**Production:**
```
https://api.yourdomain.com/api/v1
```

## Authentication

The API uses **Laravel Sanctum** for authentication. All requests to protected endpoints must include the bearer token in the `Authorization` header.

```
Authorization: Bearer {your_access_token}
```

## Response Format

All API responses follow a consistent JSON envelope structure:

```json
{
    "status": "success|error",
    "message": "Human readable description of the response",
    "data": {},        
    "errors": {}       
}
```

## API Endpoints

### 1. Authentication

#### Register User
Create a new user account.

**Endpoint:** `POST /register`
**Access:** Public
**Body:**
```json
{
    "name": "John Doe",
    "username": "johndoe",
    "email": "john@example.com",
    "password": "password123",
    "gelar": "S.T.",
    "position": 1,
    "access_level": "operator",
    "phone_number": "0812345678",
    "address": "Jl. Merdeka",
    "city": "Jakarta",
    "state": "DKI Jakarta",
    "zip_code": "10110",
    "country": "Indonesia"
}
```

#### Login
Authenticate a user and retrieve a token.

**Endpoint:** `POST /login`
**Access:** Public
**Body:**
```json
{
    "login": "johndoe",
    "password": "password123",
    "device_name": "Samsung S23",
    "device_info": {}
}
```

#### Logout
Invalidate the current token.

**Endpoint:** `POST /logout`
**Headers:** `Authorization: Bearer {token}`

#### Get Profile
Get currently logged-in user details.

**Endpoint:** `GET /profile`
**Headers:** `Authorization: Bearer {token}`

#### Update Profile
Update current user details.

**Endpoint:** `PUT /profile`
**Body:** (Same fields as Register, all optional)

#### Change Password

**Endpoint:** `POST /change-password`
**Headers:** `Authorization: Bearer {token}`
**Body:**
```json
{
    "current_password": "oldpassword",
    "new_password": "newpassword",
    "new_password_confirmation": "newpassword"
}
```

### 2. Logbooks (Main Feature)

#### Get All Logbooks
Retrieve a paginated list of logbooks.

**Endpoint:** `GET /logbooks`
**Query Parameters:** `unit_id`, `start_date`, `end_date`, `shift`, `is_approved`, `my_logbooks`, `sort_by`, `sort_order`, `per_page`

#### Get Specific Logbook
**Endpoint:** `GET /logbooks/{id}`

#### Create Logbook
**Endpoint:** `POST /logbooks`
**Body:**
```json
{
    "unit_id": 1,
    "date": "2025-11-27",
    "judul": "Maintenance Harian",
    "shift": 1,
    "catatan": "Kondisi aman",
    "items": [
        {
            "judul": "Pengecekan Suhu",
            "catatan": "Suhu normal 25C",
            "tanggal_kegiatan": "2025-11-27",
            "mulai": "08:00",
            "selesai": "09:00",
            "tools": "Thermometer",
            "teknisi": 5
        }
    ],
    "teknisi": [5,6]
}
```

#### Update Logbook
**Endpoint:** `PUT /logbooks/{id}`
**Body:** Same as create, all optional

#### Delete Logbook
**Endpoint:** `DELETE /logbooks/{id}`

#### Approve Logbook
**Role Required:** Admin
**Endpoint:** `POST /logbooks/{id}/approve`

#### Sign Logbook
**Role Required:** Admin/Supervisor
**Endpoint:** `POST /logbooks/{id}/sign`

#### Get Logbook Statistics
**Endpoint:** `GET /logbooks-statistics`

### 3. Logbook Items (Activities)

#### Get Items for Logbook
**Endpoint:** `GET /logbooks/{logbookId}/items`

#### Get Specific Item
**Endpoint:** `GET /logbook-items/{id}`

#### Create Item
**Endpoint:** `POST /logbook-items`
**Body:**
```json
{
    "logbook_id": 10,
    "judul": "Perbaikan Kabel",
    "catatan": "Kabel diganti baru",
    "tanggal_kegiatan": "2025-11-27",
    "mulai": "10:00",
    "selesai": "11:30",
    "tools": "Tang, Obeng",
    "teknisi": 5
}
```

#### Update Item
**Endpoint:** `PUT /logbook-items/{id}`

#### Delete Item
**Endpoint:** `DELETE /logbook-items/{id}`

#### Get Items by Technician
**Endpoint:** `GET /logbook-items/by-teknisi`
**Query Parameters:** `teknisi_id`, `start_date`, `end_date`, `per_page`

### 4. Units

#### Get All Units
**Endpoint:** `GET /units`

#### Create Unit (Admin)
**Endpoint:** `POST /units`
**Body:**
```json
{"nama": "Unit Produksi A"}
```

#### Update/Delete Unit (Admin)
**Endpoint:** `PUT /units/{id}` / `DELETE /units/{id}`

### 5. Users & Master Data

#### Get All Users (Admin)
**Endpoint:** `GET /users`
**Query Parameters:** `access_level`, `position`, `search`, `per_page`

#### User Management (Admin)
- Create: `POST /users`
- Update: `PUT /users/{id}`
- Delete: `DELETE /users/{id}`

#### Get Technicians List
**Endpoint:** `GET /technicians`

#### Get Positions List
**Endpoint:** `GET /positions`

### 6. Notifications

#### Get User Notifications
**Endpoint:** `GET /notifications`
**Query Parameters:** `is_read`, `per_page`

#### Get Unread Count
**Endpoint:** `GET /notifications/unread-count`

#### Create Notification (Admin)
**Endpoint:** `POST /notifications`
**Body:**
```json
{
    "title": "System Update",
    "message": "Maintenance at 10 PM",
    "type": "info",
    "recipients": [1,2,3]
}
```

#### Mark Read
- Single: `PATCH /notifications/{id}/mark-as-read`
- All: `PATCH /notifications/mark-all-as-read`

### Error Codes

| Code | Description | Meaning |
|------|------------|---------|
| 200  | Success    | Request processed successfully |
| 201  | Created    | Resource created successfully |
| 400  | Bad Request | Invalid input syntax |
| 401  | Unauthorized | Invalid or missing token |
| 403  | Forbidden   | User lacks permission (role check) |
| 404  | Not Found  | Resource does not exist |
| 422  | Validation Error | Form inputs failed validation |
| 500  | Server Error | Something went wrong on the server |

### Sample Responses

**Successful Login:**
```json
{
    "status": "success",
    "message": "Login successful",
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com",
            "username": "johndoe",
            "access_level": "operator",
            "position": {
                "no": 1,
                "name": "Engineer"
            }
        },
        "token": "1|AbCdEfGhIjKlMnOpQrStUvWxYz..."
    }
}
```

**Validation Error (422):**
```json
{
    "status": "error",
    "message": "Validation failed",
    "errors": {
        "email": ["The email field is required."],
        "password": ["The password must be at least 8 characters."]
    }
}
```

### Security & Implementation Notes
- **Token Storage:** Frontend must store the Bearer token securely (e.g., Encrypted Shared Preferences in Flutter).  
- **Access Control:** All endpoints except Login/Register are protected. Admin endpoints verify access_level.  
- **Data Scope:** Users can generally only edit their own logbooks unless they have Admin privileges.  
- **Offline Capability:** Mobile app should cache units and positions to allow basic form usage offline.