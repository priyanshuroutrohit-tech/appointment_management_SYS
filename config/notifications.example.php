<?php

declare(strict_types=1);

// Copy these values into config/notifications.php.
const NOTIFICATIONS_DRY_RUN = false;

const SMTP_HOST = 'smtp.example.com';
const SMTP_PORT = 587;
const SMTP_SECURE = 'tls';
const SMTP_USERNAME = 'smtp-user@example.com';
const SMTP_PASSWORD = 'smtp-password';
const SMTP_FROM_EMAIL = 'no-reply@example.com';
const SMTP_FROM_NAME = 'MediBook';
const SMTP_TIMEOUT = 20;

const SMS_API_URL = 'https://sms-provider.example.com/messages';
const SMS_API_METHOD = 'POST';
const SMS_API_AUTH_HEADER_NAME = 'Authorization';
const SMS_API_AUTH_HEADER_VALUE = 'Bearer api-token';
const SMS_API_PHONE_FIELD = 'to';
const SMS_API_MESSAGE_FIELD = 'message';
const SMS_API_SENDER_FIELD = 'from';
const SMS_API_SENDER_VALUE = 'MEDIBOOK';
const SMS_API_EXTRA_FIELDS_JSON = '{}';
const SMS_API_EXTRA_HEADERS_JSON = '{"Content-Type":"application/json"}';
const SMS_API_SUCCESS_CODES_JSON = '[200,201,202,204]';
const SMS_API_COUNTRY_CODE = '+91';
const SMS_API_TIMEOUT = 20;
