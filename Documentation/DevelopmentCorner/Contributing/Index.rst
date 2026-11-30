..  _development-contributing:

============
Contributing
============

Contributions are welcome on
`GitHub <https://github.com/georgringer/recordlist_filter>`__.

..  _development-tests:

Running the tests
=================

Tests run in containers. Install the dependencies once, then run a suite:

..  code-block:: bash
    :caption: Run the tests for TYPO3 15

    Build/Scripts/runTests.sh -t 15 -p 8.5 -s composerInstallHighest
    Build/Scripts/runTests.sh -t 15 -p 8.5 -s unit
    Build/Scripts/runTests.sh -t 15 -p 8.5 -s functional -d sqlite
    Build/Scripts/runTests.sh -t 15 -p 8.5 -s lint

The functional tests also run on :bash:`mariadb`, :bash:`mysql` and
:bash:`postgres` (option :bash:`-d`). The JavaScript has no tests.
