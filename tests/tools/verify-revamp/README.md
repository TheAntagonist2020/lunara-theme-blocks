# Test the theme with the Journal revamp

From the theme checkout, run `python tests/tools/verify-revamp/test-revamp.py`. It needs Python 3.11+, Git and PHP with SQLite and mbstring. Set `LUNARA_TEST_PHP` to a PHP executable if it is outside your PATH.

Keep the theme, `lunara-plugin-core`, `lunara-plugin-journal-foundation` and `lunara-plugin-dispatch` in sibling folders named for their GitHub repositories. Check out the native-field Core draft, the combined Journal with the load-order fix, and the matching theme. The script includes edits to tracked runtime files in those checkouts. The separate drafts and legacy Dispatch are read from pinned commits in the clones.

The script downloads the pinned WordPress and SQLite packages once and verifies their checksums. Each run installs fresh disposable databases. WordPress blocks outbound requests, email, cron execution and updates. The run needs no site credentials and changes no existing site.

The four cases cover the combined Journal alone, legacy Dispatch loading before or after Journal, and the two separate Foundation and Dispatch drafts. They exercise real plugin activation, the Control Desk, movie and Journal field round trips, the public pulse, and the default dry-run mode. The coexistence cases also deactivate standalone Dispatch and verify its next-request handoff.

The combined case also adds a local image attachment. It checks that WordPress emits the theme's measured source width for a lazy homepage door and retains automatic sizing for other lazy attachments.
