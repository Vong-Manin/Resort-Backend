<?php

/**
 * routes/api.php
 * --------------------------------------------------------------------------
 * Main API route entry point for Sea Breeze Resort Management System.
 * Routes are organized into modular files by access level and role:
 *   1. routes/api/public.php  - Publicly accessible catalog & booking endpoints
 *   2. routes/api/auth.php    - Registration, Login, 2FA, Password Reset & Google OAuth
 *   3. routes/api/guest.php   - Authenticated Guest endpoints (auth:sanctum)
 *   4. routes/api/admin.php   - Front Desk / Admin endpoints (auth:sanctum + role:admin,owner)
 *   5. routes/api/owner.php   - Property Owner Portal endpoints (auth:sanctum + role:owner)
 * --------------------------------------------------------------------------
 */

require __DIR__.'/api/public.php';
require __DIR__.'/api/auth.php';
require __DIR__.'/api/guest.php';
require __DIR__.'/api/admin.php';
require __DIR__.'/api/owner.php';
