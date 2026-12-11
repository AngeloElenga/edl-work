<?php

namespace App\Enums;

/**
 * Permissions du back-office (Phase 1).
 * Les actions sur ses propres données (profil, candidatures…) sont contrôlées
 * par des policies d'appartenance, pas par ces permissions.
 */
enum Permission: string
{
    case UsersView = 'users.view';
    case UsersManage = 'users.manage';
    case IdentityVerify = 'identity.verify';
    case OrganizationsVerify = 'organizations.verify';
    case JobsModerate = 'jobs.moderate';
    case ContentModerate = 'content.moderate';
    case ReportsHandle = 'reports.handle';
    case RolesManage = 'roles.manage';
    case AuditView = 'audit.view';
    case FinanceView = 'finance.view';
    case FinanceReconcile = 'finance.reconcile';
    case GeoManage = 'geo.manage';
    case FeaturesManage = 'features.manage';
    case OrganizationsManage = 'organizations.manage';
    case DisputesHandle = 'disputes.handle';

    /** @return array<string, list<self>> rôle => permissions */
    public static function matrix(): array
    {
        return [
            PlatformRole::Admin->value => self::cases(),
            PlatformRole::Moderator->value => [
                self::UsersView, self::JobsModerate, self::ContentModerate, self::ReportsHandle, self::DisputesHandle,
            ],
            PlatformRole::VerificationAgent->value => [
                self::UsersView, self::IdentityVerify, self::OrganizationsVerify,
            ],
            PlatformRole::FinanceAgent->value => [
                self::FinanceView, self::FinanceReconcile,
            ],
        ];
    }
}
