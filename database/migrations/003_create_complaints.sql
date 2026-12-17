-- ward_id and department_id say who is responsible NOW. Earlier owners are
-- kept in complaint_assignments.
CREATE TABLE complaints (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    citizen_id     INT UNSIGNED  NOT NULL,
    category_id    INT UNSIGNED  NOT NULL,
    ward_id        INT UNSIGNED  NOT NULL,
    department_id  INT UNSIGNED  NOT NULL,
    description    TEXT          NOT NULL,
    severity       ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    status         ENUM('submitted', 'acknowledged', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'submitted',
    latitude       DECIMAL(10,7) NOT NULL,
    longitude      DECIMAL(10,7) NOT NULL,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_complaints_ward_status (ward_id, status),
    CONSTRAINT fk_complaints_citizen FOREIGN KEY (citizen_id) REFERENCES users (id),
    CONSTRAINT fk_complaints_category FOREIGN KEY (category_id) REFERENCES complaint_categories (id),
    CONSTRAINT fk_complaints_ward FOREIGN KEY (ward_id) REFERENCES wards (id),
    CONSTRAINT fk_complaints_department FOREIGN KEY (department_id) REFERENCES departments (id),
    CONSTRAINT chk_complaints_latitude CHECK (latitude BETWEEN -90 AND 90),
    CONSTRAINT chk_complaints_longitude CHECK (longitude BETWEEN -180 AND 180)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
