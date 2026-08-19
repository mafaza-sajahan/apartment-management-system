# Apartment Hub - Apartment Management System

A web-based Apartment Management System developed using PHP and MySQL to manage apartment units, residents, bookings, leases, rent payments, utility bills, complaints, maintenance requests, parking, emergency alerts, notifications, and other apartment-related activities.

The system provides separate dashboards and functions for **Administrators** and **Residents**.

---

## Project Overview

The Apartment Management System is designed to make apartment management easier by providing a centralized web application for administrators and residents.

Administrators can manage residents, units, rent, utility bills, bookings, leases, complaints, maintenance, parking, announcements, emergency alerts, and reports.

Residents can view their apartment information, make payment requests, submit complaints and maintenance requests, book units, request parking, receive notifications, and access receipts and lease documents.

---

## User Roles

### Administrator

The administrator can manage and monitor the entire apartment system through the Admin Dashboard.

### Resident

Residents can manage their apartment-related activities through the Resident Dashboard.

---

# Main Features

## Admin Features

### Dashboard
- View total residents
- View total apartment units
- View occupied and vacant units
- View booking statistics
- View lease statistics
- View rent information
- View utility bill information
- View complaints
- View maintenance requests
- View emergency alerts
- View parking information
- View recent activity

### Resident Management
- Add residents
- View residents
- Update resident information
- Assign residents to units
- Activate/deactivate residents
- View resident reports

### Unit Management
- Add apartment units
- View units
- Update unit information
- Manage unit availability
- View unit details

### Booking Management
- View booking requests
- Approve bookings
- Reject bookings
- View booking reports
- Manage booking status
- Handle advance payment process
- Expire bookings when required

### Lease Management
- Create and manage leases
- View leases
- Renew leases
- Complete leases
- View lease details
- Print/download lease documents
- Generate lease reports

### Rent Management
- Add rent records
- View rent payments
- Update rent payment status
- Approve rent payments
- Reject rent payments
- Generate rent reports
- Print payment receipts

### Utility Bill Management
- Add utility bills
- Manage water bills
- Manage electricity bills
- View payment status
- Confirm cash payments
- Generate utility reports

### Complaint Management
- View resident complaints
- Update complaint status
- Track complaint progress
- Generate complaint reports

### Maintenance Management
- View maintenance requests
- Assign maintenance workers
- Update maintenance status
- Track maintenance progress

### Parking Management
- Manage parking slots
- Assign parking slots
- Approve parking requests
- Unassign parking slots
- Manage parking availability

### Emergency Alerts
- Receive emergency alerts from residents
- View emergency alerts
- Acknowledge alerts
- Track emergency activity

### Announcements
- Create announcements
- Set announcement priority
- Delete announcements
- Share information with residents

### Notifications
- Send and manage notifications
- Notify residents about important activities

### Activity Logs
- Track system activities
- Record administrator activities
- Record resident activities
- View activity history

### Reports
The system provides reports for:
- Residents
- Units
- Bookings
- Leases
- Rent
- Utility bills
- Complaints
- Activity information

---

# Resident Features

### Resident Dashboard
Residents can view:
- Personal information
- Unit information
- Monthly rent
- Pending rent
- Pending utility bills
- Recent complaints
- Parking information
- Announcements
- Notifications

### Unit Information
- View available units
- View unit details
- View bedrooms and bathrooms
- View monthly rent
- View unit information

### Booking
- Submit apartment booking requests
- Select rental duration
- Select preferred start date
- View booking status
- Make advance payment
- View booking information

### Lease
- View lease information
- Download lease
- Print lease
- View lease status

### Rent
- View rent records
- Pay rent
- Select payment method
- View payment status
- Access rent receipts
- Download/print receipts

### Utility Bills
- View utility bills
- View water bills
- View electricity bills
- Pay utility bills
- Select payment method
- View utility payment status
- Access utility receipts

### Complaints
- Submit complaints
- View submitted complaints
- Track complaint status

### Maintenance
- Submit maintenance requests
- View maintenance requests
- Track maintenance status

### Parking
- Request parking
- View parking information
- View assigned parking slot

### Emergency Alert
- Send emergency alerts to the administrator

### Notifications
- View system notifications
- View announcements
- Track important updates

### Profile
- Update profile information
- Change password

---

# Payment Features

The system includes payment workflows for:

- Advance payments
- Monthly rent payments
- Utility bill payments
- Online payment workflow
- Cash payment requests
- Payment approval by administrator
- Payment status tracking
- Transaction references
- Payment receipts

> Note: The online/card payment functionality in this project is implemented as a demonstration/simulated payment workflow and is not connected to a real payment gateway.

---

# Technologies Used

### Frontend
- HTML5
- CSS3
- JavaScript
- Bootstrap 5
- Bootstrap Icons

### Backend
- PHP

### Database
- MySQL
- MariaDB compatible

### Development Environment
- XAMPP
- Apache
- phpMyAdmin

### Version Control
- Git
- GitHub

---

# Database

The project uses a MySQL database named:

`apartment_db`

The database SQL file is included in the project:

`apartment_db.sql`

### Main Database Tables

- `users`
- `units`
- `bookings`
- `leases`
- `rents`
- `payments`
- `receipts`
- `utility_bills`
- `requests`
- `parking`
- `parking_requests`
- `emergency_alerts`
- `notifications`
- `announcements`
- `activity_log`

---

# Project Structure

```text
apartment_system/
│
├── admin/
│   ├── dashboard.php
│   ├── residents.php
│   ├── units.php
│   ├── bookings.php
│   ├── leases.php
│   ├── rents.php
│   ├── utilities.php
│   ├── complaints.php
│   ├── maintenance.php
│   ├── parking.php
│   ├── emergency.php
│   ├── announcements.php
│   ├── notifications.php
│   └── reports...
│
├── resident/
│   ├── dashboard.php
│   ├── units.php
│   ├── bookings.php
│   ├── lease.php
│   ├── rent.php
│   ├── bills.php
│   ├── complaints.php
│   ├── maintenance.php
│   ├── parking.php
│   ├── emergency.php
│   ├── notifications.php
│   └── payment pages...
│
├── images/
│   ├── Mastercard-logo.svg
│   └── Visa_Inc._logo_(1992–1999).svg
│
├── apartment_db.sql
├── db.php
├── index.php
├── login.php
├── register.php
├── logout.php
├── forgot_password.php
├── reset_password.php
├── unit_info.php
└── expire_bookings.php

# Author

**Mafaza Sajahan**

Higher National Diploma in Information Technology (HNDIT)

SLIATE
