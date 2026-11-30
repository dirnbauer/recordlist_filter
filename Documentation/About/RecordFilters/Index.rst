..  _record-filters:

==============
Record filters
==============

The record list gets a :guilabel:`Filter` button for every table. In the
filter you combine rules with `and` and `or`, nest groups and negate them. The
input fits the field, and relations can be searched like any other field.

See :ref:`usage` for how to use the filter.

..  toctree::
    :titlesonly:

    FieldTypes/Index

..  _record-filters-limits:

Limits
======

*   A rule looks at one field of one table.
*   The filter compares the stored values. It does not resolve inherited
    values: a frontend user in a subgroup is not found by "is in this group".
*   The filter searches live records only. Workspace versions are not part of
    the result.
*   The filter in the record list works on the page you are on. To search the
    whole page tree, use the :ref:`query module <query-module>`.
