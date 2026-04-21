-- ============================================================
--  University Campus Notice Board & Events System
--  Database Schema — MySQL / PostgreSQL compatible
--  Version 1.0  |  University IT Department
-- ============================================================

-- ── Drop order respects FK dependencies ─────────────────────
DROP TABLE IF EXISTS notification_queue;
DROP TABLE IF EXISTS rsvps;
DROP TABLE IF EXISTS notices;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS category_subscriptions;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS audit_log;

-- ============================================================
--  1. DEPARTMENTS
--  Reference table — university departments
-- ============================================================
CREATE TABLE departments (
    department_id   INT             PRIMARY KEY AUTO_INCREMENT,
    name            VARCHAR(100)    NOT NULL UNIQUE,
    code            VARCHAR(20)     NOT NULL UNIQUE,   -- e.g. 'CS', 'ENG', 'REG'
    is_active       BOOLEAN         NOT NULL DEFAULT TRUE,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Seed data
INSERT INTO departments (name, code) VALUES
    ('Computer Science',    'CS'),
    ('Engineering',         'ENG'),
    ('Business',            'BUS'),
    ('Registry',            'REG'),
    ('Library Services',    'LIB'),
    ('Finance Office',      'FIN'),
    ('ICT Department',      'ICT'),
    ('Student Union',       'SU'),
    ('Campus Security',     'SEC'),
    ('Academic Affairs',    'ACA');

-- ============================================================
--  2. USERS
--  Stores all users: students, staff, admins
-- ============================================================
CREATE TABLE users (
    user_id             INT             PRIMARY KEY AUTO_INCREMENT,
    full_name           VARCHAR(150)    NOT NULL,
    email               VARCHAR(255)    NOT NULL UNIQUE,          -- must be @university.ac
    password_hash       VARCHAR(255)    NOT NULL,                 -- bcrypt hash
    role                ENUM('student','staff','admin')
                                        NOT NULL DEFAULT 'student',
    department_id       INT             NULL,                     -- staff/admin only
    is_verified         BOOLEAN         NOT NULL DEFAULT FALSE,   -- email verified?
    is_active           BOOLEAN         NOT NULL DEFAULT TRUE,    -- not suspended?
    verify_token        VARCHAR(255)    NULL,                     -- one-time email token
    verify_token_exp    DATETIME        NULL,                     -- token expiry
    reset_token         VARCHAR(255)    NULL,                     -- password reset token
    reset_token_exp     DATETIME        NULL,
    last_login          DATETIME        NULL,
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                            ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_users_dept
        FOREIGN KEY (department_id) REFERENCES departments(department_id)
        ON UPDATE CASCADE ON DELETE SET NULL,

    CONSTRAINT chk_users_email
        CHECK (email LIKE '%@%.%')                               -- basic email format
);

CREATE INDEX idx_users_email    ON users(email);
CREATE INDEX idx_users_role     ON users(role);
CREATE INDEX idx_users_active   ON users(is_active);

-- ============================================================
--  3. CATEGORIES
--  Notice and event categories, linked to a department
-- ============================================================
CREATE TABLE categories (
    category_id     INT             PRIMARY KEY AUTO_INCREMENT,
    name            VARCHAR(100)    NOT NULL UNIQUE,
    department_id   INT             NULL,                         -- owning department
    is_active       BOOLEAN         NOT NULL DEFAULT TRUE,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_categories_dept
        FOREIGN KEY (department_id) REFERENCES departments(department_id)
        ON UPDATE CASCADE ON DELETE SET NULL
);

INSERT INTO categories (name, department_id) VALUES
    ('Academic',        (SELECT department_id FROM departments WHERE code='ACA')),
    ('IT & Systems',    (SELECT department_id FROM departments WHERE code='ICT')),
    ('Finance',         (SELECT department_id FROM departments WHERE code='FIN')),
    ('Student Life',    (SELECT department_id FROM departments WHERE code='SU')),
    ('Facilities',      (SELECT department_id FROM departments WHERE code='SEC')),
    ('Events',          NULL),
    ('Library',         (SELECT department_id FROM departments WHERE code='LIB'));

-- ============================================================
--  4. NOTICES
--  All campus notices submitted by staff / admin
-- ============================================================
CREATE TABLE notices (
    notice_id       INT             PRIMARY KEY AUTO_INCREMENT,
    user_id         INT             NOT NULL,                     -- who posted
    category_id     INT             NOT NULL,
    department_id   INT             NOT NULL,                     -- posting department
    title           VARCHAR(255)    NOT NULL,
    body            TEXT            NOT NULL,
    attachment_url  VARCHAR(500)    NULL,                         -- optional file
    attachment_name VARCHAR(255)    NULL,
    status          ENUM('pending','approved','rejected','expired')
                                    NOT NULL DEFAULT 'pending',
    is_pinned       BOOLEAN         NOT NULL DEFAULT FALSE,
    pin_order       TINYINT         NULL,                         -- 1–5, NULL = unpinned
    rejection_reason VARCHAR(500)   NULL,                         -- set on rejection
    reviewed_by     INT             NULL,                         -- admin user_id
    reviewed_at     DATETIME        NULL,
    expires_at      DATETIME        NULL,                         -- auto-expire date
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_notices_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,

    CONSTRAINT fk_notices_category
        FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,

    CONSTRAINT fk_notices_dept
        FOREIGN KEY (department_id) REFERENCES departments(department_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,

    CONSTRAINT fk_notices_reviewer
        FOREIGN KEY (reviewed_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,

    CONSTRAINT chk_notices_pin_order
        CHECK (pin_order IS NULL OR (pin_order >= 1 AND pin_order <= 5))
);

CREATE INDEX idx_notices_status     ON notices(status);
CREATE INDEX idx_notices_user       ON notices(user_id);
CREATE INDEX idx_notices_category   ON notices(category_id);
CREATE INDEX idx_notices_pinned     ON notices(is_pinned, pin_order);
CREATE INDEX idx_notices_created    ON notices(created_at DESC);
CREATE INDEX idx_notices_expires    ON notices(expires_at);

-- ============================================================
--  5. EVENTS
--  Campus events — a superset of notices with extra fields
-- ============================================================
CREATE TABLE events (
    event_id        INT             PRIMARY KEY AUTO_INCREMENT,
    user_id         INT             NOT NULL,                     -- who created
    category_id     INT             NOT NULL,
    department_id   INT             NOT NULL,
    title           VARCHAR(255)    NOT NULL,
    description     TEXT            NOT NULL,
    venue           VARCHAR(255)    NOT NULL,
    event_date      DATE            NOT NULL,
    start_time      TIME            NOT NULL,
    end_time        TIME            NULL,
    capacity        SMALLINT        NOT NULL DEFAULT 0,           -- 0 = unlimited
    rsvp_enabled    BOOLEAN         NOT NULL DEFAULT TRUE,
    attachment_url  VARCHAR(500)    NULL,
    status          ENUM('pending','approved','rejected','cancelled')
                                    NOT NULL DEFAULT 'pending',
    rejection_reason VARCHAR(500)   NULL,
    reviewed_by     INT             NULL,
    reviewed_at     DATETIME        NULL,
    reminder_sent   BOOLEAN         NOT NULL DEFAULT FALSE,       -- 24h reminder flag
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_events_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,

    CONSTRAINT fk_events_category
        FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,

    CONSTRAINT fk_events_dept
        FOREIGN KEY (department_id) REFERENCES departments(department_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,

    CONSTRAINT fk_events_reviewer
        FOREIGN KEY (reviewed_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,

    CONSTRAINT chk_events_capacity
        CHECK (capacity >= 0),

    CONSTRAINT chk_events_times
        CHECK (end_time IS NULL OR end_time > start_time)
);

CREATE INDEX idx_events_status      ON events(status);
CREATE INDEX idx_events_user        ON events(user_id);
CREATE INDEX idx_events_date        ON events(event_date);
CREATE INDEX idx_events_category    ON events(category_id);

-- ============================================================
--  6. RSVPS
--  Many-to-many: Users ↔ Events
-- ============================================================
CREATE TABLE rsvps (
    rsvp_id         INT             PRIMARY KEY AUTO_INCREMENT,
    user_id         INT             NOT NULL,
    event_id        INT             NOT NULL,
    rsvpd_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reminder_sent   BOOLEAN         NOT NULL DEFAULT FALSE,       -- 24h email sent?
    cancelled       BOOLEAN         NOT NULL DEFAULT FALSE,       -- user cancelled?
    cancelled_at    DATETIME        NULL,

    CONSTRAINT fk_rsvps_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,

    CONSTRAINT fk_rsvps_event
        FOREIGN KEY (event_id) REFERENCES events(event_id)
        ON UPDATE CASCADE ON DELETE CASCADE,

    CONSTRAINT uq_rsvps_user_event
        UNIQUE (user_id, event_id)                               -- one RSVP per person per event
);

CREATE INDEX idx_rsvps_event        ON rsvps(event_id);
CREATE INDEX idx_rsvps_user         ON rsvps(user_id);
CREATE INDEX idx_rsvps_reminder     ON rsvps(reminder_sent, cancelled);

-- ============================================================
--  7. CATEGORY SUBSCRIPTIONS
--  Users subscribe to categories for email notifications
-- ============================================================
CREATE TABLE category_subscriptions (
    subscription_id INT             PRIMARY KEY AUTO_INCREMENT,
    user_id         INT             NOT NULL,
    category_id     INT             NOT NULL,
    subscribed_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_subs_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,

    CONSTRAINT fk_subs_category
        FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON UPDATE CASCADE ON DELETE CASCADE,

    CONSTRAINT uq_subs_user_category
        UNIQUE (user_id, category_id)
);

CREATE INDEX idx_subs_user          ON category_subscriptions(user_id);
CREATE INDEX idx_subs_category      ON category_subscriptions(category_id);

-- ============================================================
--  8. NOTIFICATION QUEUE
--  Tracks all outbound email notifications
-- ============================================================
CREATE TABLE notification_queue (
    notification_id INT             PRIMARY KEY AUTO_INCREMENT,
    user_id         INT             NOT NULL,
    type            ENUM(
                        'approval_approved',    -- post approved
                        'approval_rejected',    -- post rejected
                        'rsvp_confirmation',    -- RSVP confirmed
                        'event_reminder',       -- 24h before event
                        'category_new_post'     -- new post in subscribed category
                    )               NOT NULL,
    reference_id    INT             NOT NULL,   -- notice_id or event_id
    reference_type  ENUM('notice','event')
                                    NOT NULL,
    subject         VARCHAR(255)    NOT NULL,
    body            TEXT            NOT NULL,
    status          ENUM('queued','sent','failed')
                                    NOT NULL DEFAULT 'queued',
    attempts        TINYINT         NOT NULL DEFAULT 0,
    sent_at         DATETIME        NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notif_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE INDEX idx_notif_status       ON notification_queue(status);
CREATE INDEX idx_notif_user         ON notification_queue(user_id);
CREATE INDEX idx_notif_type         ON notification_queue(type);

-- ============================================================
--  9. AUDIT LOG
--  Immutable log of all admin actions
-- ============================================================
CREATE TABLE audit_log (
    log_id          BIGINT          PRIMARY KEY AUTO_INCREMENT,
    admin_id        INT             NOT NULL,                     -- who took action
    action          VARCHAR(100)    NOT NULL,                     -- e.g. 'approve_notice'
    target_type     VARCHAR(50)     NOT NULL,                     -- 'notice','event','user'
    target_id       INT             NOT NULL,
    detail          TEXT            NULL,                         -- JSON or plain note
    ip_address      VARCHAR(45)     NULL,                         -- IPv4 or IPv6
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_audit_admin
        FOREIGN KEY (admin_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE INDEX idx_audit_admin        ON audit_log(admin_id);
CREATE INDEX idx_audit_action       ON audit_log(action);
CREATE INDEX idx_audit_target       ON audit_log(target_type, target_id);
CREATE INDEX idx_audit_created      ON audit_log(created_at DESC);

-- ============================================================
--  USEFUL VIEWS
-- ============================================================

-- Approved notices — used by the public notice board
CREATE OR REPLACE VIEW vw_approved_notices AS
    SELECT
        n.notice_id,
        n.title,
        n.body,
        n.attachment_url,
        n.is_pinned,
        n.pin_order,
        n.created_at,
        n.expires_at,
        u.full_name      AS posted_by,
        c.name           AS category,
        d.name           AS department
    FROM   notices n
    JOIN   users      u ON u.user_id      = n.user_id
    JOIN   categories c ON c.category_id  = n.category_id
    JOIN   departments d ON d.department_id = n.department_id
    WHERE  n.status    = 'approved'
    AND   (n.expires_at IS NULL OR n.expires_at > NOW())
    ORDER BY n.is_pinned DESC, n.pin_order ASC, n.created_at DESC;

-- Approved upcoming events with RSVP counts
CREATE OR REPLACE VIEW vw_upcoming_events AS
    SELECT
        e.event_id,
        e.title,
        e.description,
        e.venue,
        e.event_date,
        e.start_time,
        e.end_time,
        e.capacity,
        e.rsvp_enabled,
        COUNT(r.rsvp_id) FILTER (WHERE r.cancelled = FALSE) AS rsvp_count,
        e.capacity - COUNT(r.rsvp_id) FILTER (WHERE r.cancelled = FALSE) AS seats_remaining,
        u.full_name      AS created_by,
        c.name           AS category,
        d.name           AS department
    FROM   events e
    JOIN   users      u ON u.user_id      = e.user_id
    JOIN   categories c ON c.category_id  = e.category_id
    JOIN   departments d ON d.department_id = e.department_id
    LEFT JOIN rsvps   r ON r.event_id     = e.event_id
    WHERE  e.status    = 'approved'
    AND    e.event_date >= CURDATE()
    GROUP BY e.event_id, u.full_name, c.name, d.name
    ORDER BY e.event_date ASC, e.start_time ASC;

-- Pending posts — used by admin approval queue
CREATE OR REPLACE VIEW vw_pending_posts AS
    SELECT
        'notice'         AS post_type,
        n.notice_id      AS post_id,
        n.title,
        n.created_at,
        u.full_name      AS submitted_by,
        u.email          AS submitted_by_email,
        c.name           AS category,
        d.name           AS department
    FROM   notices n
    JOIN   users      u ON u.user_id      = n.user_id
    JOIN   categories c ON c.category_id  = n.category_id
    JOIN   departments d ON d.department_id = n.department_id
    WHERE  n.status = 'pending'
    UNION ALL
    SELECT
        'event'          AS post_type,
        e.event_id       AS post_id,
        e.title,
        e.created_at,
        u.full_name      AS submitted_by,
        u.email          AS submitted_by_email,
        c.name           AS category,
        d.name           AS department
    FROM   events e
    JOIN   users      u ON u.user_id      = e.user_id
    JOIN   categories c ON c.category_id  = e.category_id
    JOIN   departments d ON d.department_id = e.department_id
    WHERE  e.status = 'pending'
    ORDER BY created_at ASC;

-- ============================================================
--  SAMPLE DATA — for testing
-- ============================================================

-- Admin user (password: Admin@1234)
INSERT INTO users (full_name, email, password_hash, role, is_verified) VALUES
    ('System Admin', 'admin@university.ac',
     '$2b$10$examplehashAdmin123456789012345678901234567890', 'admin', TRUE);

-- Staff user (password: Staff@1234)
INSERT INTO users (full_name, email, password_hash, role, department_id, is_verified) VALUES
    ('Dr. J. Chikwanda', 'j.chikwanda@university.ac',
     '$2b$10$examplehashStaff123456789012345678901234567890', 'staff',
     (SELECT department_id FROM departments WHERE code='CS'), TRUE);

-- Student user (password: Student@1234)
INSERT INTO users (full_name, email, password_hash, role, is_verified) VALUES
    ('Danai Mwangi', 'd.mwangi@university.ac',
     '$2b$10$examplehashStudent12345678901234567890123456', 'student', TRUE);

-- Sample approved notice
INSERT INTO notices (user_id, category_id, department_id, title, body, status, is_pinned, pin_order, reviewed_by, reviewed_at) VALUES
    (2,
     (SELECT category_id FROM categories WHERE name='Academic'),
     (SELECT department_id FROM departments WHERE code='REG'),
     'End of semester exam timetable now available',
     'The end of semester examination timetable for all faculties is now available on the student portal. Please check your individual schedule and report any clashes to the Registry Office by 28 March 2026.',
     'approved', TRUE, 1,
     1, NOW());

-- Sample approved event
INSERT INTO events (user_id, category_id, department_id, title, description, venue, event_date, start_time, end_time, capacity, status, reviewed_by, reviewed_at) VALUES
    (2,
     (SELECT category_id FROM departments d JOIN categories c ON c.department_id = d.department_id WHERE d.code='CS' LIMIT 1),
     (SELECT department_id FROM departments WHERE code='CS'),
     'Guest lecture: AI in healthcare',
     'Join us for an insightful talk by Dr. S. Moyo on the practical applications of artificial intelligence in modern healthcare systems. The lecture will cover diagnostic AI, patient data privacy, and the future of clinical decision support.',
     'Main Auditorium', '2026-03-25', '10:00:00', '11:30:00', 120,
     'approved', 1, NOW());

-- Sample RSVP
INSERT INTO rsvps (user_id, event_id) VALUES
    (3, 1);

-- Sample category subscription
INSERT INTO category_subscriptions (user_id, category_id) VALUES
    (3, (SELECT category_id FROM categories WHERE name='Academic'));
