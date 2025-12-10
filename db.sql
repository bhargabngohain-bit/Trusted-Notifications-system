CREATE DATABASE IF NOT EXISTS trusted_notifications;
USE trusted_notifications;
DROP TABLE IF EXISTS events;
CREATE TABLE events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_type VARCHAR(50) NOT NULL,
  user_identifier VARCHAR(150) NOT NULL,
  preferred_channel VARCHAR(20) NOT NULL,
  payload TEXT NOT NULL,
  hmac_token VARCHAR(128) DEFAULT NULL,
  delivered TINYINT(1) DEFAULT 0,
  attempts INT DEFAULT 0,
  last_attempt DATETIME NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO events (event_type, user_identifier, preferred_channel, payload)
VALUES
('OTP','+919876543210','sms','{"otp":"345678"}'),
('PaymentAlert','user@example.com','email','{"amount":125.0,"txn":"TXN1001"}');
