# Notification operations
Run php artisan schedule:work alongside the API. Configure MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD and MAIL_FROM_ADDRESS in the deployment environment. Never commit credentials.
The status notification command processes queued status-change messages, records attempts and stops after three failures. Delivery is at-least-once; a process crash after SMTP acceptance may cause duplicates. Messages direct customers to current order history.
The daily booking expiry command uses booking_expiry_days and locks each order before cancellation.
Pending: verify listener discovery, SMTP delivery, expiry boundary, and scheduler behavior against MySQL. Employee invitations and PDF export are separate outstanding features.
