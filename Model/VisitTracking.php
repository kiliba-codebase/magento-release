<?php
/*
 * Copyright © Kiliba. All rights reserved.
 */

namespace Kiliba\Connector\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

class VisitTracking
{
    const LEGACY = 'legacy';
    const DISABLED = 'disabled';
    const AXEPTIO = 'axeptio';
    const CONSENT_COOKIE = 'ki_visit_consent';

    private const CONSENT_DURATION = 15552000;

    private $config;
    private $deploymentConfig;
    private $storeManager;
    private $cookies;
    private $metadata;
    private $updatedConsent = [];

    public function __construct(
        ScopeConfigInterface $config,
        DeploymentConfig $deploymentConfig,
        StoreManagerInterface $storeManager,
        CookieManagerInterface $cookies,
        CookieMetadataFactory $metadata
    ) {
        $this->config = $config;
        $this->deploymentConfig = $deploymentConfig;
        $this->storeManager = $storeManager;
        $this->cookies = $cookies;
        $this->metadata = $metadata;
    }

    public function getMode($storeId = null)
    {
        $mode = (string) $this->config->getValue('kiliba/visit_tracking/mode', ScopeInterface::SCOPE_STORE, $storeId);
        if ($mode === '') {
            return self::LEGACY;
        }
        return in_array($mode, [self::LEGACY, self::AXEPTIO], true) ? $mode : self::DISABLED;
    }

    public static function isValidVendor($vendor)
    {
        return is_string($vendor) && preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._:-]{0,99}\z/', $vendor) === 1;
    }

    public function getAxeptioVendor($storeId = null)
    {
        $vendor = (string) $this->config->getValue('kiliba/visit_tracking/axeptio_vendor', ScopeInterface::SCOPE_STORE, $storeId);
        return $this->getMode($storeId) === self::AXEPTIO && self::isValidVendor($vendor) ? $vendor : null;
    }

    public function getStoreId()
    {
        return (int) $this->storeManager->getStore()->getId();
    }

    public function allowsTracking($storeId = null)
    {
        $storeId = $storeId === null ? $this->getStoreId() : (int) $storeId;
        return $this->getMode($storeId) === self::LEGACY || $this->hasConsent($storeId);
    }

    public function allowsVisitReplay($storeId = null)
    {
        // Magento's recently viewed list does not record consent at the time of each visit.
        return $this->getMode($storeId) === self::LEGACY;
    }

    public function rememberConsent()
    {
        $storeId = $this->getStoreId();
        if ($this->hasConsent($storeId)) {
            return true;
        }
        $expires = time() + self::CONSENT_DURATION;
        $signature = $this->signConsent($expires, $storeId);
        if ($signature === null) {
            return false;
        }
        // Magento's duration setter is on PublicCookieMetadata, which also supports HttpOnly.
        $metadata = $this->metadata->createPublicCookieMetadata()
            ->setPath('/')
            ->setDuration(self::CONSENT_DURATION)
            ->setHttpOnly(true)
            ->setSecure($this->storeManager->getStore()->isCurrentlySecure());
        if (method_exists($metadata, 'setSameSite')) {
            $metadata->setSameSite('Strict');
        }
        $this->cookies->setPublicCookie(self::CONSENT_COOKIE, $expires . ':' . $signature, $metadata);
        $this->updatedConsent[$storeId] = true;
        return true;
    }

    public function forgetConsent()
    {
        $this->updatedConsent[$this->getStoreId()] = false;
        if ($this->cookies->getCookie(self::CONSENT_COOKIE) !== null) {
            $this->cookies->deleteCookie(self::CONSENT_COOKIE, $this->metadata->createCookieMetadata()->setPath('/'));
        }
    }

    private function hasConsent($storeId)
    {
        if ($this->getAxeptioVendor($storeId) === null) {
            return false;
        }
        if (isset($this->updatedConsent[$storeId])) {
            return $this->updatedConsent[$storeId];
        }
        $parts = explode(':', (string) $this->cookies->getCookie(self::CONSENT_COOKIE), 2);
        if (count($parts) !== 2 || !ctype_digit($parts[0]) || (int) $parts[0] <= time()) {
            return false;
        }
        $signature = $this->signConsent($parts[0], $storeId);
        return $signature !== null && hash_equals($signature, $parts[1]);
    }

    private function signConsent($expires, $storeId)
    {
        $vendor = $this->getAxeptioVendor($storeId);
        $secret = (string) $this->deploymentConfig->get('crypt/key');
        if ($vendor === null || $secret === '') {
            return null;
        }
        // Approval on one website or for another service never enables tracking here.
        $websiteId = (int) $this->storeManager->getStore($storeId)->getWebsiteId();
        return hash_hmac('sha256', 'kiliba-visit|axeptio|' . $websiteId . '|' . $vendor . '|' . $expires, $secret);
    }
}
