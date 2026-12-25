# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `Client` for the eCommerce and Subscriptions APIs with PSR-18 / PSR-17 auto-discovery and immutable `ClientOptions`.
- Hybrid AES-256-CBC + RSA-OAEP-SHA256 encryption of requests and responses (`EnvelopeEncrypter`).
- Orders: create, status, cancel, refund (`orders()`), including split orders, card saving and subscriptions.
- Saved cards (`cards()->get()`).
- Subscriptions: payment history and revocation (`subscriptions()`).
- `PaymentCallback` and `SubscriptionCallback` for incoming notifications.
- `SettlementsClient` for Direct Settlements: transfers, transaction details, balance, automatic access tokens.
- Exception hierarchy mapped from Keepz exception groups and HTTP status codes, all implementing `KeepzException`.
