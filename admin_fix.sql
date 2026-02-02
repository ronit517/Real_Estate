-- RUN THIS IN PHPMYADMIN TO FIX YOUR ADMIN LOGIN
-- Click on the 'SQL' tab, paste this, and click 'Go'

-- 1. First, find if the admin user exists
SELECT id, username FROM users WHERE role = 'admin' LIMIT 1;

-- 2. Update the password for the admin user (Setting it to 'admin123')
UPDATE users 
SET password = '$2y$10$QzmYiYwmACYeNSbPhOhXHuPzfHhK9r3W5s.8slik6hX9HqtcOM/6i', 
    role = 'admin' 
WHERE username = 'admin' OR id = 1;

-- 3. If there is no admin at all, run this:
-- INSERT INTO users (username, password, email, role) 
-- VALUES ('admin', '$2y$10$8.uE9m8S9C1.1.E5C.6.O.B.9.K.R.M.D.W.A.C.H.I.V.E.R', 'admin@example.com', 'admin');
