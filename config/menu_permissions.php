<?php

/**
 * Menu Permissions Configuration
 * 
 * This file defines which user types and specific user IDs can access each menu.
 * 
 * User Types:
 * - 0: Regular User
 * - 1: Admin (has access to everything)
 * - 2: Manager
 * 
 * Structure:
 * 'menu_name' => [
 *     'allowed_types' => [1, 2],  // Array of user types that can access
 *     'allowed_user_ids' => [5, 10],  // Array of specific user IDs that can access
 * ]
 * 
 * Note: Admin (type 1) always has access to all menus regardless of this configuration.
 */

return [
    'video-ai' => [
        'allowed_types' => [1, 2], // Admin and Manager
        'allowed_user_ids' => [], // Add specific user IDs here, e.g., [5, 10]
    ],
    'context' => [
        'allowed_types' => [1, 2], // Admin and Manager
        'allowed_user_ids' => [], // Add specific user IDs here
    ],
    'moodle-category' => [
        'allowed_types' => [1], // Only Admin
        'allowed_user_ids' => [], // Add specific user IDs here
    ],
    'quotes' => [
        'allowed_types' => [1, 2], // Admin and Manager
        'allowed_user_ids' => [], // Add specific user IDs here
    ],
    'contacts' => [
        'allowed_types' => [1, 2], // Admin and Manager
        'allowed_user_ids' => [], // Add specific user IDs here
    ],
    'lumos' => [
        'allowed_types' => [0,1,2], // All types
        'allowed_user_ids' => [], // Add specific user IDs here
    ],
    'token-management' => [
        'allowed_types' => [1], // Only Admin
        'allowed_user_ids' => [], // Add specific user IDs here
    ],
];

