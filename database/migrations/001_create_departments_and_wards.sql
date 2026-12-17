-- Tables with no foreign keys come first, because later tables point at them.

CREATE TABLE departments (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100) NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_departments_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- boundary holds a GeoJSON polygon, the format Leaflet draws directly.
-- It is NULL until the real ward map data is loaded.
CREATE TABLE wards (
    id           INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    ward_number  SMALLINT UNSIGNED NOT NULL,
    name         VARCHAR(100)      NOT NULL,
    boundary     JSON              NULL,
    created_at   TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_wards_number (ward_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
