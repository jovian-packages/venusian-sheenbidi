# Security Policy

## Supported versions

Venusian is pre-1.0. No 0.x release receives security fixes or advisories; fixes land in the
next release line. Security support starts with 1.0.

| Version | Security fixes |
|---------|----------------|
| < 1.0   | No             |

## Reporting a vulnerability

Please don't open a public issue for a security problem.

Report it privately through GitHub: the **Report a vulnerability** button on this repository's
**Security** tab. If that isn't available, email **info@projectsaturnstudios.com**.

Include what you found, the affected version, and steps to reproduce. Reports are read and
weighed for the release line in development; before 1.0 there is no response-time commitment.

## Security model

- Text is passed to SheenBidi as UTF-8 bytes with its length, through ext-sheenbidi, which refuses a length past the string. SheenBidi decodes a byte that is not UTF-8 as a faulty code point and reads no further than the length.
- A line is made only over a range of the paragraph's bytes: a range outside it is refused before SheenBidi is called.
- A line's runs and the script locator's agent are read at the addresses SheenBidi answers, one record a run, while the line or the locator that owns them is held.
- Each SheenBidi object this package makes is released by it once. Nothing is read from disk and nothing is written.
