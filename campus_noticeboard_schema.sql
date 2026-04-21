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

