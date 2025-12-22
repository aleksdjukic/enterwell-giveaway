# Changelog

All notable changes to this project are documented in this file.
The format is based on Keep a Changelog principles.

## [v1.2.0] – Stable release

### Added
- Contest application form available via shortcode (`[ewc_form]`)
- Drag & drop file upload support (JPG, PNG, PDF – up to 5 MB)
- Client-side and server-side validation
- Duplicate submission prevention using email and receipt number
- AJAX form submission with success and error states
- Accessibility support using ARIA live regions
- Admin panel for managing contest submissions
- CSV export functionality for admin users
- Email notifications for applicants and administrators

### Security
- WordPress nonce protection for all form submissions
- MIME type and file size validation for uploaded files
- Prepared database queries using WPDB
- File uploads handled through WordPress Media Library

### Notes
- Admin notification email is read from WordPress General Settings
- CSV export available under: WP Admin → Contest prijave → Export CSV

### Versioning
Versions prior to v1.2.0 were used internally during development.
This release represents the first stable public version.
