<?php

namespace App\Modules;

class IcepModuleRegistry
{
    /**
     * Central registry of ICEP modules.
     *
     * The permissions listed here determine whether
     * a module should be visible to a user.
     */
    private const MODULES = [

        // SHARED WORKSPACE
        'workspace' => [
            'name' => 'Workspace',
            'description' => 'Shared project workspace.',
            'scope' => 'project',
            'group' => 'workspace',
            'icon' => 'layout-dashboard',
            'route' => '/',
            'permissions' => [
                'projects.view',
            ],
        ],

        'projects' => [
            'name' => 'Projects',
            'description' => 'Construction project management.',
            'scope' => 'company',
            'group' => 'workspace',
            'icon' => 'building-2',
            'route' => '/projects',
            'permissions' => [
                'projects.create',
                'companies.view',
            ],
        ],

        'documents' => [
            'name' => 'Documents',
            'description' => 'Project document management.',
            'scope' => 'project',
            'group' => 'workspace',
            'icon' => 'folder',
            'route' => '/documents',
            'permissions' => [
                'documents.view',
            ],
        ],

        'drawings' => [
            'name' => 'Drawings',
            'description' => 'Construction drawings and revisions.',
            'scope' => 'project',
            'group' => 'workspace',
            'icon' => 'drafting-compass',
            'route' => '/drawings',
            'permissions' => [
                'drawings.view',
            ],
        ],

        'tasks' => [
            'name' => 'Tasks',
            'description' => 'Project activities and assignments.',
            'scope' => 'project',
            'group' => 'workspace',
            'icon' => 'clipboard-list',
            'route' => '/tasks',
            'permissions' => [
                'tasks.view',
            ],
        ],

        'team' => [
            'name' => 'Team',
            'description' => 'Project team and membership.',
            'scope' => 'project',
            'group' => 'workspace',
            'icon' => 'users',
            'route' => '/team',
            'permissions' => [
                'projects.members.view',
            ],
        ],

        // PROFESSIONAL MODULES
        'engineering' => [
            'name' => 'Engineering & Design',
            'description' => 'Engineering analysis and structural design.',
            'scope' => 'project',
            'group' => 'professional',
            'icon' => 'hard-hat',
            'route' => '/engineering',
            'permissions' => [
                'engineering.view',
            ],
        ],

        'quantity_surveying' => [
            'name' => 'Quantity Surveying',
            'description' => 'Quantity takeoff and material calculations.',
            'scope' => 'project',
            'group' => 'professional',
            'icon' => 'calculator',
            'route' => '/quantity-surveying',
            'permissions' => [
                'quantity-surveying.view',
            ],
        ],

        'scheduling' => [
            'name' => 'Scheduling & Planning',
            'description' => 'Project schedules and progress monitoring.',
            'scope' => 'project',
            'group' => 'professional',
            'icon' => 'calendar-days',
            'route' => '/scheduling',
            'permissions' => [
                'scheduling.view',
            ],
        ],

        'procurement' => [
            'name' => 'Procurement',
            'description' => 'Purchasing and supplier management.',
            'scope' => 'project',
            'group' => 'professional',
            'icon' => 'shopping-cart',
            'route' => '/procurement',
            'permissions' => [
                'procurement.view',
            ],
        ],

        'inventory' => [
            'name' => 'Inventory & Site Store',
            'description' => 'Construction materials and stock management.',
            'scope' => 'project',
            'group' => 'professional',
            'icon' => 'warehouse',
            'route' => '/inventory',
            'permissions' => [
                'inventory.view',
            ],
        ],

        'site_management' => [
            'name' => 'Site Management',
            'description' => 'Daily site activities and reporting.',
            'scope' => 'project',
            'group' => 'professional',
            'icon' => 'construction',
            'route' => '/site-management',
            'permissions' => [
                'site-management.view',
            ],
        ],

        'finance' => [
            'name' => 'Finance & Cost Control',
            'description' => 'Project expenses and financial monitoring.',
            'scope' => 'project',
            'group' => 'professional',
            'icon' => 'wallet',
            'route' => '/finance',
            'permissions' => [
                'finance.view',
            ],
        ],

        'safety' => [
            'name' => 'Health & Safety',
            'description' => 'Construction health and safety management.',
            'scope' => 'project',
            'group' => 'professional',
            'icon' => 'shield-check',
            'route' => '/safety',
            'permissions' => [
                'safety.view',
            ],
        ],

        // COMPANY ADMINISTRATION
        'administration' => [
            'name' => 'Administration',
            'description' => 'Company settings, members and access management.',
            'scope' => 'company',
            'group' => 'administration',
            'icon' => 'settings',
            'route' => '/settings',
            'permissions' => [
                'companies.view',
                'companies.members.view',
            ],
        ],
    ];

    /**
     * Return all registered modules.
     */
    public function all(): array
    {
        return self::MODULES;
    }

    /**
     * Find a module by its identifier.
     */
    public function find(string $key): ?array
    {
        return self::MODULES[$key] ?? null;
    }

    /**
     * Return modules belonging to a specific scope.
     */
    public function byScope(string $scope): array
    {
        return array_filter(
            self::MODULES,
            fn (array $module) => $module['scope'] === $scope
        );
    }

    /**
     * Return modules belonging to a navigation group.
     */
    public function byGroup(string $group): array
    {
        return array_filter(
            self::MODULES,
            fn (array $module) => $module['group'] === $group
        );
    }
}