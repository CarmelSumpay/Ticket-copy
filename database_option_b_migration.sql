USE gatepass_ticketing;

ALTER TABLE registrations
    ADD COLUMN preferred_name VARCHAR(80) NULL AFTER name,
    ADD COLUMN gender_self_described VARCHAR(80) NULL AFTER gender,
    ADD COLUMN pronouns VARCHAR(40) NULL AFTER gender_self_described,
    ADD COLUMN pronouns_custom VARCHAR(40) NULL AFTER pronouns,
    MODIFY COLUMN gender VARCHAR(40) NULL DEFAULT NULL;
