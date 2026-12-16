<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The back office, screen by screen.
 *
 * One case per thing a staff member can be let into, and the single place
 * the permission names are spelled. A permission is a string in the
 * database, so the only protection against `manage orders` being granted
 * and `manage order` being checked is that both come from here.
 *
 * Two levels per screen and no more. `view` opens it; `manage` creates,
 * changes and deletes inside it. Finer grain than that is a promise the
 * client would have to keep track of, and a screen nobody can explain is
 * a screen staff work around.
 */
enum PanelArea: string
{
    case Fragrances = 'fragrances';
    case Families = 'families';
    case Notes = 'notes';
    case Occasions = 'occasions';
    case Destinations = 'destinations';
    case Orders = 'orders';
    case Messages = 'messages';
    case PaymentSettings = 'payment-settings';
    case Staff = 'staff';
    case Roles = 'roles';

    /**
     * The permission that opens the screen and shows it in the sidebar.
     *
     * Named `area.action` rather than `action area` so that sorting the
     * permission table by name groups a screen's two permissions together
     * — the role editor reads as a grid of screens, and ordering it by a
     * hand-written list would want SQL that MySQL has and SQLite does not.
     */
    public function viewPermission(): string
    {
        return $this->value.'.view';
    }

    /** The permission that lets somebody change what is on it. */
    public function managePermission(): string
    {
        return $this->value.'.manage';
    }

    /**
     * Both of this screen's permissions.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        return [$this->viewPermission(), $this->managePermission()];
    }

    /** How the screen is named in the sidebar, so the two lists agree. */
    public function label(): string
    {
        return match ($this) {
            self::Fragrances => 'Fragrances',
            self::Families => 'Families',
            self::Notes => 'Notes',
            self::Occasions => 'Occasions',
            self::Destinations => 'Destinations',
            self::Orders => 'Orders',
            self::Messages => 'Messages',
            self::PaymentSettings => 'Payment settings',
            self::Staff => 'Staff accounts',
            self::Roles => 'Roles',
        };
    }

    /** The sidebar group it sits in — the heading the role editor groups by. */
    public function group(): string
    {
        return match ($this) {
            self::Fragrances, self::Families, self::Notes, self::Occasions => 'Catalogue',
            self::Orders, self::Messages, self::PaymentSettings => 'Sales',
            self::Destinations => 'Shipping',
            self::Staff, self::Roles => 'Access',
        };
    }

    /**
     * What granting `manage` here actually allows, in the client's words.
     * Shown under the checkbox: "manage orders" does not say that it
     * includes marking a transfer as received.
     */
    public function manageDescription(): string
    {
        return match ($this) {
            self::Fragrances => 'Add, edit and remove bottles, prices and pictures.',
            self::Families => 'Add, edit and remove scent families.',
            self::Notes => 'Add, edit and remove notes and their artwork.',
            self::Occasions => 'Add, edit and remove occasions.',
            self::Destinations => 'Change delivery charges and switch destinations off.',
            self::Orders => 'Change an order\'s status, confirm a transfer, cancel.',
            self::Messages => 'Mark an enquiry as answered.',
            self::PaymentSettings => 'Change the bank account, the WhatsApp number and the hold.',
            self::Staff => 'Create staff accounts, change them, remove them.',
            self::Roles => 'Create roles and decide what each one may reach.',
        };
    }

    /**
     * Every permission the panel knows about, in sidebar order.
     *
     * The seeder creates exactly these and the role editor offers exactly
     * these; anything else in the table was granted by a hand nobody can
     * account for.
     *
     * @return list<string>
     */
    public static function allPermissions(): array
    {
        return array_merge(...array_map(
            static fn (self $area): array => $area->permissions(),
            self::cases(),
        ));
    }

    /**
     * Every permission, in sidebar order, with the words staff read.
     *
     * The role editor shows these and nothing else, so a permission that
     * exists in the table but not here cannot be granted by hand — which
     * is the point: the panel's vocabulary is this enum's.
     *
     * @return array<string, string>
     */
    public static function permissionLabels(): array
    {
        $labels = [];

        foreach (self::cases() as $area) {
            $labels[$area->viewPermission()] = $area->group().' · '.$area->label().' — open';
            $labels[$area->managePermission()] = $area->group().' · '.$area->label().' — change';
        }

        return $labels;
    }

    /**
     * What each permission allows, under its checkbox.
     *
     * @return array<string, string>
     */
    public static function permissionDescriptions(): array
    {
        $descriptions = [];

        foreach (self::cases() as $area) {
            $descriptions[$area->viewPermission()] = 'See the screen and read what is on it.';
            $descriptions[$area->managePermission()] = $area->manageDescription();
        }

        return $descriptions;
    }

    /**
     * The permissions that open a screen.
     *
     * Holding one of these is what admission to the panel means — see
     * User::hasBackOfficeAccess(). A role with only `manage` permissions
     * would be a staff member who can change a screen they cannot open.
     *
     * @return list<string>
     */
    public static function viewPermissions(): array
    {
        return array_map(
            static fn (self $area): string => $area->viewPermission(),
            self::cases(),
        );
    }
}
