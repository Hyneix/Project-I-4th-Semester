-- Run this ONCE in phpMyAdmin (select room_booking_db, open the SQL tab)

-- 1. A place to save why an admin cancelled a booking
ALTER TABLE bookings ADD cancel_reason VARCHAR(255) DEFAULT NULL AFTER booking_status;

-- 2. A new privilege for the Messages page, given only to Super Admin
INSERT INTO privileges (privilege_name, description)
VALUES ('manage_messages', 'View and delete messages');

INSERT INTO role_privileges (role_id, privilege_id)
SELECT r.role_id, p.privilege_id
FROM admin_roles r, privileges p
WHERE r.role_name = 'Super Admin' AND p.privilege_name = 'manage_messages';
