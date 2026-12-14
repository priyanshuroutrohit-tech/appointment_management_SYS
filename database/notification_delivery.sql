USE medibook_db;

ALTER TABLE notifications
    ADD COLUMN appointment_id INT UNSIGNED DEFAULT NULL AFTER user_id,
    ADD COLUMN channel ENUM('email','sms') NOT NULL DEFAULT 'email' AFTER appointment_id,
    ADD COLUMN delivery_key VARCHAR(190) NOT NULL DEFAULT '' AFTER message,
    ADD COLUMN status ENUM('pending','sent','failed','dry_run') NOT NULL DEFAULT 'pending' AFTER delivery_key,
    ADD COLUMN error_message TEXT AFTER status,
    ADD COLUMN sent_at TIMESTAMP NULL DEFAULT NULL AFTER is_read;

UPDATE notifications
SET delivery_key = CONCAT('legacy:', id),
    channel = 'email',
    status = 'sent',
    sent_at = created_at
WHERE delivery_key = '';

ALTER TABLE notifications
    ADD UNIQUE KEY unique_delivery_key (delivery_key),
    ADD CONSTRAINT fk_notifications_appointment FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL;
