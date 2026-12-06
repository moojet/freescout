<?php

namespace App\Misc;

use App\Option;
use Modules\MagentoIntegration\Providers\MagentoIntegrationServiceProvider;
use Modules\ReplyRabbit\Services\LicenseService;
use Modules\SemanticSearch\Services\Settings;
use Modules\ShopifyIntegration\Services\ShopifyIntegrationLicenseService;
use Modules\StripeIntegration\Providers\StripeIntegrationServiceProvider;
use Modules\WooCommerceIntegration\Providers\WooCommerceIntegrationServiceProvider;

class ReplyRabbitModuleLicenses
{
    private const CONNECTORS = [
        'magentointegration' => MagentoIntegrationServiceProvider::class,
        'stripeintegration' => StripeIntegrationServiceProvider::class,
        'woocommerceintegration' => WooCommerceIntegrationServiceProvider::class,
    ];

    /** Check whether an alias is managed outside the FreeScout marketplace. */
    public static function handles($alias): bool
    {
        return is_string($alias) && (isset(self::CONNECTORS[$alias]) || in_array($alias, [
            'facefinder', 'replyrabbit', 'semanticsearch', 'shopifyintegration', 'plateitintegration',
        ], true));
    }

    /** Build the license controls for an installed module with its routes loaded. */
    public static function card(string $alias): array
    {
        switch ($alias) {
            case 'facefinder':
                if (!\Route::has('facefinder.licence')) {
                    return [];
                }
                $stored = Option::get('facefinder.licence', '');
                try {
                    $key = $stored ? decrypt($stored) : '';
                } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
                    return ['settings' => route('settings', ['section' => 'facefinder'])];
                }

                return [
                    'settings' => route('settings', ['section' => 'facefinder']),
                    'key' => $key,
                    'save' => route('facefinder.licence', ['action' => 'activate']),
                    'remove' => route('facefinder.licence', ['action' => 'deactivate']),
                ];

            case 'replyrabbit':
                if (!\Route::has('replyrabbit.license') || !is_callable([LicenseService::class, 'getLicenseKey'])) {
                    return [];
                }

                return [
                    'settings' => route('replyrabbit.license'),
                    'key' => (string) LicenseService::getLicenseKey(),
                    'save' => route('replyrabbit.license.save'),
                    'remove' => route('replyrabbit.license.remove'),
                ];

            case 'semanticsearch':
                if (!\Route::has('semanticsearch.settings.deactivate') || !is_callable([Settings::class, 'licenseKey'])) {
                    return [];
                }

                return [
                    'settings' => route('settings', ['section' => 'semanticsearch']),
                    'key' => Settings::licenseKey(),
                    'remove' => route('semanticsearch.settings.deactivate'),
                ];

            case 'plateitintegration':
                return ['mailboxes' => route('mailboxes')];
        }

        $card = ['mailboxes' => route('mailboxes')];
        if ($alias === 'shopifyintegration' && class_exists(ShopifyIntegrationLicenseService::class)) {
            $card['key'] = app(ShopifyIntegrationLicenseService::class)->getStoredKey();
            $card['read_only'] = (string) config('shopifyintegration.license.key', '') !== '';
        } elseif (isset(self::CONNECTORS[$alias]) && is_callable([self::CONNECTORS[$alias], 'getLicenseKey'])) {
            $card['key'] = call_user_func([self::CONNECTORS[$alias], 'getLicenseKey']);
        } else {
            return $card;
        }

        if (empty($card['read_only'])) {
            $card['save'] = route('modules.connector-license', ['alias' => $alias, 'action' => 'save']);
            $card['remove'] = route('modules.connector-license', ['alias' => $alias, 'action' => 'remove']);
        }

        return $card;
    }

    /** Store or clear a connector license without changing any mailbox credentials. */
    public static function saveConnectorKey(string $alias, string $key): void
    {
        if ($alias === 'shopifyintegration' && class_exists(ShopifyIntegrationLicenseService::class)) {
            abort_if((string) config('shopifyintegration.license.key', '') !== '', 403);
            app(ShopifyIntegrationLicenseService::class)->storeKey($key);

            return;
        }

        abort_unless(isset(self::CONNECTORS[$alias]) && is_callable([self::CONNECTORS[$alias], 'saveLicenseKey']), 404);
        call_user_func([self::CONNECTORS[$alias], 'saveLicenseKey'], $key);
    }
}
