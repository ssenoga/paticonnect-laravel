# Reporting a security issue

[Report a vulnerability privately](https://github.com/ssenoga/paticonnect-laravel/security/advisories/new). Include the client version or commit, PHP and Laravel versions, expected behavior, and steps to reproduce with fake data. Remove API keys, phone numbers, message content and customer identifiers. Keep vulnerability details out of public issues and pull requests.

## Using the client safely

- Keep the API key in server-side configuration. Set the HTTPS base URL yourself. Anyone who controls that URL can receive your API key.
- Use a dedicated notifications key for each workspace. If a key leaks, revoke it, replace it and restart queue workers.
- Use mocked HTTP for tests. Sandbox mode can still deliver real messages.
