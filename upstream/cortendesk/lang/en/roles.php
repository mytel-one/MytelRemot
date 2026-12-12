<?php

return [
    'area' => 'Area',
    'create_one_to_let_colleague' => 'Create one to let a colleague run the helpdesk without handing over the whole console.',
    'create_role' => 'Add role',
    'delete_this_role_count_user' => 'Delete this role? :count user will revert to standard user access.|Delete this role? :count users will revert to standard user access.',
    'description' => 'Description',
    'edit_role' => 'Edit role',
    'helpdesk' => 'Helpdesk',
    'holders_of_this_role_must' => 'Holders of this role must enrol an authenticator before they can use the console. Accounts that sign in through the identity provider are exempt, as everywhere else.',
    'new_role' => 'New role',
    'no_permissions' => 'No permissions',
    'no_roles_yet_every_non' => 'No roles yet. Every non-administrator has standard user access.',
    'require_two_factor_authentication' => 'Require two-factor authentication',
    'required' => 'Required',
    'role_opens_console_sections_for' => 'A role opens console sections for a non-administrator. It never widens which devices or address books a user can see — that stays with their device-group and sharing grants, so a role can only ever narrow what they already had. Administrators are unaffected: they always see everything.',
    'save_role' => 'Save role',
    // The seven system roles as the Roles screen and the user lists name them. English repeats
    // what SystemRoles stores: the wording is translated from here, never from the row.
    'system_administrator' => 'administrator',
    'system_administrator_description' => 'Everything, including installation-wide settings, without the platform administrator flag.',
    'system_customer' => 'customer',
    'system_customer_description' => 'A customer contact: own devices and address book, own cases.',
    'system_organization_administrator' => 'organization administrator',
    'system_organization_administrator_description' => 'Full control inside the organization. Installation-wide settings stay closed.',
    'system_read_only_auditor' => 'read-only auditor',
    'system_read_only_auditor_description' => 'Sees everything inside the organization and changes nothing.',
    'system_support_manager' => 'support manager',
    'system_support_manager_description' => 'Runs the support desk: staff, teams, customers, cases and the devices and groups of the organization.',
    'system_super_administrator' => 'super administrator',
    'system_super_administrator_description' => 'Everything, including installation-wide settings. Platform level only.',
    'system_technician' => 'technician',
    'system_technician_description' => 'Works the assigned customers and cases with their devices.',
    // The column of the Roles table. Persian spells the feature out where the column has room.
    'two_factor' => '2FA',
];
