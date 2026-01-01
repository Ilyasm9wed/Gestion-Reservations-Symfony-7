# Role-Based Access Control (RBAC) Implementation

## Overview
Implemented a comprehensive role-based access control system with two distinct user roles:
- **ROLE_CLIENT**: Regular users who can browse and book events
- **ROLE_ADMIN**: Event organizers who can create, manage, and track event bookings

## Features Implemented

### 1. Registration Form Enhancement
- Added account type selection during registration
- Users choose between **Client** (Book Events) or **Admin** (Manage Events) at signup
- Radio button interface for clear role selection
- Default role is ROLE_CLIENT

**File**: [templates/security/register.html.twig](templates/security/register.html.twig)

### 2. Database Schema Updates
- Added `location` field to Event entity for event location
- Added `createdBy` relationship to Event entity (ManyToOne with User)
- Added `reservations` OneToMany collection to Event entity
- Updated Reservation entity with proper `inversedBy` attribute

**Migration**: [migrations/Version20260101160000.php](migrations/Version20260101160000.php)

### 3. Admin Event Management
Complete CRUD operations for event organizers:
- **Create Events**: [AdminEventController::create()](src/Controller/AdminEventController.php#L24)
  - Set title, description, location, dates, capacity, and pricing
  - Events automatically assigned to the logged-in admin user
  
- **Edit Events**: [AdminEventController::edit()](src/Controller/AdminEventController.php#L47)
  - Update any event details
  - Ownership verification ensures admins can only edit their own events
  
- **Delete Events**: [AdminEventController::delete()](src/Controller/AdminEventController.php#L77)
  - Soft delete with confirmation
  - Ownership verification
  
- **View Bookings**: [AdminEventController::viewBookings()](src/Controller/AdminEventController.php#L96)
  - See all reservations for each event
  - View customer details and ticket quantities
  - Track booking status

**Controller**: [src/Controller/AdminEventController.php](src/Controller/AdminEventController.php)

**Templates**:
- [Admin Events List](templates/admin/events/index.html.twig)
- [Create/Edit Event Form](templates/admin/events/create.html.twig)
- [Manage Event Form](templates/admin/events/edit.html.twig)
- [Event Bookings Management](templates/admin/events/bookings.html.twig)

### 4. Client Booking Management
Full booking lifecycle management for regular users:
- **View My Bookings**: [ClientBookingsController::index()](src/Controller/ClientBookingsController.php#L16)
  - See all current and past reservations
  - Status indicators (pending, confirmed, cancelled)
  - Quick access to modify or cancel
  
- **Modify Booking**: [ClientBookingsController::modify()](src/Controller/ClientBookingsController.php#L49)
  - Change number of tickets for existing reservation
  - Real-time price calculation
  - Availability validation
  - Prevent modifications to cancelled bookings
  
- **Cancel Booking**: [ClientBookingsController::cancel()](src/Controller/ClientBookingsController.php#L38)
  - Mark booking as cancelled
  - Simple one-click cancellation
  - Prevent duplicate cancellations

**Controller**: [src/Controller/ClientBookingsController.php](src/Controller/ClientBookingsController.php)

**Templates**:
- [My Bookings](templates/client/bookings/index.html.twig)
- [Modify Booking](templates/client/bookings/modify.html.twig)

### 5. Navigation System
Dynamic navbar that changes based on user role:
- **Non-authenticated Users**: Sign Up and Sign In buttons
- **Authenticated Admin Users**: "Manage Events" link
- **Authenticated Client Users**: "My Bookings" link

**Desktop Menu**: [templates/base.html.twig](templates/base.html.twig#L106-L114)
**Mobile Menu**: [templates/base.html.twig](templates/base.html.twig#L140-L147)

## Authorization & Security

### Role-Based Authorization
All admin routes use Symfony's `denyAccessUnlessGranted('ROLE_ADMIN')` to enforce access control:
```php
$this->denyAccessUnlessGranted('ROLE_ADMIN');
```

### Ownership Verification
Event admins can only manage their own events:
```php
if ($event->getCreatedBy() !== $this->getUser()) {
    throw $this->createAccessDeniedException('You can only edit your own events.');
}
```

Similarly, clients can only modify their own bookings.

### Access Control Routes
- `/admin/events` - List all events created by user (ROLE_ADMIN)
- `/admin/events/create` - Create new event (ROLE_ADMIN)
- `/admin/events/{id}/edit` - Edit event (ROLE_ADMIN)
- `/admin/events/{id}/delete` - Delete event (ROLE_ADMIN)
- `/admin/events/{id}/bookings` - View event bookings (ROLE_ADMIN)
- `/my-bookings` - View user's reservations (ROLE_CLIENT)
- `/my-bookings/{id}/modify` - Modify reservation (ROLE_CLIENT)
- `/my-bookings/{id}/cancel` - Cancel reservation (ROLE_CLIENT)

## Entity Relationships

### Event Entity
```
Event
  ├─ createdBy: User (ManyToOne)
  ├─ reservations: Reservation[] (OneToMany, inversedBy: event)
  └─ location: string
```

### Reservation Entity
```
Reservation
  ├─ user: User (ManyToOne)
  └─ event: Event (ManyToOne, inversedBy: reservations)
```

### User Entity
```
User
  └─ roles: array (JSON) - Contains ROLE_ADMIN or ROLE_CLIENT
```

## User Flow

### Client User Flow
1. Register with account type "Client"
2. Browse events from `/events`
3. Click "Book Now" on an event
4. Complete multi-step booking wizard
5. Confirm reservation
6. Access bookings from "My Bookings" in navbar
7. Modify ticket quantity or cancel reservation

### Admin User Flow
1. Register with account type "Admin"
2. Access "Manage Events" from navbar
3. Click "Create Event" to add new event
4. Fill in event details (title, dates, location, capacity, pricing)
5. Edit event details anytime
6. View and manage all bookings for each event
7. Track customer reservations

## Form Handling
- Registration form includes role selection with radio buttons
- Event creation/edit form handles all event fields
- Booking modification form includes live price calculation
- All forms use Tailwind CSS styling

## Database Migrations
Migration `Version20260101160000` handles:
- Adding `location` column to event table
- Adding `created_by_id` foreign key to event table
- Creating index on `created_by_id` for query performance
- Null-safe handling for existing event records

## Testing
All 13 tests pass with 26 assertions:
- ✔ 9 AvailabilityChecker unit tests
- ✔ 3 BookingWizard functional tests  
- ✔ 1 RegistrationLogin functional test

## Frontend Components

### Admin Dashboard
- Clean grid layout of events
- Edit button for quick updates
- Delete confirmation dialog
- Bookings overview with customer names and quantities
- Color-coded status badges

### Client Dashboard
- Card-based booking display
- Status indicators (Pending, Confirmed, Cancelled)
- Quick modify/cancel actions
- Price information per booking
- Empty state when no bookings

### Forms
- Professional form layouts with proper spacing
- Focus states and validation
- Real-time price calculations
- Accessible label relationships
- Error messages and flash notifications

## Future Enhancements
- Email notifications for booking confirmations
- Booking history and analytics for admins
- Advanced filtering and search
- Bulk operations for admins
- Refund/adjustment functionality
- Review/rating system
- Payment integration enhancements

## Summary
The RBAC implementation provides a complete separation of concerns between event organizers (ROLE_ADMIN) and event attendees (ROLE_CLIENT), with comprehensive authorization checks and a streamlined user experience for both roles.
