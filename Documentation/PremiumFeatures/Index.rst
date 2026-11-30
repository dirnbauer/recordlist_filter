..  _premium:

================
Premium features
================

Saved filters are provided by the add-on :php:`recordlist_filter_presets`. The
extension itself does not need it.

..  contents::
    :local:
    :depth: 1

..  _premium-presets:

Save & share filters
====================

With the add-on installed, a filter can be saved under a name, shared with
other backend users and applied again later.

..  figure:: ../Images/FilterEditorSavedFilters.png
    :alt: The filter editor with the saved filters above the rules
    :zoom: lightbox
    :class: with-border with-shadow

    The saved filters are chosen above the rules of the filter.

..  code-block:: bash
    :caption: Install the add-on

    composer require georgringer/recordlist-filter-presets
    vendor/bin/typo3 extension:setup

:bash:`extension:setup` creates the table *Record list filter preset*
(:php:`tx_recordlistfilter_preset`). To let editors save filters, give their
backend user group the permission to modify this table.

Without the add-on, administrators see a note about it below the
:guilabel:`Apply` button. The note can be dismissed and stays hidden for two
weeks.

..  _premium-pricing:

Pricing
=======

*   50 EUR (ex. VAT) for one installation
*   200 EUR (ex. VAT) for unlimited installations of the agency itself or its
    customers

The add-on is a one-time purchase. **Included**: bugfix and feature releases
and unlimited support.

..  _premium-order:

Order
=====

Please write an email to extension@ringer.it with:

*   your invoice address
*   your VAT ID
*   your GitHub username, to get access to the repository

..  _premium-faq:

FAQ
===

..  _premium-faq-ai:

Why pay instead of using the AI of your choice?
-----------------------------------------------

You can. Nothing stops you from building the same feature with the AI of your
choice, and the filter works without the add-on.

If you buy the add-on, the money funds my work for the TYPO3 Core and for my
extensions, most of which are free. You also get an add-on that is maintained
together with the filter.

..  _premium-faq-vat:

Is the price net?
-----------------

Yes. All prices are excluding VAT.

..  _premium-faq-support:

How long do I get support?
--------------------------

Support is unlimited.
