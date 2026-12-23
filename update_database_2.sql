-- Run ONCE, after update_database.sql

-- A place to save the admin's reply
ALTER TABLE contact_messages ADD reply VARCHAR(1000) DEFAULT NULL AFTER message;

-- A privilege for replying, given to Super Admin and Manager
INSERT INTO privileges (privilege_name, description)
VALUES ('reply_messages', 'Read and reply to messages');

INSERT INTO role_privileges (role_id, privilege_id)
SELECT r.role_id, p.privilege_id
FROM admin_roles r, privileges p
WHERE r.role_name IN ('Super Admin', 'Manager') AND p.privilege_name = 'reply_messages';
