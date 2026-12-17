-- SAMPLE data for development. Replace the wards with the real municipality's.

INSERT INTO departments (id, name) VALUES
    (1, 'Roads and Infrastructure'),
    (2, 'Water and Sanitation'),
    (3, 'Waste Management'),
    (4, 'Electricity and Street Lighting'),
    (5, 'General Administration');

INSERT INTO wards (id, ward_number, name) VALUES
    (1, 1, 'Ward 1'),
    (2, 2, 'Ward 2'),
    (3, 3, 'Ward 3'),
    (4, 4, 'Ward 4'),
    (5, 5, 'Ward 5');

INSERT INTO complaint_categories (name, department_id) VALUES
    ('Road damage', 1),
    ('Water supply', 2),
    ('Drainage and sewage', 2),
    ('Waste collection', 3),
    ('Electricity', 4),
    ('Street lights', 4),
    ('Other', 5);
