# OSPOS Dashboard Customization

A dashboard UI overlay for [Open Source Point of Sale (OSPOS)](https://github.com/opensourcepos/opensourcepos). It replaces the default home tiles with a responsive sidebar dashboard, live OSPOS metrics, quick links, and a simple sales estimate.

![Dashboard preview with demo data](dashboard-preview.png)

The preview uses synthetic sample values; it does not show live store data.

This repository contains only the customization overlay and its Docker Compose mount file. It does not contain the OSPOS application, a database dump, credentials, or payment-processing code.

## Features

- Today's net payments received (payments minus cash refunds) and order count, plus item and customer totals from the existing OSPOS database.
- Navigation and quick actions filtered by the signed-in employee's available modules.
- A seven-day sales estimate using the arithmetic average of the last seven calendar days, including days with no sales.
- Responsive desktop and mobile layouts.
- OSPOS logout route and the original OSPOS footer signature.

The screen calls this estimate “AI Predictions” to match the design, but it is **not AI or machine learning**. It is a simple average and is not a financial forecast.

## Compatibility

The overlay was verified against the local `jekkos/opensourcepos:master` container reporting OSPOS `3.4.4-dev`, commit `026cf8`, with source templates from the `bootstrap-5` branch. That upstream branch is marked work-in-progress; this customization is not an endorsement of using that branch for production.

The header references generated resource bundles from the tested image. If you use another OSPOS image/build, update those bundle filenames in `overlay/app/Views/partial/header.php` to the files available under its `public/resources` directory, then verify the app before deployment.

## Install

See [INSTALL.md](INSTALL.md) for the Docker Compose steps and compatibility notes.

## Scope and limitations

- This is a UI customization, not a standalone POS.
- It does not add NFC/contactless acceptance, card acquiring, merchant onboarding, crypto settlement, or payouts.
- It makes no database schema changes.
- Keep OSPOS's copyright/footer signature visible as required by its license.

## License and attribution

Original dashboard customization contributions are licensed under [MIT](LICENSE). OSPOS-derived portions remain subject to the upstream terms in [LICENSE-OSPOS](LICENSE-OSPOS). See [NOTICE.md](NOTICE.md).
