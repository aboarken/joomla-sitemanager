# MFA code box: digits without gaps (www and admin, 27 December 2026)

`letter-spacing: .25em` on `#users-mfa-code` in `css/custom.css` spread the digits apart; it is now `normal` on both sites (backups: www 2130, admin 328).

nginx keeps `custom.css` for up to 7 days and serves the old copy to Chrome, so the same rule is also at the end of the Custom CSS of the template styles (www 20, 23; admin 21, 26, 28), which is printed in the page:

    body .users-mfa-captive input#users-mfa-code{letter-spacing:normal}

Any later edit of `custom.css` has the same delay, so put urgent changes in the style's Custom CSS.
