# Security Policy

## Reporting a Vulnerability

**Preferred:** Use GitHub's private vulnerability reporting for this repository
(Security tab → "Report a vulnerability"). This creates a private draft security
advisory that only maintainers can see, and keeps the whole conversation — including
any patch discussion — in one place.

**Alternative:** If you can't use GitHub's reporting feature, email
**security@maxham.net**.

Please do **not** open a public GitHub issue for security vulnerabilities.

### What to Include

To help us triage quickly, please include:

- Type of vulnerability (e.g. credential leak, header injection, information disclosure)
- Affected file(s) or component, and affected version(s)
- Steps to reproduce, or a minimal proof of concept
- Potential impact (what an attacker could achieve)
- A suggested fix or mitigation, if you have one (optional)

### What to Expect

- **Acknowledgement:** within 48 hours
- **Initial assessment** (whether it's confirmed, and a rough fix timeline): within 7
  days
- **Fix timeline:** depends on severity — critical issues are prioritized immediately;
  others are scheduled into the next release

We follow coordinated disclosure: we'll keep you updated on progress and agree on a
disclosure timeline with you before anything is made public. We won't publish details
of a reported vulnerability until a fix is available, unless you and we agree otherwise.

## Supported Versions

This package follows a rolling major-version support policy:

- **Current major version** — receives full support: new features, bug fixes, and
  security fixes.
- **Previous major version** — receives **security fixes only** (no new features, no
  routine bug fixes) for up to **2 years** after the current major version's release
  date.
- **Any version older than that** — unsupported. Please upgrade.

We deliberately don't pin exact version numbers or dates in this file — that would mean
updating this file by hand on every release. Check the repository's tags/releases page
for exact release dates if you need to calculate where a specific version currently
stands.

### PHP and Laravel versions

We only support PHP and Laravel versions that are in **active support** upstream (see
the "Support Policy" section in the [README](README.md#support-policy)). A version that
leaves active support is dropped in the next minor release, and the changelog says so.
Security fixes for this package are only released for PHP and Laravel versions that the
affected release line still supports.

## Scope Notes

Security reports are welcome for vulnerabilities in this package's own code, for
example the API token ending up in logs, exception messages or mail headers, header
injection through the payload mapping, or requests being sent to an endpoint other than
the configured one. Issues in its dependencies should generally be reported upstream,
unless this package is using them in a way that introduces additional risk — in that
case, please report it here as well.

## Acknowledgments

We're happy to credit reporters who responsibly disclose a vulnerability (with your
permission). No issues have been reported yet — this section will be updated if that
changes.