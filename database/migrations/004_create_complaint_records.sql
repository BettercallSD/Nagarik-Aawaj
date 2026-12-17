-- The image file lives on disk; this table stores where it is and what it shows.
CREATE TABLE complaint_images (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    complaint_id  INT UNSIGNED NOT NULL,
    uploaded_by   INT UNSIGNED NOT NULL,
    image_type    ENUM('submitted', 'resolution') NOT NULL,
    file_path     VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_images_complaint FOREIGN KEY (complaint_id) REFERENCES complaints (id),
    CONSTRAINT fk_images_user FOREIGN KEY (uploaded_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The timeline: one row per action. Rows are added, never edited.
-- from_status is NULL for the first row, when the complaint is submitted.
CREATE TABLE complaint_history (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    complaint_id  INT UNSIGNED NOT NULL,
    changed_by    INT UNSIGNED NOT NULL,
    action        ENUM('submitted', 'status_changed', 'reassigned', 'reopened') NOT NULL,
    from_status   ENUM('submitted', 'acknowledged', 'in_progress', 'resolved', 'closed') NULL,
    to_status     ENUM('submitted', 'acknowledged', 'in_progress', 'resolved', 'closed') NOT NULL,
    note          VARCHAR(500) NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_history_complaint FOREIGN KEY (complaint_id) REFERENCES complaints (id),
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every ward, department or staff member that has held the complaint.
-- assigned_by is NULL when the system did the first routing itself.
CREATE TABLE complaint_assignments (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    complaint_id   INT UNSIGNED NOT NULL,
    ward_id        INT UNSIGNED NOT NULL,
    department_id  INT UNSIGNED NOT NULL,
    staff_id       INT UNSIGNED NULL,
    assigned_by    INT UNSIGNED NULL,
    reason         VARCHAR(500) NULL,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_assignments_complaint FOREIGN KEY (complaint_id) REFERENCES complaints (id),
    CONSTRAINT fk_assignments_ward FOREIGN KEY (ward_id) REFERENCES wards (id),
    CONSTRAINT fk_assignments_department FOREIGN KEY (department_id) REFERENCES departments (id),
    CONSTRAINT fk_assignments_staff FOREIGN KEY (staff_id) REFERENCES users (id),
    CONSTRAINT fk_assignments_assigned_by FOREIGN KEY (assigned_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
