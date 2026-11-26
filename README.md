# HEPTAconnect Framework
#### This is part of HEPTACOM solutions for medium and large enterprises.

## Description

This is the main HEPTAconnect package.
Read more in the [documentation](https://heptaconnect.io/).


## System requirements

* PHP 7.4 or above


## Changelog

See the attached [CHANGELOG.md](./CHANGELOG.md) file for a complete version history and release notes.


## Additional development requirements

* Make
* Any debugging/coverage php extension like xdebug or pcov
* PHP 7.4 or 8.0 for the code style targets `make cs-php` and `make cs-fix-php`, which `make cs` and `make cs-fix` run too,
  as the php-cs-fixer they use does not run on later versions; choose the binary with e.g. `make PHP=php7.4 cs-fix`


## Contributing

Thank you for considering contributing to this package! Be sure to sign the [CLA](./CLA.md) after creating the pull request. [![CLA assistant](https://cla-assistant.io/readme/badge/HEPTACOM/heptaconnect-framework)](https://cla-assistant.io/HEPTACOM/heptaconnect-framework)


### Steps to contribute

1. Fork the repository
2. `git clone yourname/heptaconnect-framework`
3. Make your changes to master branch
4. Create your Pull-Request


### Check your changes

1. Check and fix code style `make cs-fix && make cs`
2. Check tests `make test`
3. Check whether test code coverage is same or higher `make coverage`
4. Check whether tests can find future obscurities `make infection`


## License

Copyright 2020 HEPTACOM GmbH

Dual licensed under the [GNU Affero General Public License v3.0](./LICENSE.md) (the "License") and proprietary license; you may not use this project except in compliance with the License.
You may obtain a copy of the AGPL License at [https://spdx.org/licenses/AGPL-3.0-or-later.html](https://spdx.org/licenses/AGPL-3.0-or-later.html).
Contact us on [our website](https://www.heptacom.de) for further information about proprietary usage.
