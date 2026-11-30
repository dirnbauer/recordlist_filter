..  _about:

=====
About
=====

The record list of TYPO3 can search for text, but not answer questions like
these:

*   Which content elements have more than two images, or none at all?
*   Which subpages are hidden and have no navigation title?
*   Which pages are in the category *News* and *Events*, but not in *Archive*?
*   Which frontend users have no email address and have not logged in since a
    given date?

This extension adds a filter that answers them.

..  youtube:: 8dvd4uMijcA

..  _about-features:

What it does
============

..  card-grid::
    :columns: 1
    :columns-md: 2
    :gap: 4
    :card-height: 100

    ..  card:: :ref:`Record filters <record-filters>`

        A *Filter* button above the list of every table. Combine rules with
        AND and OR, nest groups and filter by relations and the number of
        related items. The filter always uses the permissions of the backend
        user.

    ..  card:: :ref:`Query module <query-module>`

        Search a table on every page of the page tree, choose the columns and
        export the result as CSV. The module is for administrators.

..  toctree::
    :hidden:

    RecordFilters/Index
    QueryModule/Index
