# Phones archive: production acceptance

Public, logged-out v3.8.22 captures at 360px and 1440px in light and dark modes.
The archive and pagination crops supplement the viewport screenshots.

The live layout probe passed at all four viewport/scheme combinations: ten
archive cards, a current-page indicator, no horizontal overflow, and no repeated
stories across pages one and two. The visual captures show the breadcrumb and
heading aligned to the archive grid. A separate desktop load observed a layout
shift, so performance acceptance remains open under #52. These checks do not
measure field Core Web Vitals.
