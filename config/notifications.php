<?php

declare(strict_types=1);

// Set to false after adding real SMTP and SMS API credentials.
const NOTIFICATIONS_DRY_RUN = true;

const SMTP_HOST = '';
const SMTP_PORT = 587;
const SMTP_SECURE = 'tls';
const SMTP_USERNAME = '';
const SMTP_PASSWORD = '';
const SMTP_FROM_EMAIL = 'no-reply@medibook.local';
const SMTP_FROM_NAME = 'MediBook';
const SMTP_TIMEOUT = 20;

// Custom HTTP SMS API configuration.
const SMS_API_URL = '';
const SMS_API_METHOD = 'POST';
const SMS_API_AUTH_HEADER_NAME = 'Authorization';
const SMS_API_AUTH_HEADER_VALUE = '';
const SMS_API_PHONE_FIELD = 'to';
const SMS_API_MESSAGE_FIELD = 'message';
const SMS_API_SENDER_FIELD = '';
const SMS_API_SENDER_VALUE = '';
const SMS_API_EXTRA_FIELDS_JSON = '{}';
const SMS_API_EXTRA_HEADERS_JSON = '{}';
const SMS_API_SUCCESS_CODES_JSON = '[200,201,202,204]';
const SMS_API_COUNTRY_CODE = '+91';
const SMS_API_TIMEOUT = 20;
