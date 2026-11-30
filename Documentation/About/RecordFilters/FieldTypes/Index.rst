..  _supported-fields:

===================================
Supported field types and relations
===================================

The filter reads the TCA of a table through the schema API. Which fields it
offers, and which operators each field gets, depends on the field type. A user
only sees the fields they may see anyway, see :ref:`usage-permissions`.

..  _supported-fields-types:

Supported field types
=====================

===============================  ==========================================
TCA type                         Operators
===============================  ==========================================
`input`, `email`                 equal, not equal, contains, does not
                                 contain, begins with, ends with, is empty,
                                 is not empty
`text`                           like `input`, without equal
`slug`                           equal, begins with, contains
`link`                           contains, begins with
`number`                         equal, not equal, less than, greater than,
                                 is empty, is not empty
`datetime`                       by day, minute or second depending on the
                                 format, is empty, is not empty. Integer
                                 and native `date`, `datetime` and `time`
                                 columns are supported.
`check` (one item)               is yes, is no
`check` (several items)          has, has not for each item, is empty,
                                 is not empty
`select` (static items)          equal, not equal
`select` (several values)        has, has not, is empty, is not empty
`select` (`itemsProcFunc`)       as text or as a number, as the items are
                                 not known in advance
`radio`                          equal, not equal
`country`                        equal, not equal
`color`                          equal, not equal, is empty, is not empty
`uuid`                           equal, not equal, begins with, is empty,
                                 is not empty
`folder`                         equal, not equal, contains, begins with,
                                 is empty. A field with several folders:
                                 contains, does not contain, is empty.
===============================  ==========================================

Not offered are `password` (the value is a hash), `json`, `flex`,
`imageManipulation`, `language` and the types without a value of their own
(`none`, `user`, `passthrough`).

..  _supported-fields-relations:

Supported relations
===================

Relations are filtered with :guilabel:`has`, :guilabel:`has not`,
:guilabel:`is empty` and :guilabel:`is not empty`. The count operators compare
the number of related items.

===============================  ==========================================
Field                            Notes
===============================  ==========================================
`select` with `foreign_table`    Single value, comma list and MM. A select
                                 tree works like any other select.
`group` with one table           Single value, comma list and MM.
`group` with several tables      The editor offers the records of all
                                 allowed tables. Tables the user may not
                                 read are left out.
`category`                       Also in the opposite direction
                                 (`MM_opposite_field`) and with
                                 `MM_match_fields`.
`inline`, `file`                 Checked against the child records that
                                 exist, not against the counter in the
                                 record. Count operators work as well.
                                 Symmetric relations are counted from both
                                 sides.
===============================  ==========================================

..  _supported-fields-relations-limits:

Not supported yet
-----------------

*   `group` with `allowed=*`, which accepts records of any table.
*   Relations inside FlexForms.
*   `foreign_table_where` of a select box is ignored. The editor offers up to
    200 records per field.
