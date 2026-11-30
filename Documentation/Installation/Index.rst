..  _installation:

============
Installation
============

Install the extension with Composer:

..  code-block:: bash
    :caption: Install the extension

    composer require georgringer/recordlist-filter
    vendor/bin/typo3 extension:setup
    vendor/bin/typo3 cache:flush

There is nothing to configure.

..  _installation-compatibility:

Compatibility
=============

==================  ===========  ===========
Record list filter  TYPO3        PHP
==================  ===========  ===========
main                14.3         8.3 - 8.6
main                15           8.5 - 8.6
==================  ===========  ===========

..  _installation-permissions:

Permissions
===========

Backend users need no extra permission. The filter only offers what the user
may see anyway, see :ref:`usage-permissions`.
