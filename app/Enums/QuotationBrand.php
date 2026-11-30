<?php

namespace App\Enums;

use App\Models\User;

enum QuotationBrand: string
{
    case Tds       = 'tds';
    case Proenergi = 'proenergi';

    public function label(): string
    {
        return match ($this) {
            self::Tds       => 'TDS',
            self::Proenergi => 'Proenergi',
        };
    }

    public function documentNumberCode(): string
    {
        return match ($this) {
            self::Tds       => 'TDS',
            self::Proenergi => 'PE',
        };
    }

    public function managePermission(): string
    {
        return match ($this) {
            self::Tds       => 'quotation.manage',
            self::Proenergi => 'quotation.proenergi.manage',
        };
    }

    public function viewAnyPermission(): string
    {
        return match ($this) {
            self::Tds       => 'quotation.viewAny',
            self::Proenergi => 'quotation.proenergi.viewAny',
        };
    }

    public function poCustomerViewAnyPermission(): string
    {
        return match ($this) {
            self::Tds       => 'po-customer.viewAny',
            self::Proenergi => 'po-customer.proenergi.viewAny',
        };
    }

    public function viewOwnPermission(): string
    {
        return match ($this) {
            self::Tds       => 'quotation.viewOwn',
            self::Proenergi => 'quotation.proenergi.viewOwn',
        };
    }

    public function verifyPermission(): string
    {
        return match ($this) {
            self::Tds       => 'quotation.verify',
            self::Proenergi => 'quotation.proenergi.verify',
        };
    }

    public function pdfViewPrefix(): string
    {
        return match ($this) {
            self::Tds       => 'quotation.pdf',
            self::Proenergi => 'quotation.pdf_proenergi',
        };
    }

    public function logoPath(): string
    {
        return match ($this) {
            self::Tds       => public_path('images/logo-new.png'),
            self::Proenergi => public_path('images/logo-proenergi.png'),
        };
    }

    public function companyName(): string
    {
        return match ($this) {
            self::Tds       => 'PT Tri Daya Selaras',
            self::Proenergi => 'PT Pro Energi',
        };
    }

    public function footerAddress(): string
    {
        return match ($this) {
            self::Tds       => 'Graha Irama Building 6th floor unit G, Jln. HR Rasuna Said Blok X1 Kav 1-2',
            self::Proenergi => 'Graha Irama Building 6th floor unit G, Jln. HR Rasuna Said Blok X1 Kav 1-2',
        };
    }

    public function footerAddressArea(): string
    {
        return match ($this) {
            self::Tds       => 'Kuningan Timur, Jakarta Selatan',
            self::Proenergi => 'Kuningan Timur, Jakarta Selatan',
        };
    }

    public function phone(): string
    {
        return match ($this) {
            self::Tds       => '+021 5289 2321',
            self::Proenergi => '+021 5289 2321',
        };
    }

    public function fax(): string
    {
        return match ($this) {
            self::Tds       => '+021 5289 2310',
            self::Proenergi => '+021 5289 2310',
        };
    }

    public function website(): string
    {
        return match ($this) {
            self::Tds       => 'www.tridayaselaras.com',
            self::Proenergi => 'www.proenergi.com',
        };
    }

    public static function managedBy(User $user): array
    {
        return self::allowing(fn (self $brand) => $user->can($brand->managePermission()));
    }

    public static function viewableBy(User $user): array
    {
        return self::allowing(fn (self $brand) => $user->can($brand->viewAnyPermission()) || $user->can($brand->viewOwnPermission()));
    }

    public static function viewableAnyBy(User $user): array
    {
        return self::allowing(fn (self $brand) => $user->can($brand->viewAnyPermission()));
    }

    public static function poCustomerViewableAnyBy(User $user): array
    {
        return self::allowing(fn (self $brand) => $user->can($brand->poCustomerViewAnyPermission()));
    }

    public static function verifiableBy(User $user): array
    {
        return self::allowing(fn (self $brand) => $user->can($brand->verifyPermission()));
    }

    private static function allowing(callable $check): array
    {
        return array_values(array_filter(self::cases(), $check));
    }
}
