# Project Notes — UCSI Road Damage Reporting System

## Project Overview

The UCSI Road Damage Reporting System is a web-based application designed to support structured reporting and tracking of road works, road damage, and road safety issues within the UCSI Kuala Lumpur campus.

Users can submit a road issue with a category, written description, photo evidence, and location. Submitted reports can then be tracked through different workflow states while administrators or maintenance personnel review and manage the issue.

## My Role

**Frontend Logic Developer**

My contribution focused on the user-facing portal and interaction logic.

### Main Contributions

- Developed the interactive user dashboard
- Developed the hazard / road issue submission forms
- Added client-side validation for user submissions
- Implemented MIME-type and file-size validation for uploaded evidence
- Implemented dynamic JavaScript modals
- Implemented multi-photo upload preview logic
- Contributed to the user-side report tracking experience

## Team Collaboration

The project was completed by a four-member student team. Responsibilities were distributed across:

- Project management and admin portal development
- Frontend user logic
- UI/UX design and Leaflet map integration
- Backend PHP, MySQL database implementation, authentication, and CRUD logic

## Main System Features

- User login and authentication
- Road issue submission
- Photo evidence
- Location selection
- Report history and status tracking
- Admin review and dispatch workflow
- Resolution and status updates
- Email alerts / notifications

## Technologies

- PHP
- HTML
- CSS
- JavaScript
- MySQL / MariaDB
- XAMPP
- Leaflet.js
- OpenStreetMap
- Brevo API
- Git / GitHub

## Architecture Summary

Users access the application through a web browser. The PHP application running on XAMPP handles the core report workflow and communicates with the MySQL/MariaDB database. Mapping support is provided through Leaflet.js and OpenStreetMap, while email notifications are handled through Brevo.

The architecture diagram in this repository provides a visual summary of the overall team-developed system.
